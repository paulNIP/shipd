# Shipd Logistics Architecture — Seller, Pickup Point, Delivery Boy

*Explained through the bus-company analogy: a **Bus Company** running **Pickup Points (stages/offices)** and **Buses (delivery runs)**.*

---

## 1. The analogy in one table

Shipd is an Active-eCommerce-style Laravel marketplace. Its shipping domain maps almost one-to-one onto how an up-country bus company moves parcels.

| Bus company world | Shipd model / table | Where it lives |
| --- | --- | --- |
| **Bus company HQ** — owns the brand, sets fares, banks the cash | **Admin / platform** (`user_type = 'admin'`, `business_settings`) | `routes/admin.php` |
| **Consignor / trader** who books a parcel onto a bus | **Seller** (`User` with `user_type='seller'` + `Seller` + `Shop`) | `app/Models/Seller.php`, `app/Models/Shop.php` |
| **Booking office / bus stage** where parcels are dropped and collected | **Pickup Point** (`pickup_points`) | `app/Models/PickupPoint.php` |
| **Stage clerk / office attendant** manning that stage | **Staff** attached to a pickup point (`pickup_points.staff_id`) | `app/Models/Staff.php` |
| **The bus + conductor doing a leg of the trip** | **Delivery Boy** (`User` with `user_type='delivery_boy'` + `DeliveryBoy`) | `app/Models/DeliveryBoy.php` |
| **The route / service class with a fare table** | **Carrier** (`carriers`, `carrier_ranges`, `carrier_range_prices`) | `app/Models/Carrier.php` |
| **The waybill** (one parcel, one consignor, one destination) | **Order** (`orders`) | `app/Models/Order.php` |
| **Items listed on the waybill** | **Order Detail** (`order_details`) | `app/Models/OrderDetail.php` |
| **Whole booking receipt covering several waybills** | **Combined Order** (`combined_orders`) | `app/Models/CombinedOrder.php` |
| **Trip log / manifest stamp at each leg** | **Delivery History** (`delivery_histories`) | `app/Models/DeliveryHistory.php` |
| **Conductor remitting fare cash to the office** | **Delivery Boy Collection** (`delivery_boy_collections`) | `app/Models/DeliveryBoyCollection.php` |
| **Company paying the conductor his cut** | **Delivery Boy Payment** (`delivery_boy_payments`) | `app/Models/DeliveryBoyPayment.php` |

> **The core idea:** a seller is *not* a courier. The seller hands goods to the company. The company decides whether the parcel sits at a **stage** for the customer to collect, rides a **bus (carrier)** with a fare table, or is taken door-to-door by a **conductor (delivery boy)**. Every hand-off is stamped on the waybill (`orders.delivery_status`) and logged on the manifest (`delivery_histories`).

---

## 2. Who talks to whom

```mermaid
graph TB
    subgraph HQ["🏢 Bus Company HQ — Admin"]
        A[Admin / Staff]
        CFG[Delivery Boy Config<br/>salary vs commission]
    end

    subgraph SELLERS["🧑‍💼 Consignors — Sellers"]
        S1[Seller + Shop]
        P1[Products]
    end

    subgraph STAGES["🚏 Pickup Points — Stages / Offices"]
        PP1[Pickup Point A<br/>staff_id, address, phone]
        PP2[Pickup Point B<br/>cash_on_pickup_status]
    end

    subgraph FLEET["🚌 Buses — Delivery Boys & Carriers"]
        DB1[Delivery Boy<br/>total_collection / total_earning]
        CAR[Carrier + fare ranges]
    end

    C[🛒 Customer]

    S1 --> P1
    C -->|places order| ORD[(Order / Waybill)]
    P1 --> ORD
    S1 -->|seller_id| ORD
    ORD -->|shipping_type = pickup_point<br/>pickup_point_id| PP1
    ORD -->|shipping_type = carrier<br/>carrier_id| CAR
    ORD -->|assign_delivery_boy| DB1
    A -->|assigns| DB1
    A --> CFG
    CFG --> DB1
    PP1 -.->|staff sees only<br/>own stage's orders| A
    DB1 -->|hands cash back| A
    A -->|pays earnings| DB1
    DB1 -->|delivers| C
    PP1 -->|customer collects| C
```

---

## 3. Data model (entity relationships)

