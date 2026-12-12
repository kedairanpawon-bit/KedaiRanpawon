<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    /**
     * Display menu for customer. Can accept table token in query or route.
     */
    public function menu(Request $request, ?string $tableToken = null): View
    {
        $token = $tableToken ?? $request->query('meja') ?? $request->query('table') ?? session('customer_table_token');

        $currentTable = null;
        if ($token) {
            $currentTable = CafeTable::where('qr_code_token', $token)
                ->where('status', 'active')
                ->first();

            if ($currentTable) {
                session(['customer_table_token' => $currentTable->qr_code_token]);
            }
        }

        $categories = Category::where('is_active', true)
            ->with(['products' => function ($query) {
                $query->whereIn('availability', ['available', 'sold_out'])
                    ->with(['variants', 'options']);
            }])
            ->orderBy('display_order')
            ->get();

        $activeTables = CafeTable::where('status', 'active')->orderBy('table_number')->get();

        return view('customer.menu', compact('categories', 'currentTable', 'activeTables'));
    }

    /**
     * Get product detail with variants and options via JSON
     */
    public function productDetail(int $id): JsonResponse
    {
        $product = Product::with(['variants', 'options'])->findOrFail($id);

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'base_price' => (float)$product->base_price,
            'availability' => $product->availability,
            'image_url' => $product->image ? asset('storage/' . $product->image) : null,
            'has_size' => (bool)$product->has_size,
            'has_temperature' => (bool)$product->has_temperature,
            'has_sugar' => (bool)$product->has_sugar,
            'has_options' => (bool)$product->has_options,
            'temperatures' => $product->temperatures_list,
            'sugar_levels' => $product->sugar_levels_list,
            'variants' => $product->variants->map(fn($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'additional_price' => (float)$v->additional_price,
                'is_available' => (bool)$v->is_available,
            ]),
            'options' => $product->options->map(fn($o) => [
                'id' => $o->id,
                'name' => $o->name,
                'price' => (float)$o->price,
                'is_available' => (bool)$o->is_available,
            ]),
        ]);
    }

    /**
     * Checkout from customer cart.
     * Enforces STRICT server-side price calculation and availability checks.
     */
    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_token' => ['nullable', 'string'],
            'customer_name' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'in:cash,bank_transfer,qris'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.temperature' => ['nullable', 'string', 'max:50'],
            'items.*.sugar_level' => ['nullable', 'string', 'max:50'],
            'items.*.option_ids' => ['nullable', 'array'],
            'items.*.option_ids.*' => ['integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $table = null;
        if (!empty($validated['table_token'])) {
            $table = CafeTable::where('qr_code_token', $validated['table_token'])
                ->where('status', 'active')
                ->first();

            if (!$table) {
                return response()->json([
                    'success' => false,
                    'message' => 'Meja yang dipilih tidak valid atau sedang dinonaktifkan.',
                ], 422);
            }
        }

        try {
            $order = DB::transaction(function () use ($validated, $table) {
                // 1. Calculate and validate items strictly on server
                $grandTotal = 0;
                $processedItems = [];

                foreach ($validated['items'] as $itemInput) {
                    $product = Product::lockForUpdate()->find($itemInput['product_id']);

                    if (!$product || $product->availability !== 'available') {
                        $productName = $product ? $product->name : 'Item';
                        throw new \Exception("Maaf, produk \"{$productName}\" sedang habis atau tidak tersedia.");
                    }

                    $unitPrice = (float)$product->base_price;
                    $variant = null;
                    if (!empty($itemInput['variant_id'])) {
                        $variant = ProductVariant::where('product_id', $product->id)
                            ->where('id', $itemInput['variant_id'])
                            ->where('is_available', true)
                            ->first();

                        if (!$variant) {
                            throw new \Exception("Varian untuk produk \"{$product->name}\" tidak valid atau tidak tersedia.");
                        }
                        $unitPrice += (float)$variant->additional_price;
                    }

                    $selectedOptions = [];
                    if (!empty($itemInput['option_ids'])) {
                        $options = ProductOption::where('product_id', $product->id)
                            ->whereIn('id', $itemInput['option_ids'])
                            ->where('is_available', true)
                            ->get();

                        foreach ($options as $opt) {
                            $unitPrice += (float)$opt->price;
                            $selectedOptions[] = [
                                'id' => $opt->id,
                                'name' => $opt->name,
                                'price' => (float)$opt->price,
                            ];
                        }
                    }

                    $qty = (int)$itemInput['quantity'];
                    $subtotal = $unitPrice * $qty;
                    $grandTotal += $subtotal;

                    $processedItems[] = [
                        'product' => $product,
                        'variant' => $variant,
                        'temperature' => !empty($itemInput['temperature']) ? $itemInput['temperature'] : null,
                        'sugar_level' => !empty($itemInput['sugar_level']) ? $itemInput['sugar_level'] : null,
                        'options' => $selectedOptions,
                        'unit_price' => $unitPrice,
                        'quantity' => $qty,
                        'subtotal' => $subtotal,
                        'notes' => $itemInput['notes'] ?? null,
                    ];
                }

                // 2. Generate unique order number: KP-YYYYMMDD-XXXX
                $datePrefix = date('Ymd');
                $dailyCount = Order::whereDate('created_at', today())->lockForUpdate()->count() + 1;
                $orderNumber = sprintf('KP-%s-%04d', $datePrefix, $dailyCount);

                // Ensure uniqueness
                while (Order::where('order_number', $orderNumber)->exists()) {
                    $dailyCount++;
                    $orderNumber = sprintf('KP-%s-%04d', $datePrefix, $dailyCount);
                }

                $trackingToken = Str::random(40);

                // 3. Create Order
                $order = Order::create([
                    'order_number' => $orderNumber,
                    'source' => $table ? 'qr_meja' : 'kasir',
                    'table_id' => $table?->id,
                    'table_number_snapshot' => $table?->table_number,
                    'customer_name' => $validated['customer_name'],
                    'total_amount' => $grandTotal,
                    'status' => 'pending_payment',
                    'payment_status' => 'pending',
                    'tracking_token' => $trackingToken,
                    'notes' => $validated['notes'] ?? null,
                ]);

                // 4. Create OrderItems & Options
                foreach ($processedItems as $itemData) {
                    $orderItem = OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $itemData['product']->id,
                        'product_variant_id' => $itemData['variant']?->id,
                        'product_name_snapshot' => $itemData['product']->name,
                        'variant_name_snapshot' => $itemData['variant']?->name,
                        'temperature_snapshot' => $itemData['temperature'],
                        'sugar_snapshot' => $itemData['sugar_level'],
                        'unit_price_snapshot' => $itemData['unit_price'],
                        'quantity' => $itemData['quantity'],
                        'subtotal' => $itemData['subtotal'],
                        'customer_notes' => $itemData['notes'],
                        'item_status' => 'queued',
                    ]);

                    foreach ($itemData['options'] as $optData) {
                        OrderItemOption::create([
                            'order_item_id' => $orderItem->id,
                            'product_option_id' => $optData['id'],
                            'option_name_snapshot' => $optData['name'],
                            'option_price_snapshot' => $optData['price'],
                        ]);
                    }
                }

                // 5. Create Payment record (pending verification)
                Payment::create([
                    'order_id' => $order->id,
                    'amount' => $grandTotal,
                    'payment_method' => $validated['payment_method'],
                    'status' => 'pending',
                    'notes' => 'Menunggu verifikasi pembayaran oleh kasir',
                ]);

                // 6. Audit Log
                AuditLog::record(
                    actionType: 'order_created',
                    summary: "Pesanan #{$order->order_number} dibuat oleh {$order->customer_name} via " .
                        ($table ? "QR Meja {$table->table_number}" : 'Pemesanan Mandiri') .
                        " senilai Rp" . number_format($grandTotal, 0, ',', '.'),
                    orderNumber: $order->order_number,
                    referenceType: 'Order',
                    referenceId: $order->id
                );

                return $order;
            });

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat!',
                'order_number' => $order->order_number,
                'tracking_token' => $order->tracking_token,
                'redirect_url' => route('customer.tracking', ['token' => $order->tracking_token]),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
