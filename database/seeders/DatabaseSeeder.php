<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with complete dummy data.
     */
    public function run(): void
    {
        // -------------------------------------------------------------
        // 1. Akun Pengguna / Staf (Admin, Kasir, Barista)
        // -------------------------------------------------------------
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator KopiKita',
                'email' => 'admin@kopikita.id',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $cashier = User::updateOrCreate(
            ['username' => 'kasir'],
            [
                'name' => 'Siti Kasir',
                'email' => 'kasir@kopikita.id',
                'password' => Hash::make('password'),
                'role' => 'cashier',
                'is_active' => true,
            ]
        );

        $cashier2 = User::updateOrCreate(
            ['username' => 'kasir2'],
            [
                'name' => 'Bagus Kasir (Shift 2)',
                'email' => 'kasir2@kopikita.id',
                'password' => Hash::make('password'),
                'role' => 'cashier',
                'is_active' => true,
            ]
        );

        $barista = User::updateOrCreate(
            ['username' => 'barista'],
            [
                'name' => 'Randi Barista',
                'email' => 'barista@kopikita.id',
                'password' => Hash::make('password'),
                'role' => 'barista',
                'is_active' => true,
            ]
        );

        $barista2 = User::updateOrCreate(
            ['username' => 'barista2'],
            [
                'name' => 'Fajar Barista (Shift 2)',
                'email' => 'barista2@kopikita.id',
                'password' => Hash::make('password'),
                'role' => 'barista',
                'is_active' => true,
            ]
        );

        // -------------------------------------------------------------
        // 2. Meja Kafe (Cafe Tables & QR Code Tokens)
        // -------------------------------------------------------------
        $tables = [];
        $tableConfigs = [
            ['num' => '01', 'label' => 'Meja 01 (Indoor Depan)'],
            ['num' => '02', 'label' => 'Meja 02 (Indoor Tengah)'],
            ['num' => '03', 'label' => 'Meja 03 (Indoor Sofa)'],
            ['num' => '04', 'label' => 'Meja 04 (Indoor Bar View)'],
            ['num' => '05', 'label' => 'Meja 05 (Outdoor Taman)'],
            ['num' => '06', 'label' => 'Meja 06 (Outdoor Kanopi)'],
            ['num' => '07', 'label' => 'Meja 07 (Outdoor Meja Bundar)'],
            ['num' => '08', 'label' => 'Meja 08 (Outdoor Santai)'],
            ['num' => '09', 'label' => 'Meja 09 (Lantai 2 Balkon)'],
            ['num' => '10', 'label' => 'Meja 10 (Lantai 2 VIP)'],
        ];

        foreach ($tableConfigs as $idx => $cfg) {
            $tableId = $idx + 1;
            $tables[$tableId] = CafeTable::updateOrCreate(
                ['table_number' => $cfg['num']],
                [
                    'label' => $cfg['label'],
                    'qr_code_token' => 'tbl-kopikita-' . strtolower($cfg['num']) . '-' . Str::random(8),
                    'status' => 'active',
                ]
            );
        }

        // -------------------------------------------------------------
        // 3. Kategori Menu
        // -------------------------------------------------------------
        $catSignature = Category::updateOrCreate(
            ['slug' => 'signature-coffee'],
            ['name' => 'Signature Coffee', 'description' => 'Racikan kopi andalan KopiKita dengan cita rasa khas Nusantara', 'display_order' => 1, 'is_active' => true]
        );

        $catEspresso = Category::updateOrCreate(
            ['slug' => 'espresso-based'],
            ['name' => 'Espresso Based', 'description' => 'Kopi klasik berbasis double shot espresso pilihan', 'display_order' => 2, 'is_active' => true]
        );

        $catNonCoffee = Category::updateOrCreate(
            ['slug' => 'non-coffee'],
            ['name' => 'Non-Coffee', 'description' => 'Minuman segar, manis, dan creamy tanpa kandungan kafein kopi', 'display_order' => 3, 'is_active' => true]
        );

        $catTea = Category::updateOrCreate(
            ['slug' => 'tea-refreshers'],
            ['name' => 'Tea & Refreshers', 'description' => 'Seduhan teh artisan dan mocktail buah yang menyegarkan dahaga', 'display_order' => 4, 'is_active' => true]
        );

        $catSnacks = Category::updateOrCreate(
            ['slug' => 'snacks-pastry'],
            ['name' => 'Snacks & Pastry', 'description' => 'Kue kering, pastry renyah, dan camilan gurih pendamping ngopi', 'display_order' => 5, 'is_active' => true]
        );

        // Standar Opsi Minuman
        $drinkTemps = [
            'Dingin (Ice)',
            'Panas (Hot)',
        ];

        $drinkSugars = [
            'Normal Sugar (100%)',
            'Less Sugar (50%)',
            'No Sugar (0%)',
        ];

        // -------------------------------------------------------------
        // 4. Produk, Varian (Ukuran), & Opsi Tambahan
        // -------------------------------------------------------------

        // 4.1 Signature: Kopi Susu Aren
        $p1 = Product::updateOrCreate(
            ['slug' => 'kopi-susu-aren'],
            [
                'category_id' => $catSignature->id,
                'name' => 'Kopi Susu Aren',
                'description' => 'Espresso segar dipadu susu murni dan sirup gula aren asli khas Nusantara yang gurih legit.',
                'base_price' => 18000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        $p1VarReg = ProductVariant::updateOrCreate(['product_id' => $p1->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        $p1VarLrg = ProductVariant::updateOrCreate(['product_id' => $p1->id, 'name' => 'Large (Up-size)'], ['additional_price' => 4000, 'is_available' => true]);
        $p1OptShot = ProductOption::updateOrCreate(['product_id' => $p1->id, 'name' => 'Extra Shot Espresso'], ['price' => 4000, 'is_available' => true]);
        $p1OptOat  = ProductOption::updateOrCreate(['product_id' => $p1->id, 'name' => 'Ganti Oat Milk'], ['price' => 6000, 'is_available' => true]);
        $p1OptJelly = ProductOption::updateOrCreate(['product_id' => $p1->id, 'name' => 'Coffee Jelly Topping'], ['price' => 3000, 'is_available' => true]);

        // 4.2 Signature: Pandan Latte
        $p2 = Product::updateOrCreate(
            ['slug' => 'pandan-latte'],
            [
                'category_id' => $catSignature->id,
                'name' => 'Pandan Latte',
                'description' => 'Espresso aromatik berpadu susu segar dan sari daun pandan wangi alami.',
                'base_price' => 22000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        ProductVariant::updateOrCreate(['product_id' => $p2->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        ProductVariant::updateOrCreate(['product_id' => $p2->id, 'name' => 'Large'], ['additional_price' => 4000, 'is_available' => true]);
        ProductOption::updateOrCreate(['product_id' => $p2->id, 'name' => 'Extra Shot Espresso'], ['price' => 4000, 'is_available' => true]);

        // 4.3 Signature: Caramel Macchiato
        $p3 = Product::updateOrCreate(
            ['slug' => 'caramel-macchiato'],
            [
                'category_id' => $catSignature->id,
                'name' => 'Caramel Macchiato',
                'description' => 'Espresso berlayer dengan susu vanila manis dan saus karamel leleh di atasnya.',
                'base_price' => 24000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        ProductVariant::updateOrCreate(['product_id' => $p3->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        ProductVariant::updateOrCreate(['product_id' => $p3->id, 'name' => 'Large'], ['additional_price' => 4000, 'is_available' => true]);
        ProductOption::updateOrCreate(['product_id' => $p3->id, 'name' => 'Extra Shot Espresso'], ['price' => 4000, 'is_available' => true]);

        // 4.4 Espresso Based: Americano
        $p4 = Product::updateOrCreate(
            ['slug' => 'americano'],
            [
                'category_id' => $catEspresso->id,
                'name' => 'Americano',
                'description' => 'Double shot espresso murni dengan air mineral hangat atau es dingin segar.',
                'base_price' => 15000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        ProductVariant::updateOrCreate(['product_id' => $p4->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        ProductVariant::updateOrCreate(['product_id' => $p4->id, 'name' => 'Large'], ['additional_price' => 3000, 'is_available' => true]);
        ProductOption::updateOrCreate(['product_id' => $p4->id, 'name' => 'Extra Shot Espresso'], ['price' => 4000, 'is_available' => true]);

        // 4.5 Espresso Based: Caffe Latte
        $p5 = Product::updateOrCreate(
            ['slug' => 'caffe-latte'],
            [
                'category_id' => $catEspresso->id,
                'name' => 'Caffe Latte',
                'description' => 'Paduan seimbang espresso halus dan steamed milk berbusa lembut.',
                'base_price' => 20000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        ProductVariant::updateOrCreate(['product_id' => $p5->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        ProductVariant::updateOrCreate(['product_id' => $p5->id, 'name' => 'Large'], ['additional_price' => 4000, 'is_available' => true]);
        ProductOption::updateOrCreate(['product_id' => $p5->id, 'name' => 'Extra Shot Espresso'], ['price' => 4000, 'is_available' => true]);
        ProductOption::updateOrCreate(['product_id' => $p5->id, 'name' => 'Caramel Syrup'], ['price' => 3000, 'is_available' => true]);
        ProductOption::updateOrCreate(['product_id' => $p5->id, 'name' => 'Vanilla Syrup'], ['price' => 3000, 'is_available' => true]);

        // 4.6 Espresso Based: Cappuccino
        $p6 = Product::updateOrCreate(
            ['slug' => 'cappuccino'],
            [
                'category_id' => $catEspresso->id,
                'name' => 'Cappuccino',
                'description' => 'Espresso dengan foam susu tebal dan taburan bubuk cokelat di atasnya.',
                'base_price' => 20000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        ProductVariant::updateOrCreate(['product_id' => $p6->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        ProductVariant::updateOrCreate(['product_id' => $p6->id, 'name' => 'Large'], ['additional_price' => 4000, 'is_available' => true]);

        // 4.7 Non-Coffee: Matcha Latte
        $p7 = Product::updateOrCreate(
            ['slug' => 'matcha-latte'],
            [
                'category_id' => $catNonCoffee->id,
                'name' => 'Matcha Latte',
                'description' => 'Bubuk matcha impor dari Uji Jepang dipadu susu segar yang lembut dan creamy.',
                'base_price' => 22000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        ProductVariant::updateOrCreate(['product_id' => $p7->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        ProductVariant::updateOrCreate(['product_id' => $p7->id, 'name' => 'Large'], ['additional_price' => 4000, 'is_available' => true]);
        ProductOption::updateOrCreate(['product_id' => $p7->id, 'name' => 'Ganti Oat Milk'], ['price' => 6000, 'is_available' => true]);

        // 4.8 Non-Coffee: Chocolate Signature
        $p8 = Product::updateOrCreate(
            ['slug' => 'chocolate-signature'],
            [
                'category_id' => $catNonCoffee->id,
                'name' => 'Chocolate Signature',
                'description' => 'Cokelat Belgia pekat dengan racikan susu murni manis legit.',
                'base_price' => 20000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        ProductVariant::updateOrCreate(['product_id' => $p8->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        ProductVariant::updateOrCreate(['product_id' => $p8->id, 'name' => 'Large'], ['additional_price' => 4000, 'is_available' => true]);

        // 4.9 Tea: Earl Grey Milk Tea
        $p9 = Product::updateOrCreate(
            ['slug' => 'earl-grey-milk-tea'],
            [
                'category_id' => $catTea->id,
                'name' => 'Earl Grey Milk Tea',
                'description' => 'Teh hitam bergamot wangi dipadu susu murni gurih lembut.',
                'base_price' => 18000,
                'availability' => 'available',
                'has_size' => true,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => true,
                'temperatures' => $drinkTemps,
                'sugar_levels' => $drinkSugars,
            ]
        );
        ProductVariant::updateOrCreate(['product_id' => $p9->id, 'name' => 'Regular'], ['additional_price' => 0, 'is_available' => true]);
        ProductVariant::updateOrCreate(['product_id' => $p9->id, 'name' => 'Large'], ['additional_price' => 3000, 'is_available' => true]);
        ProductOption::updateOrCreate(['product_id' => $p9->id, 'name' => 'Grass Jelly'], ['price' => 3000, 'is_available' => true]);

        // 4.10 Tea: Lemon Tea Peach
        $p10 = Product::updateOrCreate(
            ['slug' => 'lemon-tea-peach'],
            [
                'category_id' => $catTea->id,
                'name' => 'Peach Lemonade Tea',
                'description' => 'Teh melati dingin dengan perasan lemon segar dan potongan buah persik manis.',
                'base_price' => 16000,
                'availability' => 'available',
                'has_size' => false,
                'has_temperature' => true,
                'has_sugar' => true,
                'has_options' => false,
                'temperatures' => ['Dingin (Ice)'],
                'sugar_levels' => $drinkSugars,
            ]
        );

        // 4.11 Pastry: Butter Croissant (Food: NO temp, NO sugar, NO size)
        $p11 = Product::updateOrCreate(
            ['slug' => 'butter-croissant'],
            [
                'category_id' => $catSnacks->id,
                'name' => 'Butter Croissant',
                'description' => 'Pastry renyah berlapis dengan aroma butter Prancis yang harum dan lembut.',
                'base_price' => 18000,
                'availability' => 'available',
                'has_size' => false,
                'has_temperature' => false,
                'has_sugar' => false,
                'has_options' => false,
            ]
        );

        // 4.12 Pastry: Pain Au Chocolat (Food: NO temp, NO sugar, NO size)
        $p12 = Product::updateOrCreate(
            ['slug' => 'pain-au-chocolat'],
            [
                'category_id' => $catSnacks->id,
                'name' => 'Pain Au Chocolat',
                'description' => 'Croissant gulung renyah dengan isian dua batang cokelat dark meleleh.',
                'base_price' => 22000,
                'availability' => 'available',
                'has_size' => false,
                'has_temperature' => false,
                'has_sugar' => false,
                'has_options' => false,
            ]
        );

        // 4.13 Snack: Kentang Goreng Truffle (Food: NO temp, NO sugar, NO size)
        $p13 = Product::updateOrCreate(
            ['slug' => 'french-fries-truffle'],
            [
                'category_id' => $catSnacks->id,
                'name' => 'Kentang Goreng Truffle',
                'description' => 'Kentang goreng gurih renyah disajikan dengan minyak truffle aromatik dan saus cocolan.',
                'base_price' => 17000,
                'availability' => 'available',
                'has_size' => false,
                'has_temperature' => false,
                'has_sugar' => false,
                'has_options' => false,
            ]
        );

        // 4.14 Snack: Roti Bakar Cokelat Keju (Food: NO temp, NO sugar, NO size)
        $p14 = Product::updateOrCreate(
            ['slug' => 'roti-bakar-cokelat-keju'],
            [
                'category_id' => $catSnacks->id,
                'name' => 'Roti Bakar Cokelat Keju',
                'description' => 'Roti gandum bakar empuk dengan taburan meses cokelat melimpah dan parutan keju cheddar.',
                'base_price' => 15000,
                'availability' => 'available',
                'has_size' => false,
                'has_temperature' => false,
                'has_sugar' => false,
                'has_options' => false,
            ]
        );

        // -------------------------------------------------------------
        // 5. Pesanan Dummy dalam Berbagai Status Operasional
        // -------------------------------------------------------------
        $datePrefix = date('Ymd');

        // Pesanan 1: Selesai & Lunas Cash (Completed)
        $order1 = Order::updateOrCreate(
            ['order_number' => "KP-{$datePrefix}-0001"],
            [
                'source' => 'qr_meja',
                'table_id' => $tables[1]->id,
                'table_number_snapshot' => '01',
                'customer_name' => 'Budi Santoso',
                'total_amount' => 40000,
                'status' => 'completed',
                'payment_status' => 'paid',
                'tracking_token' => 'trc-demo-budi-0001-' . Str::random(12),
                'notes' => 'Minta tisu lebih',
            ]
        );
        if (!$order1->items()->exists()) {
            OrderItem::create([
                'order_id' => $order1->id,
                'product_id' => $p1->id,
                'product_variant_id' => $p1VarReg->id,
                'product_name_snapshot' => 'Kopi Susu Aren',
                'variant_name_snapshot' => 'Regular',
                'temperature_snapshot' => 'Dingin (Ice)',
                'sugar_snapshot' => 'Less Sugar (50%)',
                'unit_price_snapshot' => 18000,
                'quantity' => 1,
                'subtotal' => 18000,
                'customer_notes' => 'Less ice',
                'item_status' => 'completed',
            ]);
            OrderItem::create([
                'order_id' => $order1->id,
                'product_id' => $p12->id,
                'product_name_snapshot' => 'Pain Au Chocolat',
                'unit_price_snapshot' => 22000,
                'quantity' => 1,
                'subtotal' => 22000,
                'customer_notes' => null,
                'item_status' => 'completed',
            ]);
            Payment::create([
                'order_id' => $order1->id,
                'amount' => 40000,
                'payment_method' => 'cash',
                'status' => 'paid',
                'cash_tendered' => 50000,
                'cash_change' => 10000,
                'verified_by_user_id' => $cashier->id,
                'verified_at' => now()->subMinutes(50),
                'notes' => 'Lunas tunai di kasir',
            ]);
            Receipt::create([
                'order_id' => $order1->id,
                'receipt_number' => "REC-{$datePrefix}-0001",
                'revision_number' => 1,
                'issued_at' => now()->subMinutes(50),
            ]);
        }

        // Pesanan 2: Antrean Barista (Queued) - Lunas QRIS
        $order2 = Order::updateOrCreate(
            ['order_number' => "KP-{$datePrefix}-0002"],
            [
                'source' => 'qr_meja',
                'table_id' => $tables[2]->id,
                'table_number_snapshot' => '02',
                'customer_name' => 'Rian Kurniawan',
                'total_amount' => 40000,
                'status' => 'queued',
                'payment_status' => 'paid',
                'tracking_token' => 'trc-demo-rian-0002-' . Str::random(12),
                'notes' => 'Jangan pakai sedotan plastik',
            ]
        );
        if (!$order2->items()->exists()) {
            $itemO2 = OrderItem::create([
                'order_id' => $order2->id,
                'product_id' => $p1->id,
                'product_variant_id' => $p1VarLrg->id,
                'product_name_snapshot' => 'Kopi Susu Aren',
                'variant_name_snapshot' => 'Large (Up-size)',
                'temperature_snapshot' => 'Dingin (Ice)',
                'sugar_snapshot' => 'Normal Sugar (100%)',
                'unit_price_snapshot' => 22000,
                'quantity' => 1,
                'subtotal' => 22000,
                'customer_notes' => 'Es batu normal',
                'item_status' => 'queued',
            ]);
            OrderItem::create([
                'order_id' => $order2->id,
                'product_id' => $p11->id,
                'product_name_snapshot' => 'Butter Croissant',
                'unit_price_snapshot' => 18000,
                'quantity' => 1,
                'subtotal' => 18000,
                'customer_notes' => 'Dipanaskan sebentar',
                'item_status' => 'queued',
            ]);
            Payment::create([
                'order_id' => $order2->id,
                'amount' => 40000,
                'payment_method' => 'qris',
                'status' => 'paid',
                'reference_number' => 'QRIS-GOPAY-88219',
                'verified_by_user_id' => $cashier->id,
                'verified_at' => now()->subMinutes(15),
                'notes' => 'Verifikasi QRIS berhasil',
            ]);
            Receipt::create([
                'order_id' => $order2->id,
                'receipt_number' => "REC-{$datePrefix}-0002",
                'revision_number' => 1,
                'issued_at' => now()->subMinutes(15),
            ]);
        }

        // Pesanan 3: Sedang Diracik Barista (Preparing) - Lunas Transfer Bank
        $order3 = Order::updateOrCreate(
            ['order_number' => "KP-{$datePrefix}-0003"],
            [
                'source' => 'qr_meja',
                'table_id' => $tables[4]->id,
                'table_number_snapshot' => '04',
                'customer_name' => 'Dinda Puspita',
                'total_amount' => 42000,
                'status' => 'preparing',
                'payment_status' => 'paid',
                'tracking_token' => 'trc-demo-dinda-0003-' . Str::random(12),
                'notes' => 'Pesanan diantar ke meja 04',
            ]
        );
        if (!$order3->items()->exists()) {
            OrderItem::create([
                'order_id' => $order3->id,
                'product_id' => $p7->id,
                'product_name_snapshot' => 'Matcha Latte',
                'variant_name_snapshot' => 'Regular',
                'temperature_snapshot' => 'Dingin (Ice)',
                'sugar_snapshot' => 'Normal Sugar (100%)',
                'unit_price_snapshot' => 22000,
                'quantity' => 1,
                'subtotal' => 22000,
                'customer_notes' => null,
                'item_status' => 'preparing',
            ]);
            OrderItem::create([
                'order_id' => $order3->id,
                'product_id' => $p8->id,
                'product_name_snapshot' => 'Chocolate Signature',
                'variant_name_snapshot' => 'Regular',
                'temperature_snapshot' => 'Panas (Hot)',
                'sugar_snapshot' => 'Less Sugar (50%)',
                'unit_price_snapshot' => 20000,
                'quantity' => 1,
                'subtotal' => 20000,
                'customer_notes' => 'Cangkir keramik',
                'item_status' => 'preparing',
            ]);
            Payment::create([
                'order_id' => $order3->id,
                'amount' => 42000,
                'payment_method' => 'bank_transfer',
                'status' => 'paid',
                'reference_number' => 'BCA-MBANK-77123',
                'verified_by_user_id' => $cashier->id,
                'verified_at' => now()->subMinutes(10),
                'notes' => 'Transfer BCA diverifikasi',
            ]);
            Receipt::create([
                'order_id' => $order3->id,
                'receipt_number' => "REC-{$datePrefix}-0003",
                'revision_number' => 1,
                'issued_at' => now()->subMinutes(10),
            ]);
        }

        // Pesanan 4: Siap Diambil di Bar (Ready) - Pesanan Langsung Kasir (Take-Away)
        $order4 = Order::updateOrCreate(
            ['order_number' => "KP-{$datePrefix}-0004"],
            [
                'source' => 'kasir',
                'table_id' => null,
                'table_number_snapshot' => 'Take-Away',
                'customer_name' => 'Hendra Pratama',
                'total_amount' => 19000,
                'status' => 'ready',
                'payment_status' => 'paid',
                'tracking_token' => 'trc-demo-hendra-0004-' . Str::random(12),
                'notes' => 'Take-away untuk di jalan',
            ]
        );
        if (!$order4->items()->exists()) {
            $itemO4 = OrderItem::create([
                'order_id' => $order4->id,
                'product_id' => $p4->id,
                'product_name_snapshot' => 'Americano',
                'variant_name_snapshot' => 'Regular',
                'temperature_snapshot' => 'Panas (Hot)',
                'sugar_snapshot' => 'No Sugar (0%)',
                'unit_price_snapshot' => 19000,
                'quantity' => 1,
                'subtotal' => 19000,
                'customer_notes' => 'Extra panas',
                'item_status' => 'ready',
            ]);
            OrderItemOption::create([
                'order_item_id' => $itemO4->id,
                'product_option_id' => $p1OptShot->id,
                'option_name_snapshot' => 'Extra Shot Espresso',
                'option_price_snapshot' => 4000,
            ]);
            Payment::create([
                'order_id' => $order4->id,
                'amount' => 19000,
                'payment_method' => 'qris',
                'status' => 'paid',
                'reference_number' => 'QRIS-OVO-3310',
                'verified_by_user_id' => $cashier->id,
                'verified_at' => now()->subMinutes(8),
                'notes' => 'Dibayar langsung di kasir',
            ]);
            Receipt::create([
                'order_id' => $order4->id,
                'receipt_number' => "REC-{$datePrefix}-0004",
                'revision_number' => 1,
                'issued_at' => now()->subMinutes(8),
            ]);
        }

        // Pesanan 5: Menunggu Pembayaran Kasir (Pending Payment)
        $order5 = Order::updateOrCreate(
            ['order_number' => "KP-{$datePrefix}-0005"],
            [
                'source' => 'qr_meja',
                'table_id' => $tables[3]->id,
                'table_number_snapshot' => '03',
                'customer_name' => 'Siti Nurhaliza',
                'total_amount' => 37000,
                'status' => 'pending_payment',
                'payment_status' => 'pending',
                'tracking_token' => 'trc-demo-siti-0005-' . Str::random(12),
                'notes' => 'Nanti bayar tunai di meja kasir',
            ]
        );
        if (!$order5->items()->exists()) {
            OrderItem::create([
                'order_id' => $order5->id,
                'product_id' => $p5->id,
                'product_name_snapshot' => 'Caffe Latte',
                'variant_name_snapshot' => 'Regular',
                'temperature_snapshot' => 'Panas (Hot)',
                'sugar_snapshot' => 'Normal Sugar (100%)',
                'unit_price_snapshot' => 20000,
                'quantity' => 1,
                'subtotal' => 20000,
                'customer_notes' => null,
                'item_status' => 'queued',
            ]);
            OrderItem::create([
                'order_id' => $order5->id,
                'product_id' => $p13->id,
                'product_name_snapshot' => 'Kentang Goreng Truffle',
                'unit_price_snapshot' => 17000,
                'quantity' => 1,
                'subtotal' => 17000,
                'customer_notes' => 'Saus tomat dipisah',
                'item_status' => 'queued',
            ]);
            Payment::create([
                'order_id' => $order5->id,
                'amount' => 37000,
                'payment_method' => 'cash',
                'status' => 'pending',
                'notes' => 'Menunggu verifikasi uang tunai kasir',
            ]);
        }

        // Pesanan 6: Ada Kendala Menu (Problematic - Needs Replacement)
        $order6 = Order::updateOrCreate(
            ['order_number' => "KP-{$datePrefix}-0006"],
            [
                'source' => 'qr_meja',
                'table_id' => $tables[5]->id,
                'table_number_snapshot' => '05',
                'customer_name' => 'Ahmad Fauzi',
                'total_amount' => 22000,
                'status' => 'queued',
                'payment_status' => 'paid',
                'tracking_token' => 'trc-demo-ahmad-0006-' . Str::random(12),
                'notes' => 'Pelanggan di area taman',
            ]
        );
        if (!$order6->items()->exists()) {
            OrderItem::create([
                'order_id' => $order6->id,
                'product_id' => $p2->id,
                'product_name_snapshot' => 'Pandan Latte',
                'variant_name_snapshot' => 'Regular',
                'temperature_snapshot' => 'Dingin (Ice)',
                'sugar_snapshot' => 'Less Sugar (50%)',
                'unit_price_snapshot' => 22000,
                'quantity' => 1,
                'subtotal' => 22000,
                'customer_notes' => 'Less sugar ya',
                'item_status' => 'needs_customer_confirmation',
                'problem_reason' => 'Bahan sirup pandan segar habis sementara',
            ]);
            Payment::create([
                'order_id' => $order6->id,
                'amount' => 22000,
                'payment_method' => 'qris',
                'status' => 'paid',
                'reference_number' => 'QRIS-DANA-1192',
                'verified_by_user_id' => $cashier->id,
                'verified_at' => now()->subMinutes(5),
                'notes' => 'Lunas via QRIS',
            ]);
            Receipt::create([
                'order_id' => $order6->id,
                'receipt_number' => "REC-{$datePrefix}-0006",
                'revision_number' => 1,
                'issued_at' => now()->subMinutes(5),
            ]);
        }

        // -------------------------------------------------------------
        // 6. Audit Logs Riwayat Aksi
        // -------------------------------------------------------------
        AuditLog::record(
            actionType: 'system_initialized',
            summary: 'Sistem KopiKita berhasil diinisialisasi dengan data toko, meja, dan katalog menu.',
            userId: $admin->id
        );

        AuditLog::record(
            actionType: 'user_created',
            summary: "Akun kasir '{$cashier->name}' dan barista '{$barista->name}' aktif di sistem.",
            userId: $admin->id
        );

        AuditLog::record(
            actionType: 'order_created',
            summary: "Pesanan #{$order2->order_number} dibuat pelanggan via QR Meja 02 senilai Rp" . number_format($order2->total_amount, 0, ',', '.'),
            orderNumber: $order2->order_number,
            referenceType: 'Order',
            referenceId: $order2->id
        );

        AuditLog::record(
            actionType: 'payment_verified',
            summary: "Kasir {$cashier->name} memverifikasi pembayaran QRIS pesanan #{$order2->order_number}",
            orderNumber: $order2->order_number,
            referenceType: 'Order',
            referenceId: $order2->id,
            userId: $cashier->id
        );

        AuditLog::record(
            actionType: 'item_problem_reported',
            summary: "Barista {$barista->name} melaporkan kendala pada pesanan #{$order6->order_number}: Bahan sirup pandan segar habis",
            orderNumber: $order6->order_number,
            referenceType: 'Order',
            referenceId: $order6->id,
            userId: $barista->id
        );
    }
}