```mermaid
erDiagram
    USER ||--o| SELLER : "user_type = seller"
    USER ||--o| SHOP : owns
    USER ||--o| DELIVERY_BOY : "user_type = delivery_boy"
    USER ||--o| STAFF : "is staff"
    STAFF ||--o| PICKUP_POINT : mans

    USER ||--o{ ORDER : "places (customer)"
    SELLER ||--o{ ORDER : "fulfils (seller_id)"
    ORDER ||--|{ ORDER_DETAIL : contains
    COMBINED_ORDER ||--|{ ORDER : "splits per seller"

    PICKUP_POINT ||--o{ ORDER : "pickup_point_id"
    CARRIER ||--o{ ORDER : "carrier_id"
    DELIVERY_BOY ||--o{ ORDER : "assign_delivery_boy"

    ORDER ||--o{ DELIVERY_HISTORY : "stamped at each leg"
    DELIVERY_BOY ||--o{ DELIVERY_HISTORY : records
    DELIVERY_BOY ||--o{ DELIVERY_BOY_COLLECTION : "remits cash"
    DELIVERY_BOY ||--o{ DELIVERY_BOY_PAYMENT : "is paid"

    CARRIER ||--o{ CARRIER_RANGE : has
    CARRIER ||--o{ CARRIER_RANGE_PRICE : "fare table"
```

### Key columns

**`orders`** — the waybill. The three routing columns are mutually exclusive in practice:

| Column | Meaning (bus terms) |
| --- | --- |
| `seller_id` | which consignor's goods this waybill carries |
| `shipping_type` | `home_delivery` \| `pickup_point` \| `carrier` — *door-to-door*, *collect at stage*, or *ride the bus* |
| `pickup_point_id` | which stage holds the parcel (0 when not a stage booking) |
| `carrier_id` | which route/service was booked, drives the fare |
| `assign_delivery_boy` | which conductor is running this leg (FK to `users.id`) |
| `delivery_status` | position on the journey — see §5 |
| `payment_type` / `payment_status` | prepaid vs **cash on delivery** (fare collected at the door) |
| `tracking_code`, `code` | waybill number the customer quotes at the stage |
| `cancel_request`, `cancel_request_at` | conductor asking the office to void a waybill |
| `delivery_history_date` | timestamp of the last manifest stamp |

**`pickup_points`** (`shop.sql`) — `staff_id`, `name`, `address`, `phone`, `pick_up_status` (stage open for business), `cash_on_pickup_status` (this stage accepts cash when the customer collects). Names/addresses are translatable via `pickup_point_translations`.

**`delivery_boys`** — `user_id`, plus the two running balances that make this whole thing work: `total_collection` (cash the conductor is holding on behalf of the company) and `total_earning` (commission owed to the conductor).

---

## 4. The parcel's journey

```mermaid
sequenceDiagram
    participant C as Customer
    participant CO as Checkout
    participant S as Seller (consignor)
    participant A as Admin (HQ)
    participant PP as Pickup Point (stage)
    participant DB as Delivery Boy (bus)

    C->>CO: Chooses shipping per seller
    Note over CO: CheckoutController.php:437-451<br/>sets shipping_type + pickup_point_id/carrier_id
    CO->>A: Order created per seller
    Note over A: OrderController.php:243-250

    alt shipping_type = pickup_point
        S->>PP: Drops goods at the stage
        PP->>C: Customer collects, pays if cash_on_pickup_status
        Note over PP: stage staff only sees its own orders<br/>OrderController.php:64-75
    else home_delivery / carrier
        A->>DB: assign_delivery_boy
        Note over A,DB: OrderController.php:531<br/>+ email & SMS to the conductor
        DB->>S: Picks up → status picked_up
        DB->>C: on_the_way → delivered
        Note over DB: store_delivery_history()<br/>DeliveryBoyController.php:540
        C-->>DB: Pays cash (if COD)
        DB->>A: Remits cash → total_collection reduced
        Note over A: collection_from_delivery_boy()<br/>DeliveryBoyController.php:242
        A->>DB: Pays commission → total_earning reduced
        Note over A: paid_to_delivery_boy()<br/>DeliveryBoyController.php:289
    end
```

### The three shipping modes side by side

| | `pickup_point` | `home_delivery` | `carrier` |
| --- | --- | --- | --- |
| **Bus analogy** | Parcel waits at the stage office | Conductor takes it to the door | Booked onto a scheduled route with a fare table |
| **Set where** | `CheckoutController.php:438-440` | `CheckoutController.php:442` | `CheckoutController.php:448-450` |
| **Shipping cost** | 0 | `getShippingCost(...)` | `getShippingCost(..., carrier_id)` → `carrier_range_prices` |
| **Who closes it out** | Pickup point staff | Delivery boy | Delivery boy or carrier, per setup |
| **Cash handling** | `cash_on_pickup_status` on the stage | COD → `delivery_boys.total_collection` | Depends on mode |

