# Subscription & Packages — How It Works

*A study of the two independent paid-package systems in Shipd, what enforces them, and where the gaps are.*

---

## 1. There are two systems, not one

They share naming and shape but never touch each other.

| | **Seller Subscription** | **Customer / Classified Packages** |
| --- | --- | --- |
| Who buys | A seller (shop owner) | A customer, or a seller acting as one |
| What it grants | The right to have N **published** products, for a fixed number of days | A credit balance of N classified ad uploads |
| Model of value | **Time-boxed capacity** — expires | **Consumable credits** — never expire |
| Stored on | `shops.seller_package_id`, `shops.product_upload_limit`, `shops.package_invalid_at` | `users.customer_package_id`, `users.remaining_uploads` |
| Gated by | `addon_is_activated('seller_subscription')` | Always on |
| Tables | `seller_packages`, `seller_package_payments` | `customer_packages`, `customer_package_payments` |

> The seller system is an **addon** and is currently **activated** in this install. There are 3 seller packages defined and 0 customer packages.

---

## 2. Data model

```mermaid
erDiagram
    SELLER_PACKAGES ||--o{ SELLER_PACKAGE_PAYMENTS : "purchased as"
    SELLER_PACKAGES ||--o{ SHOPS : "currently on"
    USERS ||--|| SHOPS : owns
    USERS ||--o{ SELLER_PACKAGE_PAYMENTS : pays

    CUSTOMER_PACKAGES ||--o{ CUSTOMER_PACKAGE_PAYMENTS : "purchased as"
    CUSTOMER_PACKAGES ||--o{ USERS : "currently on"
    USERS ||--o{ CUSTOMER_PACKAGE_PAYMENTS : pays
```

**`seller_packages`** — `name`, `amount`, `product_upload_limit`, `duration` (days), `logo`

**`shops`** — the live subscription state:

| Column | Meaning |
| --- | --- |
| `seller_package_id` | Package currently held (null = none) |
| `product_upload_limit` | Copied from the package at purchase, not read through the FK |
| `package_invalid_at` | Date the subscription lapses (null = no active package) |

**`seller_package_payments`** — the receipt trail:

| Column | Values |
| --- | --- |
| `approval` | `0` = awaiting admin, `1` = approved/active |
| `offline_payment` | `1` = manual/bank transfer, `2` = online gateway (auto-approved) |
| `reciept` | Uploaded proof image (offline only) — *note the spelling in the schema* |

**Current packages in this install:**

| Package | Amount | Product limit | Duration |
| --- | --- | --- | --- |
| Basic | 9.99 | 25 | 30 days |
| Standard | 24.99 | 100 | 90 days |
| Premium | 59.99 | 500 | 365 days |

---

## 3. Seller subscription lifecycle

```mermaid
stateDiagram-v2
    [*] --> NoPackage: seller account created
    NoPackage --> Active: package purchased
    Active --> Active: renew / upgrade (duration stacks)
    Active --> Lapsed: package_invalid_at passes
    Lapsed --> NoPackage: cleanup runs, products unpublished
    NoPackage --> Active: buys again
```

A new seller starts with **no package at all**. `SellerController.php:107` creates the `shops` row with only `user_id` and a slug — `seller_package_id` and `package_invalid_at` stay null, so a fresh seller cannot publish anything until they buy.

---

## 4. The three ways to pay

```mermaid
flowchart TD
    A[Seller picks a package] --> B{amount == 0?}
    B -->|yes| F[purchase_payment_done<br/>activates immediately]
    B -->|no| C{payment route}
    C -->|online gateway| D[Payment/*Controller->pay<br/>session payment_type = seller_package_payment]
    C -->|offline / bank| E[purchase_package_offline<br/>approval = 0, awaits admin]
    D --> F
    E --> G[Admin approves in<br/>Offline Package Payment Requests]
    G --> H[offline_payment_approval<br/>activates]
    F --> I[shops updated: package id, limit, invalid_at]
    H --> I
```

**Free packages** (`amount == 0`) skip payment entirely and activate on the spot — `SellerPackageController.php:160`.

**Online** stores the intent in the session (`payment_type = 'seller_package_payment'`), hands off to a gateway controller resolved by name from the chosen method, and the gateway calls back into `purchase_payment_done()` (`:183`). Roughly 20 gateways implement this branch (Paymob, Iyzico, Stripe, Paystack, Flutterwave, …).

**Offline** writes a `seller_package_payments` row with `approval = 0` and `offline_payment = 1`, plus an uploaded receipt, and the seller waits. Admin approves at `offline_payment_approval()` (`SellerPackagePaymentController.php:31`), which is what actually grants the package.

**Downgrade guard:** picking a package with a smaller `product_upload_limit` than the current one is refused — *"You have more uploaded products than this package limit"* — in both the online and offline paths. Note it compares **package limits**, not the seller's actual product count, so the message can appear even when the seller has few products.

### Activation, in one place

All three paths converge on the same three writes:

```php
$seller->seller_package_id    = <package id>;
$seller->product_upload_limit = $seller_package->product_upload_limit;
$seller->package_invalid_at   = date('Y-m-d', strtotime($seller->package_invalid_at . ' +' . $duration . 'days'));
```

