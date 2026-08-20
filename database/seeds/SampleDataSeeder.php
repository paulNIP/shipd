<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeds a realistic demo catalogue + storefront activity.
 *
 * NOTE: every write here goes through the query builder (DB::table) rather than
 * Eloquent. Models in this project use the PreventDemoModeChanges trait, whose
 * static passthroughs (create/firstOrNew/updateOrCreate/insert/...) recurse
 * infinitely -- see app/Traits/PreventDemoModeChanges.php. The query builder
 * sidesteps that entirely.
 *
 * Re-runnable: wipes only the tables it owns, then reseeds.
 */
class SampleDataSeeder extends Seeder
{
    private $now;
    private $adminId;
    private $imgIds = [];

    public function run()
    {
        $this->now = date('Y-m-d H:i:s');
        $this->adminId = DB::table('users')->where('user_type', 'admin')->value('id');
        if (!$this->adminId) {
            $this->command->error('No admin user found - create one first.');
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        $this->clean();
        $this->command->info('Cleaned previous sample data.');

        $this->seedImages();

        [$cats, $brands] = $this->seedTaxonomy();
        $this->command->info(count($cats) . ' categories, ' . count($brands) . ' brands.');

        $people = $this->seedPeople();
        $this->command->info(count($people['customers']) . ' customers, ' . count($people['delivery']) . ' delivery boys, ' . count($people['sellers']) . ' sellers.');

        $products = $this->seedProducts($cats, $brands, $people['sellers']);
        $this->command->info(count($products) . ' products (' . count($this->imgIds) . ' images generated).');

        $this->seedHomeCategories($cats);
        $this->seedReviews($products, $people['customers']);
        $this->seedOrders($products, $people);
        $this->seedAddonData();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        $this->command->info('Sample data seeded.');
    }

    /** Remove anything a previous run of this seeder created. */
    private function clean()
    {
        foreach ([
            'order_details', 'orders', 'combined_orders', 'delivery_histories',
            'reviews', 'wishlists', 'carts', 'product_stocks', 'product_categories',
            'product_translations', 'products',
            'category_translations', 'categories',
            'brand_translations', 'brands',
            'seller_package_translations', 'seller_packages',
            'manual_payment_methods', 'home_categories', 'uploads',
        ] as $t) {
            if (DB::getSchemaBuilder()->hasTable($t)) {
                DB::table($t)->delete();
                DB::statement("ALTER TABLE `$t` AUTO_INCREMENT = 1");
            }
        }
        // sample people only - never touch admin / pre-existing seeded accounts
        $ids = DB::table('users')->where('email', 'like', '%@sample.test')->pluck('id');
        if ($ids->count()) {
            DB::table('delivery_boys')->whereIn('user_id', $ids)->delete();
            DB::table('shops')->whereIn('user_id', $ids)->delete();
            DB::table('sellers')->whereIn('user_id', $ids)->delete();
            DB::table('users')->whereIn('id', $ids)->delete();
        }
    }

    /** Build a simple branded placeholder JPEG and register it in `uploads`. */
    private function makeImage($label, $sub, $rgb)
    {
        $small = imagecreatetruecolor(200, 200);
        imagefill($small, 0, 0, imagecolorallocate($small, $rgb[0], $rgb[1], $rgb[2]));
        // darker footer band
        imagefilledrectangle($small, 0, 150, 200, 200, imagecolorallocate($small,
            max(0, $rgb[0] - 40), max(0, $rgb[1] - 40), max(0, $rgb[2] - 40)));
        $white = imagecolorallocate($small, 255, 255, 255);
        $lines = explode("\n", wordwrap($label, 22, "\n", true));
        $y = 55 - (count($lines) * 5);
        foreach (array_slice($lines, 0, 4) as $line) {
            imagestring($small, 5, (int)((200 - strlen($line) * 9) / 2), $y, $line, $white);
            $y += 16;
        }
        imagestring($small, 3, (int)((200 - strlen($sub) * 7) / 2), 168, $sub, $white);

        $big = imagecreatetruecolor(600, 600);
        imagecopyresized($big, $small, 0, 0, 0, 0, 600, 600, 200, 200);

        $name = 'uploads/all/' . Str::random(40) . '.jpg';
        $abs  = base_path('public/' . $name);
        @mkdir(dirname($abs), 0777, true);
        imagejpeg($big, $abs, 88);
        imagedestroy($small);
        imagedestroy($big);

        return DB::table('uploads')->insertGetId([
            'file_original_name' => Str::slug($label),
            'file_name'  => $name,
            'user_id'    => $this->adminId,
            'file_size'  => filesize($abs),
            'extension'  => 'jpg',
            'type'       => 'image',
            'created_at' => $this->now,
            'updated_at' => $this->now,
        ]);
    }

    private function seedImages()
    {
        // palette reused per brand so a brand's products look related
        $this->palette = [
            'Apple' => [90, 96, 105], 'Samsung' => [28, 61, 138], 'Sony' => [33, 33, 33],
            'Nike' => [200, 60, 40], 'Adidas' => [24, 24, 24], 'IKEA' => [0, 88, 163],
            'Canon' => [178, 34, 34], "L'Oreal" => [176, 48, 96], 'Logitech' => [0, 120, 160],
            'Zara' => [70, 70, 70],
        ];
    }
    private $palette = [];

    private function seedTaxonomy()
    {
        $tree = [
            'Electronics'        => ['Smartphones', 'Laptops', 'Headphones', 'Cameras'],
            'Fashion'            => ["Men's Clothing", "Women's Clothing", 'Footwear', 'Watches'],
            'Home & Living'      => ['Furniture', 'Kitchen & Dining', 'Home Decor'],
            'Sports & Outdoors'  => ['Fitness Equipment', 'Outdoor Gear'],
            'Beauty & Health'    => ['Skincare', 'Fragrances'],
        ];
        $cats = [];
        $order = 1;
        foreach ($tree as $parent => $children) {
            $pid = $this->insertCategory($parent, 0, 0, $order++, true);
            $cats[$parent] = $pid;
            foreach ($children as $child) {
                $cats[$child] = $this->insertCategory($child, $pid, 1, $order++, false);
            }
        }

        $brands = [];
        foreach (array_keys($this->palette) as $b) {
            $id = DB::table('brands')->insertGetId([
                'name' => $b, 'slug' => Str::slug($b), 'top' => 1,
                'meta_title' => $b, 'meta_description' => "Shop $b products.",
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            DB::table('brand_translations')->insert([
                'brand_id' => $id, 'name' => $b, 'lang' => 'en',
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            $brands[$b] = $id;
        }
        return [$cats, $brands];
    }

    private function insertCategory($name, $parent, $level, $order, $featured)
    {
        $id = DB::table('categories')->insertGetId([
            'name' => $name, 'parent_id' => $parent, 'level' => $level,
            'order_level' => $order, 'commision_rate' => 5,
            'featured' => $featured ? 1 : 0, 'top' => $featured ? 1 : 0, 'digital' => 0,
            'slug' => Str::slug($name), 'meta_title' => $name,
            'meta_description' => "Browse $name products.",
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        DB::table('category_translations')->insert([
            'category_id' => $id, 'name' => $name, 'lang' => 'en',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        return $id;
    }

    private function seedPeople()
    {
        $names = [
            'Amara Okafor', 'Liam Chen', 'Sofia Rossi', 'Noah Patel', 'Elena Vargas',
            'Kwame Mensah', 'Yuki Tanaka', 'Mia Lindqvist', 'Omar Haddad', 'Grace Mwangi',
            'Lucas Fernandes', 'Priya Nair', 'Tomas Novak', 'Aisha Bello', 'Daniel Kim',
        ];
        $customers = [];
        foreach ($names as $i => $n) {
            $customers[] = DB::table('users')->insertGetId([
                'name' => $n,
                'email' => Str::slug($n, '.') . '@sample.test',
                'email_verified_at' => $this->now,
                'password' => Hash::make('password'),
                'user_type' => 'customer', 'banned' => 0,
                'phone' => '+1555' . str_pad($i + 100, 4, '0', STR_PAD_LEFT),
                'address' => (100 + $i) . ' Market Street',
                'city' => 'Springfield', 'country' => 'United States', 'postal_code' => '01' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'balance' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime("-" . (150 - $i * 7) . " days")),
                'updated_at' => $this->now,
            ]);
        }

        // extra seller + shop
        $sellerUser = DB::table('users')->insertGetId([
            'name' => 'Northwind Traders', 'email' => 'northwind@sample.test',
            'email_verified_at' => $this->now, 'password' => Hash::make('password'),
            'user_type' => 'seller', 'banned' => 0, 'phone' => '+15550001',
            'address' => '9 Harbour Road', 'city' => 'Springfield', 'country' => 'United States',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        DB::table('sellers')->insert([
            'user_id' => $sellerUser, 'verification_status' => 1, 'rating' => 4.6,
            'num_of_reviews' => 18, 'num_of_sale' => 0, 'cash_on_delivery_status' => 1,
            'admin_to_pay' => 0, 'remaining_uploads' => 100,
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);
        DB::table('shops')->insert([
            'user_id' => $sellerUser, 'name' => 'Northwind Traders',
            'slug' => 'northwind-traders', 'phone' => '+15550001',
            'address' => '9 Harbour Road, Springfield', 'rating' => 4.6,
            'num_of_reviews' => 18, 'num_of_sale' => 0, 'verification_status' => 1,
            'cash_on_delivery_status' => 1, 'admin_to_pay' => 0, 'shipping_cost' => 5,
            'meta_title' => 'Northwind Traders', 'meta_description' => 'Quality goods since 1994.',
            'created_at' => $this->now, 'updated_at' => $this->now,
        ]);

        // existing seller (from the base dump) also sells
        $existingSeller = DB::table('users')->where('user_type', 'seller')
            ->where('email', 'not like', '%@sample.test')->value('id');

        // delivery boys
        $delivery = [];
        foreach (['Marcus Reed', 'Ivan Petrov'] as $i => $n) {
            $uid = DB::table('users')->insertGetId([
                'name' => $n, 'email' => Str::slug($n, '.') . '@sample.test',
                'email_verified_at' => $this->now, 'password' => Hash::make('password'),
                'user_type' => 'delivery_boy', 'banned' => 0,
                'phone' => '+15559' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'address' => 'Depot ' . ($i + 1), 'city' => 'Springfield', 'country' => 'United States',
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            DB::table('delivery_boys')->insert([
                'user_id' => $uid, 'total_collection' => 0, 'total_earning' => 0,
                'monthly_salary' => 1800, 'order_commission' => 3,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            $delivery[] = $uid;
        }
        // include any pre-existing delivery boy
        foreach (DB::table('users')->where('user_type', 'delivery_boy')
            ->where('email', 'not like', '%@sample.test')->pluck('id') as $id) {
            $delivery[] = $id;
        }

        $sellers = array_values(array_filter([$sellerUser, $existingSeller]));
        return compact('customers', 'delivery', 'sellers');
    }

    private function catalogue()
    {
        return [
            ['iPhone 15 Pro', 'Smartphones', 'Apple', 1099, 40],
            ['iPhone 15', 'Smartphones', 'Apple', 799, 60],
            ['Galaxy S24 Ultra', 'Smartphones', 'Samsung', 1199, 35],
            ['Galaxy A55', 'Smartphones', 'Samsung', 399, 90],
            ['Xperia 1 VI', 'Smartphones', 'Sony', 1399, 15],
            ['MacBook Air M3', 'Laptops', 'Apple', 1099, 30],
            ['MacBook Pro 14', 'Laptops', 'Apple', 1999, 18],
            ['Galaxy Book4 Pro', 'Laptops', 'Samsung', 1349, 22],
            ['VAIO SX14', 'Laptops', 'Sony', 1599, 10],
            ['MX Master 3S Mouse', 'Laptops', 'Logitech', 99, 120],
            ['MX Keys S Keyboard', 'Laptops', 'Logitech', 109, 95],
            ['AirPods Pro 2', 'Headphones', 'Apple', 249, 150],
            ['WH-1000XM5', 'Headphones', 'Sony', 399, 70],
            ['Galaxy Buds3 Pro', 'Headphones', 'Samsung', 249, 80],
            ['Zone Vibe 100', 'Headphones', 'Logitech', 99, 60],
            ['EOS R6 Mark II', 'Cameras', 'Canon', 2499, 12],
            ['EOS R50', 'Cameras', 'Canon', 679, 28],
            ['Alpha A7 IV', 'Cameras', 'Sony', 2498, 9],
            ['Sportswear Hoodie', "Men's Clothing", 'Nike', 75, 200],
            ['Essentials Tee', "Men's Clothing", 'Adidas', 25, 300],
            ['Slim Fit Blazer', "Men's Clothing", 'Zara', 129, 55],
            ['Midi Wrap Dress', "Women's Clothing", 'Zara', 89, 70],
            ['Dri-FIT Leggings', "Women's Clothing", 'Nike', 55, 180],
            ['Track Jacket', "Women's Clothing", 'Adidas', 70, 140],
            ['Air Max 270', 'Footwear', 'Nike', 150, 110],
            ['Pegasus 41', 'Footwear', 'Nike', 140, 130],
            ['Ultraboost 5', 'Footwear', 'Adidas', 190, 85],
            ['Samba OG', 'Footwear', 'Adidas', 100, 160],
            ['Watch Series 9', 'Watches', 'Apple', 399, 65],
            ['Galaxy Watch7', 'Watches', 'Samsung', 299, 75],
            ['MALM Bed Frame', 'Furniture', 'IKEA', 279, 25],
            ['POANG Armchair', 'Furniture', 'IKEA', 129, 40],
            ['BILLY Bookcase', 'Furniture', 'IKEA', 69, 90],
            ['365+ Cookware Set', 'Kitchen & Dining', 'IKEA', 89, 60],
            ['VARDAGEN Dinnerware', 'Kitchen & Dining', 'IKEA', 45, 100],
            ['RIBBA Frame Set', 'Home Decor', 'IKEA', 25, 220],
            ['FADO Table Lamp', 'Home Decor', 'IKEA', 35, 130],
            ['Adjustable Dumbbell', 'Fitness Equipment', 'Adidas', 149, 45],
            ['Training Mat', 'Fitness Equipment', 'Nike', 45, 190],
            ['Resistance Band Set', 'Fitness Equipment', 'Adidas', 29, 240],
            ['Hiking Backpack 30L', 'Outdoor Gear', 'Nike', 110, 70],
            ['Terrex Rain Jacket', 'Outdoor Gear', 'Adidas', 180, 50],
            ['Revitalift Serum', 'Skincare', "L'Oreal", 29, 300],
            ['Hydra Genius Lotion', 'Skincare', "L'Oreal", 19, 350],
            ['Signature Eau de Parfum', 'Fragrances', "L'Oreal", 65, 120],
        ];
    }

    private function seedProducts($cats, $brands, $sellers)
    {
        $ids = [];
        foreach ($this->catalogue() as $i => [$name, $cat, $brand, $price, $stock]) {
            $rgb = $this->palette[$brand] ?? [80, 80, 80];
            $img = $this->makeImage($name, $brand, $rgb);
            $this->imgIds[] = $img;

            // ~40% of the catalogue belongs to a seller, rest is admin-owned
            $bySeller = ($i % 5 < 2) && $sellers;
            $ownerId  = $bySeller ? $sellers[$i % count($sellers)] : $this->adminId;

            $discount = in_array($i % 7, [0, 3]) ? ($i % 7 === 0 ? 10 : 5) : 0;
            $slug = Str::slug($name) . '-' . ($i + 1);

            $pid = DB::table('products')->insertGetId([
                'name' => $name,
                'added_by' => $bySeller ? 'seller' : 'admin',
                'user_id' => $ownerId,
                'category_id' => $cats[$cat],
                'brand_id' => $brands[$brand],
                'photos' => (string)$img,
                'thumbnail_img' => (string)$img,
                'tags' => strtolower($brand . ',' . $cat . ',' . $name),
                'description' => "<p>The <strong>$name</strong> from $brand. A sample catalogue entry created by the demo seeder, filed under $cat.</p><ul><li>Sample specification line one</li><li>Sample specification line two</li><li>Backed by a 12 month warranty</li></ul>",
                'unit_price' => $price,
                'purchase_price' => round($price * 0.68, 2),
                'variant_product' => 0,
                'todays_deal' => ($i % 9 === 0) ? 1 : 0,
                'published' => 1,
                'approved' => 1,
                'stock_visibility_state' => 'quantity',
                'cash_on_delivery' => 1,
                'featured' => ($i % 6 === 0) ? 1 : 0,
                'seller_featured' => 0,
                'current_stock' => $stock,
                'unit' => 'pc',
                'weight' => 0.5,
                'min_qty' => 1,
                'low_stock_quantity' => 5,
                'discount' => $discount,
                'discount_type' => 'percent',
                'tax' => 0, 'tax_type' => 'percent',
                'shipping_type' => 'free', 'shipping_cost' => 0,
                'is_quantity_multiplied' => 0,
                'est_shipping_days' => 3 + ($i % 5),
                'num_of_sale' => 0,
                'meta_title' => $name,
                'meta_description' => "Buy $name from $brand.",
                'meta_img' => (string)$img,
                'slug' => $slug,
                'rating' => 0,
                'digital' => 0, 'auction_product' => 0, 'wholesale_product' => 0,
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . (160 - $i * 3) . ' days')),
                'updated_at' => $this->now,
            ]);

            DB::table('product_translations')->insert([
                'product_id' => $pid, 'name' => $name, 'unit' => 'pc',
                'description' => "The $name from $brand.", 'lang' => 'en',
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            DB::table('product_stocks')->insert([
                'product_id' => $pid, 'variant' => '',
                'sku' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brand), 0, 3)) . '-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'price' => $price, 'qty' => $stock, 'image' => $img,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);

            // Category browsing goes through the product_categories pivot
            // (Product::categories() is a belongsToMany), not products.category_id.
            // Link the leaf category and every ancestor so parent pages list it too.
            $linkId = $cats[$cat];
            $seen = [];
            while ($linkId && !in_array($linkId, $seen)) {
                $seen[] = $linkId;
                DB::table('product_categories')->insert([
                    'product_id' => $pid, 'category_id' => $linkId,
                ]);
                $linkId = (int) DB::table('categories')->where('id', $linkId)->value('parent_id');
            }

            $ids[] = ['id' => $pid, 'price' => $price, 'owner' => $ownerId, 'seller' => $bySeller];
        }
        return $ids;
    }

    private function seedReviews($products, $customers)
    {
        $comments = [
            'Exactly as described, shipped quickly.',
            'Good value for the price. Would buy again.',
            'Solid build quality, very happy with it.',
            'Does the job well, no complaints.',
            'Arrived earlier than expected. Recommended.',
            'Decent, though the packaging could be better.',
        ];
        foreach ($products as $n => $p) {
            $count = ($n % 4);           // 0-3 reviews per product
            if (!$count) continue;
            $sum = 0;
            for ($i = 0; $i < $count; $i++) {
                $rating = 3 + (($n + $i) % 3);   // 3..5
                $sum += $rating;
                DB::table('reviews')->insert([
                    'product_id' => $p['id'],
                    'user_id' => $customers[($n + $i) % count($customers)],
                    'rating' => $rating,
                    'comment' => $comments[($n + $i) % count($comments)],
                    'status' => 1, 'viewed' => 1,
                    'created_at' => date('Y-m-d H:i:s', strtotime('-' . (60 - $i * 3) . ' days')),
                    'updated_at' => $this->now,
                ]);
            }
            DB::table('products')->where('id', $p['id'])->update(['rating' => round($sum / $count, 2)]);
        }
    }

    private function seedOrders($products, $people)
    {
        $customers = $people['customers'];
        $delivery  = $people['delivery'];
        $flows = [
            ['delivered', 'paid'], ['delivered', 'paid'], ['delivered', 'paid'],
            ['on_the_way', 'paid'], ['picked_up', 'paid'], ['confirmed', 'paid'],
            ['pending', 'unpaid'], ['pending', 'unpaid'], ['cancelled', 'unpaid'],
        ];
        $payTypes = ['cash_on_delivery', 'paypal', 'stripe', 'bank_payment'];

        for ($o = 0; $o < 34; $o++) {
            $cust = $customers[$o % count($customers)];
            [$dStatus, $pStatus] = $flows[$o % count($flows)];
            $placed = strtotime('-' . (115 - $o * 3) . ' days');
            $addr = json_encode([
                'name' => 'Sample Customer', 'email' => 'customer@sample.test',
                'address' => (100 + $o) . ' Market Street', 'country' => 'United States',
                'state' => 'Illinois', 'city' => 'Springfield',
                'postal_code' => '01' . str_pad($o, 3, '0', STR_PAD_LEFT),
                'phone' => '+1555' . str_pad($o + 100, 4, '0', STR_PAD_LEFT),
            ]);

            // 1-3 line items
            $lines = [];
            $n = 1 + ($o % 3);
            for ($l = 0; $l < $n; $l++) {
                $lines[] = $products[($o * 3 + $l * 7) % count($products)];
            }
            $total = 0;
            foreach ($lines as $li) { $total += $li['price']; }

            $combinedId = DB::table('combined_orders')->insertGetId([
                'user_id' => $cust, 'shipping_address' => $addr, 'grand_total' => $total,
                'created_at' => date('Y-m-d H:i:s', $placed), 'updated_at' => date('Y-m-d H:i:s', $placed),
            ]);

            $sellerOwner = $lines[0]['owner'];
            $assign = null;
            if (in_array($dStatus, ['picked_up', 'on_the_way', 'delivered']) && $delivery) {
                $assign = $delivery[$o % count($delivery)];
            }

            $orderId = DB::table('orders')->insertGetId([
                'combined_order_id' => $combinedId,
                'user_id' => $cust,
                'seller_id' => $sellerOwner,
                'assign_delivery_boy' => $assign,
                'shipping_address' => $addr,
                'shipping_type' => 'home_delivery',
                'order_from' => 'website',
                'delivery_status' => $dStatus,
                'payment_type' => $payTypes[$o % count($payTypes)],
                'payment_status' => $pStatus,
                'grand_total' => $total,
                'coupon_discount' => 0,
                'code' => date('Ymd', $placed) . '-' . str_pad($o + 1, 5, '0', STR_PAD_LEFT),
                'tracking_code' => strtoupper(Str::random(10)),
                'date' => $placed,
                'viewed' => 1, 'delivery_viewed' => 1, 'payment_status_viewed' => 1,
                'commission_calculated' => $dStatus === 'delivered' ? 1 : 0,
                'delivery_history_date' => date('Y-m-d H:i:s', $placed),
                'created_at' => date('Y-m-d H:i:s', $placed),
                'updated_at' => date('Y-m-d H:i:s', $placed),
            ]);

            foreach ($lines as $li) {
                DB::table('order_details')->insert([
                    'order_id' => $orderId, 'seller_id' => $li['owner'],
                    'product_id' => $li['id'], 'variation' => '',
                    'price' => $li['price'], 'tax' => 0, 'shipping_cost' => 0,
                    'quantity' => 1, 'payment_status' => $pStatus,
                    'delivery_status' => $dStatus, 'shipping_type' => 'home_delivery',
                    'created_at' => date('Y-m-d H:i:s', $placed),
                    'updated_at' => date('Y-m-d H:i:s', $placed),
                ]);
                if ($dStatus === 'delivered') {
                    DB::table('products')->where('id', $li['id'])->increment('num_of_sale');
                }
            }

            // delivery trail
            if ($assign) {
                $dbRow = DB::table('delivery_boys')->where('user_id', $assign)->first();
                $steps = ['picked_up' => ['assigned', 'picked_up'],
                          'on_the_way' => ['assigned', 'picked_up', 'on_the_way'],
                          'delivered' => ['assigned', 'picked_up', 'on_the_way', 'delivered']][$dStatus];
                foreach ($steps as $s => $step) {
                    DB::table('delivery_histories')->insert([
                        'delivery_boy_id' => $assign,
                        'order_id' => $orderId,
                        'delivery_status' => $step,
                        'payment_type' => $payTypes[$o % count($payTypes)],
                        'earning' => $step === 'delivered' ? 3 : 0,
                        'collection' => ($step === 'delivered' && $pStatus === 'paid') ? $total : 0,
                        'created_at' => date('Y-m-d H:i:s', $placed + $s * 3600),
                        'updated_at' => date('Y-m-d H:i:s', $placed + $s * 3600),
                    ]);
                }
                if ($dStatus === 'delivered' && $dbRow) {
                    DB::table('delivery_boys')->where('user_id', $assign)->update([
                        'total_earning' => DB::raw('total_earning + 3'),
                        'total_collection' => DB::raw('total_collection + ' . (float)$total),
                    ]);
                }
            }
        }
    }

    /** Populate the homepage "categories" strip (Admin > Website Setup > Home categories). */
    private function seedHomeCategories($cats)
    {
        $ids = [];
        foreach (['Electronics', 'Fashion', 'Home & Living', 'Sports & Outdoors', 'Beauty & Health'] as $top) {
            $subs = DB::table('categories')->where('parent_id', $cats[$top])->pluck('id')->all();
            DB::table('home_categories')->insert([
                'category_id' => $cats[$top],
                'subsubcategories' => json_encode($subs),
                'status' => 1,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            $ids[] = $cats[$top];
        }

        // The classic/metro/minima themes render this strip from the
        // business_settings 'home_categories' JSON value, not the table above.
        DB::table('business_settings')->updateOrInsert(
            ['type' => 'home_categories'],
            ['value' => json_encode(array_map('strval', $ids))]
        );
    }

    private function seedAddonData()
    {
        foreach ([['Basic', 9.99, 25, 30], ['Standard', 24.99, 100, 90], ['Premium', 59.99, 500, 365]] as $i => [$n, $amt, $limit, $days]) {
            $id = DB::table('seller_packages')->insertGetId([
                'name' => $n, 'amount' => $amt, 'product_upload_limit' => $limit,
                'duration' => $days, 'logo' => null,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            DB::table('seller_package_translations')->insert([
                'seller_package_id' => $id, 'name' => $n, 'lang' => 'en',
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }

        DB::table('manual_payment_methods')->insert([
            [
                'type' => 'bank_payment', 'heading' => 'Bank Transfer',
                'description' => 'Transfer the order total to the account below and upload your receipt.',
                'bank_info' => json_encode([[
                    'bank_name' => 'First National Bank', 'account_name' => 'Active eCommerce Ltd',
                    'account_number' => '0123456789', 'routing_number' => '110000000',
                ]]),
                'photo' => null, 'created_at' => $this->now, 'updated_at' => $this->now,
            ],
            [
                'type' => 'manual_payment', 'heading' => 'Mobile Money',
                'description' => 'Send payment to +1 555 0100 and upload the confirmation screenshot.',
                'bank_info' => null, 'photo' => null,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ],
        ]);
    }
}