---

## 5. Delivery status = where the parcel is on the route

```mermaid
stateDiagram-v2
    [*] --> pending: waybill written
    pending --> confirmed: HQ accepts the booking
    confirmed --> picked_up: conductor collects from consignor
    picked_up --> on_the_way: bus departs
    on_the_way --> delivered: handed to customer
    pending --> cancelled
    confirmed --> cancelled
    picked_up --> cancelled
    on_the_way --> cancelled
    delivered --> [*]
    cancelled --> [*]
```

The six values (`pending`, `confirmed`, `picked_up`, `on_the_way`, `delivered`, `cancelled`) are defined in `resources/views/backend/sales/show.blade.php:62-80` and driven by `OrderController::update_delivery_status()` (`app/Http/Controllers/OrderController.php:366`).

A delivery boy only ever sees his own slice of the fleet — every query in `DeliveryBoyController` is scoped by `where('assign_delivery_boy', Auth::user()->id)`:

| Conductor's screen | Filter | Route |
| --- | --- | --- |
| Assigned | `pending` / `confirmed` | `/assigned-deliveries` |
| Picked up | `picked_up` | `/pickup-deliveries` |
| On the way | `on_the_way` | `/on-the-way-deliveries` |
| Completed | `DeliveryHistory` where `delivered` | `/completed-deliveries` |
| Cancelled | `cancelled` | `/cancelled-deliveries` |

All defined in `routes/delivery_boy.php`.

---

## 6. Money flow — the conductor's till

This is the part most bus-parcel operations get wrong, and the model here is worth understanding precisely.

```mermaid
graph LR
    C[Customer pays cash<br/>on delivery] -->|grand_total| TC["delivery_boys.total_collection<br/>(company's money, in the conductor's pocket)"]
    D[Delivery marked 'delivered'] -->|commission setting| TE["delivery_boys.total_earning<br/>(conductor's money, in the company's books)"]
    TC -->|collection_from_delivery_boy| ADM[HQ cash box<br/>+ delivery_boy_collections row]
    ADM -->|paid_to_delivery_boy| PAY[Conductor paid<br/>+ delivery_boy_payments row]
    TE --> PAY
```

Both balances move inside `store_delivery_history()` (`app/Http/Controllers/DeliveryBoyController.php:540`) the moment a status hits `delivered`:

- If `delivery_boy_payment_type` is `commission`, `delivery_boy_commission` is added to `total_earning` and written to `delivery_histories.earning`. The alternative setting is `salary`, where nothing accrues per delivery.
- If `payment_type` is `cash_on_delivery`, `grand_total` is added to `total_collection`, the order flips to `payment_status = 'paid'`, and `calculateCommissionAffilationClubPoint($order)` runs once (guarded by `commission_calculated`) to split seller earnings, affiliate cuts and club points.

Settlement is two separate, opposite-direction transactions — never netted:

| Action | Effect | Guard |
| --- | --- | --- |
| `collection_from_delivery_boy()` (`:242`) | `total_collection -= payout_amount`, logs `DeliveryBoyCollection` | Cannot exceed `total_collection` |
| `paid_to_delivery_boy()` (`:289`) | `total_earning -= paid_amount`, logs `DeliveryBoyPayment` | Cannot exceed `total_earning` |

---

## 7. Who can see and do what

| Role | Scope | Enforced by |
| --- | --- | --- |
| **Admin** | Everything | `middleware(['auth','admin'])` in `routes/*.php` |
| **Staff at a stage** | Only orders with `shipping_type='pickup_point'` **and** `pickup_point_id = own stage` | `OrderController.php:64-75` via `view_pickup_point_orders` |
| **Seller** | Only own `order_details` (`seller_id`); can update status on own lines only | `OrderController.php:387-395` |
| **Delivery boy** | Only orders where `assign_delivery_boy = own user id` | Every query in `DeliveryBoyController` |
| **Customer** | Own orders, by `tracking_code` | `routes/web.php` |

Granular staff permissions gate the HQ side: `view_all_delivery_boy`, `add_delivery_boy`, `assign_delivery_boy_for_orders`, `collect_from_delivery_boy`, `pay_to_delivery_boy`, `pickup_point_setup`, `view_pickup_point_orders`, `order_cancle_request_by_delivery_boy` — declared in the constructors of `DeliveryBoyController` and `PickupPointController`.