The duration is added to the **existing** expiry, so renewing early stacks time rather than losing it. (See §8 for what that does when the existing date is in the past.)

---

## 5. Where the subscription actually bites

The gate is not one check; it is repeated in several places, and **not identically**.

| Location | Check used |
| --- | --- |
| `Seller/ProductController.php:66, 81, 285, 315` (create/store/edit/update) | `seller_package_validity_check()` |
| `Seller/DigitalProductController.php:43, 64` | `seller_package_validity_check()` |
| `Api/V2/Seller/ProductController.php:102` | `seller_package_validity_check($user_id)` |
| `Api/V2/Seller/SellerAuctionProductController.php:35` | `seller_package_validity_check($user_id)` |
| `ProductController.php:478` (publish toggle) | inline check |
| `ProductController.php:501` (admin approval) | inline check |

**The shared helper** — `Helpers.php:1529`:

```php
$shop->product_upload_limit > $shop->user->products()->count()
  && $shop->package_invalid_at != null
  && Carbon::now()->diffInDays(Carbon::parse($shop->package_invalid_at), false) >= 0
```

All three must hold: under the limit, has a package, not expired. Failure shows *"Please upgrade your package."*

---

## 6. Expiry and cleanup

`SellerPackageController::unpublish_products()` (`:207`) walks **every** shop and, for any whose `package_invalid_at` has passed:

1. sets `published = 0` on every one of that seller's products,
2. clears `seller_package_id` and `package_invalid_at`,
3. clears the cache.

It is reachable only at **`GET /seller_packages/check_for_invalid`** (`routes/seller_package.php:34`) and is expected to be driven by an external cron. See §8 — as shipped it is neither scheduled nor protected.

---

## 7. Customer / classified packages

Simpler: buy credits, spend credits.

- Purchase mirrors the seller flow — free / online / offline, same session key pattern (`payment_type = 'customer_package_payment'`).
- Activation adds to the balance rather than replacing it: `$user->remaining_uploads += $customer_package->product_upload`.
- Spending happens in `CustomerProductController.php:106` — one upload decrements by 1.
- The gate at `CustomerProductController.php:55` simply asks `remaining_uploads > 0`; otherwise the user is redirected to the package list.
- A **free** customer package can only be claimed once — guarded by `customer_package_id != null`.

There is **no expiry** on customer credits.

---

## 8. Findings worth acting on

**1. Expiry never runs on its own.** `app/Console/Kernel.php` has an empty `schedule()`. Nothing calls `check_for_invalid`. Unless a server cron hits that URL, subscriptions **never lapse**: products stay published indefinitely past `package_invalid_at`. The per-request checks still block *new* uploads, so the effect is silent — expired sellers keep selling what they already listed.

**2. The cleanup endpoint is public.** `GET /seller_packages/check_for_invalid` carries only the `web` middleware — no `auth`, no token. Any anonymous visitor can trigger a full scan of every shop and every product, with writes and a cache flush. That is both a data-integrity and a denial-of-service concern.

**3. Renewal stacks onto a stale date.** `package_invalid_at` is extended from its current value. Because of finding #1 that value is often in the **past**, so a seller who renews after lapsing gets `past_date + duration` — which can itself already be expired. They pay and receive nothing. The cleanup routine nulls the field precisely to avoid this, which is why #1 makes #3 worse.

**4. Two different definitions of "used".** The shared helper counts `products()->count()` (all products); the publish and approval checks count `->where('published', 1)->count()`. A seller with unpublished drafts is treated as over-limit by one check and under-limit by the other.

**5. Package prices are pre-migration values.** Amounts are `9.99 / 24.99 / 59.99`, entered when the platform was USD. With the store now on UGX they render as **UGX 10 / UGX 25 / UGX 60** (rounded, since UGX uses 0 decimals). These need re-pricing in shillings.

**6. No package on signup.** Sellers are created with no package and cannot publish until they buy. If the intent is a free tier, either seed a 0-amount package and assign it at registration, or accept that the first action of every new seller is a purchase.

**7. `product_upload_limit` is denormalised.** It is copied onto `shops` at purchase. Editing a `seller_package` afterwards does not change the limit for sellers already on it.

---

## 9. File map

| Concern | File |
| --- | --- |
| Seller package CRUD, purchase, expiry | `app/Http/Controllers/SellerPackageController.php` |
| Offline seller approval | `app/Http/Controllers/SellerPackagePaymentController.php` |
| Customer package purchase | `app/Http/Controllers/CustomerPackageController.php` |
| Offline customer approval | `app/Http/Controllers/CustomerPackagePaymentController.php` |
| Classified upload + credit spend | `app/Http/Controllers/CustomerProductController.php` |
| Validity helper, activation helpers | `app/Http/Helpers.php:1431, 1452, 1529` |
| Seller-side gates | `app/Http/Controllers/Seller/ProductController.php`, `Seller/DigitalProductController.php` |
| API gates | `app/Http/Controllers/Api/V2/Seller/ProductController.php` |
| Routes | `routes/seller_package.php`, `routes/offline_payment.php` |
| Models | `SellerPackage.php`, `SellerPackagePayment.php`, `CustomerPackage.php`, `CustomerPackagePayment.php` |
| Views | `resources/views/seller_packages/`, `resources/views/manual_payment_methods/` |
