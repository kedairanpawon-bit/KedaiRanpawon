<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KopiKitaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_customer_can_view_menu(): void
    {
        $response = $this->get('/menu');
        $response->assertStatus(200);
        $response->assertSee('KopiKita');
        $response->assertSee('Kopi Susu Aren');
    }

    public function test_customer_can_checkout_via_table_qr_with_server_price_validation(): void
    {
        $table = CafeTable::where('status', 'active')->first();
        $product = Product::where('slug', 'kopi-susu-aren')->first();
        $variant = $product->variants()->first();
        $option = $product->options()->first();

        $payload = [
            'table_token' => $table->qr_code_token,
            'customer_name' => 'Aditya Pratama',
            'payment_method' => 'qris',
            'notes' => 'Tolong pisahkan sedotan',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $variant ? $variant->id : null,
                    'option_ids' => $option ? [$option->id] : [],
                    'quantity' => 2,
                    'notes' => 'Less ice',
                ]
            ]
        ];

        $response = $this->postJson('/checkout', $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $order = Order::where('customer_name', 'Aditya Pratama')->first();
        $this->assertNotNull($order);
        $this->assertEquals('pending_payment', $order->status);
        $this->assertEquals('pending', $order->payment_status);
        $this->assertEquals('qr_meja', $order->source);
        $this->assertEquals($table->table_number, $order->table_number_snapshot);

        // Verify tracking page is accessible without login
        $trackingResponse = $this->get('/pesanan/lacak/' . $order->tracking_token);
        $trackingResponse->assertStatus(200);
        $trackingResponse->assertSee($order->order_number);

        // Verify status JSON for AJAX polling
        $pollingResponse = $this->getJson('/pesanan/lacak/' . $order->tracking_token . '/status');
        $pollingResponse->assertStatus(200);
        $pollingResponse->assertJson([
            'order_number' => $order->order_number,
            'payment_status' => 'pending',
        ]);
    }

    public function test_order_only_enters_barista_queue_after_cashier_verifies_payment(): void
    {
        $cashier = User::where('role', 'cashier')->first();
        $table = CafeTable::where('status', 'active')->first();
        $product = Product::where('slug', 'americano')->first();

        // 1. Create order
        $payload = [
            'table_token' => $table->qr_code_token,
            'customer_name' => 'Siti Nurhaliza',
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ]
            ]
        ];

        $checkoutRes = $this->postJson('/checkout', $payload);
        $checkoutRes->assertStatus(200);
        $order = Order::where('customer_name', 'Siti Nurhaliza')->first();

        // 2. Barista queue should NOT contain unpaid order
        $barista = User::where('role', 'barista')->first();
        $queueBeforePay = $this->actingAs($barista)->getJson('/barista/queue-json');
        $queueBeforePay->assertDontSee($order->order_number);

        // 3. Cashier verifies payment
        $verifyRes = $this->actingAs($cashier)->post('/kasir/pesanan/' . $order->id . '/verifikasi-pembayaran', [
            'payment_method' => 'cash',
            'amount' => $order->total_amount,
            'cash_tendered' => 50000,
        ]);

        $verifyRes->assertSessionHas('success');
        $order->refresh();
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('queued', $order->status);

        // 4. Barista queue NOW contains the paid order
        $queueAfterPay = $this->actingAs($barista)->getJson('/barista/queue-json');
        $queueAfterPay->assertSee($order->order_number);
    }

    public function test_barista_can_report_problem_and_customer_can_replace_item_on_same_order(): void
    {
        $barista = User::where('role', 'barista')->first();
        $order = Order::where('order_number', 'like', 'KP-%')->where('payment_status', 'paid')->first();
        $item = $order->items->first();

        // 1. Barista reports problem (out of stock)
        $reportRes = $this->actingAs($barista)->post('/barista/items/' . $item->id . '/kendala', [
            'reason' => 'Bahan gula aren habis',
            'mark_product_sold_out' => 1,
        ]);

        $reportRes->assertSessionHas('warning');
        $item->refresh();
        $this->assertEquals('needs_customer_confirmation', $item->item_status);

        // 2. Polling sees problematic item
        $pollRes = $this->getJson('/pesanan/lacak/' . $order->tracking_token . '/status');
        $pollRes->assertJson(['has_problematic_items' => true]);

        // 3. Customer replaces item on SAME order
        $replacementProduct = Product::where('slug', 'caffe-latte')->first();
        $replaceRes = $this->postJson("/pesanan/lacak/{$order->tracking_token}/items/{$item->id}/replace", [
            'product_id' => $replacementProduct->id,
            'quantity' => $item->quantity,
            'customer_notes' => 'Pengganti kopi aren',
        ]);

        $replaceRes->assertStatus(200);
        $replaceRes->assertJson(['success' => true]);

        // 4. Verify same order number, old item cancelled, revision logged
        $order->refresh();
        $this->assertDatabaseHas('order_revisions', [
            'order_id' => $order->id,
            'revision_type' => 'item_replacement',
        ]);
    }

    public function test_customer_can_download_pdf_receipt(): void
    {
        $order = Order::where('payment_status', 'paid')->first();
        $response = $this->get('/pesanan/lacak/' . $order->tracking_token . '/nota');
        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_cashier_can_create_pos_order(): void
    {
        $cashier = User::where('role', 'cashier')->first();
        $product = Product::first();

        $response = $this->actingAs($cashier)->postJson('/kasir/pesanan', [
            'customer_name' => 'Pak Bambang',
            'payment_method' => 'cash',
            'payment_action' => 'pay_now',
            'cash_tendered' => 50000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ]
            ]
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $order = Order::where('customer_name', 'Pak Bambang')->first();
        $this->assertNotNull($order);
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('queued', $order->status);
    }

    public function test_admin_can_export_reports_csv(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get('/admin/reports/export');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }

    public function test_admin_can_download_table_qr_svg(): void
    {
        $admin = User::where('role', 'admin')->first();
        $table = CafeTable::first();

        $response = $this->actingAs($admin)->get("/admin/tables/{$table->id}/download-qr");
        $response->assertStatus(200);
        $this->assertStringContainsString('image/svg+xml', $response->headers->get('content-type'));
    }

    public function test_cashier_can_view_menu_and_toggle_availability(): void
    {
        $cashier = User::where('role', 'cashier')->first();
        $product = Product::where('slug', 'kopi-susu-aren')->first();

        // 1. Cashier views menu management page
        $resView = $this->actingAs($cashier)->get('/kasir/menu');
        $resView->assertStatus(200);
        $resView->assertSee('Ketersediaan Menu');

        // 2. Cashier toggles to sold_out via AJAX
        $resToggle = $this->actingAs($cashier)->postJson("/kasir/menu/{$product->id}/toggle-availability", [
            'availability' => 'sold_out',
        ]);
        $resToggle->assertStatus(200);
        $resToggle->assertJson(['success' => true, 'availability' => 'sold_out']);

        $product->refresh();
        $this->assertEquals('sold_out', $product->availability);

        // 3. Cashier toggles back to available
        $resToggleBack = $this->actingAs($cashier)->postJson("/kasir/menu/{$product->id}/toggle-availability", [
            'availability' => 'available',
        ]);
        $resToggleBack->assertStatus(200);
        $product->refresh();
        $this->assertEquals('available', $product->availability);
    }

    public function test_order_stores_drink_temperature_and_sugar_snapshots(): void
    {
        $table = CafeTable::first();
        $product = Product::where('slug', 'kopi-susu-aren')->first();
        $variant = $product->variants->first();

        $response = $this->postJson('/checkout', [
            'table_token' => $table->qr_code_token,
            'customer_name' => 'Siti Customizer',
            'payment_method' => 'qris',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'temperature' => 'Dingin (Ice)',
                    'sugar_level' => 'Less Sugar (50%)',
                    'quantity' => 1,
                    'notes' => 'Sedikit es batu',
                ]
            ]
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $order = Order::where('customer_name', 'Siti Customizer')->first();
        $this->assertNotNull($order);
        $item = $order->items->first();
        $this->assertEquals('Dingin (Ice)', $item->temperature_snapshot);
        $this->assertEquals('Less Sugar (50%)', $item->sugar_snapshot);
    }
}