The whole delivery-boy layer is an **addon**, gated at runtime by `addon_is_activated('delivery_boy')` (e.g. `OrderController.php:533`). With it off, the system degrades to seller → pickup point / carrier only.

---

## 8. Reading it as a bus company

If you are adapting Shipd to run an actual bus-parcel business, here is the honest mapping:

**What already fits**
- **Stage network** — `pickup_points` is exactly a branch office: name, address, phone, an attendant, an open/closed flag, and a cash-accepting flag. Staff scoping is already per-stage.
- **Fare tables** — `carriers` + `carrier_ranges` + `carrier_range_prices` is a weight/distance fare grid per route.
- **Conductor float** — the `total_collection` / `total_earning` pair models "company cash in the conductor's pocket" vs "conductor's pay in the company's books" correctly, with settlement audited in two history tables.
- **Manifest** — `delivery_histories` gives a per-leg, per-conductor trail with earning and collection stamped on each row.

**What does not fit out of the box**
- **A parcel visits only one stage.** `orders.pickup_point_id` is a single FK, so there is no *origin stage → destination stage* pair and therefore no trunk leg between towns. A real bus booking needs both ends.
- **No vehicle or trip entity.** A delivery boy is a person, not a bus with a number plate, a departure time, and a manifest of many parcels. Today the grouping of parcels onto a trip is implicit (all orders assigned to one conductor).
- **No multi-leg routing.** The status machine is linear and single-hop; *drop at origin stage → trunk bus → destination stage → last-mile* would need either chained `delivery_histories` rows with a leg number, or a proper `trips` table.
- **No stage-to-stage stock ledger.** Nothing tracks "parcel is currently sitting at Stage B", only that it is `on_the_way`.

**Smallest change that would carry a real bus model**: add `origin_pickup_point_id` alongside `pickup_point_id`, add a `trips` table (vehicle, route, departure, conductor), and give `delivery_histories` a `leg` / `trip_id` column. The money model and permission model can stay exactly as they are.

---

## 9. File map

| Concern | File |
| --- | --- |
| Order model + all relations | `app/Models/Order.php` |
| Pickup point model | `app/Models/PickupPoint.php` |
| Delivery boy models | `app/Models/DeliveryBoy.php`, `DeliveryHistory.php`, `DeliveryBoyCollection.php`, `DeliveryBoyPayment.php` |
| Carrier / fare tables | `app/Models/Carrier.php`, `CarrierRange.php`, `CarrierRangePrice.php` |
| Shipping choice at checkout | `app/Http/Controllers/CheckoutController.php:437-451` |
| Order creation, status, assignment | `app/Http/Controllers/OrderController.php` |
| Conductor screens + settlement | `app/Http/Controllers/DeliveryBoyController.php` |
| Stage CRUD | `app/Http/Controllers/PickupPointController.php` |
| Mobile/API equivalents | `app/Http/Controllers/Api/V2/DeliveryBoyController.php`, `app/Http/Resources/V2/PickupPointResource.php` |
| Routes | `routes/delivery_boy.php`, `routes/admin.php`, `routes/seller.php`, `routes/api.php` |
| Schema | `shop.sql` (`orders`, `pickup_points`, `users`), `sqlupdates/*.sql` |


The mapping it uses:

  ┌─────────────────┬─────────────────────────┐
  │    Bus world    │          Shipd          │
  ├─────────────────┼─────────────────────────┤
  │ Bus company HQ  │ Admin / platform        │
  │                 │ settings                │
  ├───────────────┼────────────────────────────┤
  │ Consignor     │                            │
  │ (trader       │ Seller + Shop              │
  │ booking a     │                            │
  │ parcel)       │                            │
  ├───────────────┼────────────────────────────┤
  │ Booking       │ pickup_points (+ its staff │
  │ office /      │  attendant)                │
  │ stage         │                            │
  ├───────────────┼────────────────────────────┤
  │ Bus +         │                            │
  │ conductor     │ Delivery Boy               │
  │ doing a leg   │                            │
  ├───────────────┼────────────────────────────┤
  │ Route with a  │ carriers +                 │
  │ fare table    │ carrier_range_prices       │
  ├───────────────┼────────────────────────────┤
  │ Waybill       │ orders                     │
  ├───────────────┼────────────────────────────┤
  │ Manifest      │ delivery_histories         │
  │ stamp per leg │                            │
  ├───────────────┼────────────────────────────┤
  │ Conductor     │                            │
  │ remitting     │ delivery_boy_collections   │
  │ fare cash     │                            │
  └───────────────┴────────────────────────────┘
