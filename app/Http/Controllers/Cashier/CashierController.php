<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\OrderRevision;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\Receipt;
use App\Models\Refund;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashierController extends Controller
{
    /**
     * Cashier Dashboard
     */
    public function index(Request $request): View
    {
        $statusFilter = $request->query('status');
        $search = $request->query('search');

        $query = Order::with(['table', 'items.options', 'payments', 'latestReceipt'])
            ->latest();

        if ($statusFilter) {
            if ($statusFilter === 'pending_payment') {
                $query->where('payment_status', 'pending');
            } elseif ($statusFilter === 'needs_action') {
                $query->whereHas('items', function ($q) {
                    $q->whereIn('item_status', ['needs_customer_confirmation', 'replacement_pending']);
                });
            } else {
                $query->where('status', $statusFilter);
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('table_number_snapshot', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(15)->withQueryString();

        // Summary counters
        $todayOrdersCount = Order::whereDate('created_at', today())->count();
        $pendingPaymentCount = Order::where('payment_status', 'pending')->count();
        $queuedCount = Order::where('status', 'queued')->where('payment_status', 'paid')->count();
        $problematicOrders = Order::with(['items', 'table'])
            ->whereHas('items', function ($q) {
                $q->whereIn('item_status', ['needs_customer_confirmation', 'replacement_pending']);
            })
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->get();

        return view('cashier.index', compact(
            'orders',
            'todayOrdersCount',
            'pendingPaymentCount',
            'queuedCount',
            'problematicOrders'
        ));
    }

    /**
     * Lightweight cashier orders change check (1ms execution, non-blocking)
     */
    public function ordersHash(): JsonResponse
    {
        $today = today();
        $orderStats = Order::whereDate('created_at', $today)
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as max_order_up')
            ->first();

        $payStats = Payment::whereDate('created_at', $today)
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as max_pay_up')
            ->first();

        $hash = md5(($orderStats->total ?? 0) . '|' . ($orderStats->max_order_up ?? '') . '|' . ($payStats->total ?? 0) . '|' . ($payStats->max_pay_up ?? ''));

        return response()->json(['hash' => $hash]);
    }

    /**
     * Cashier POS page (create direct in-store order)
     */
    public function create(): View
    {
        $categories = Category::where('is_active', true)
            ->with(['products' => function ($q) {
                $q->where('availability', '!=', 'inactive')
                    ->with(['variants', 'options']);
            }])
            ->orderBy('display_order')
            ->get();

        $tables = CafeTable::where('status', 'active')->orderBy('table_number')->get();

        return view('cashier.pos', compact('categories', 'tables'));
    }

    /**
     * Store order created from Cashier POS
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_id' => ['nullable', 'integer', 'exists:tables,id'],
            'customer_name' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', 'in:cash,bank_transfer,qris'],
            'payment_action' => ['required', 'in:pay_now,pay_later'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.option_ids' => ['nullable', 'array'],
            'items.*.option_ids.*' => ['integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.temperature' => ['nullable', 'string', 'max:50'],
            'items.*.sugar_level' => ['nullable', 'string', 'max:50'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $order = DB::transaction(function () use ($validated) {
                $table = null;
                if (!empty($validated['table_id'])) {
                    $table = CafeTable::find($validated['table_id']);
                }

                $grandTotal = 0;
                $processedItems = [];

                foreach ($validated['items'] as $itemInput) {
                    $product = Product::lockForUpdate()->find($itemInput['product_id']);
                    if (!$product || $product->availability !== 'available') {
                        $pName = $product ? $product->name : 'Item';
                        throw new \Exception("Produk '{$pName}' sedang tidak tersedia.");
                    }

                    $unitPrice = (float)$product->base_price;
                    $variant = null;
                    if (!empty($itemInput['variant_id'])) {
                        $variant = ProductVariant::where('product_id', $product->id)
                            ->where('id', $itemInput['variant_id'])
                            ->where('is_available', true)
                            ->firstOrFail();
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

                $datePrefix = date('Ymd');
                $dailyCount = Order::whereDate('created_at', today())->lockForUpdate()->count() + 1;
                $orderNumber = sprintf('KP-%s-%04d', $datePrefix, $dailyCount);
                while (Order::where('order_number', $orderNumber)->exists()) {
                    $dailyCount++;
                    $orderNumber = sprintf('KP-%s-%04d', $datePrefix, $dailyCount);
                }

                $isPayNow = $validated['payment_action'] === 'pay_now';

                $order = Order::create([
                    'order_number' => $orderNumber,
                    'source' => 'kasir',
                    'table_id' => $table?->id,
                    'table_number_snapshot' => $table ? $table->table_number : 'Take-Away',
                    'customer_name' => $validated['customer_name'],
                    'total_amount' => $grandTotal,
                    'status' => $isPayNow ? 'queued' : 'pending_payment',
                    'payment_status' => $isPayNow ? 'paid' : 'pending',
                    'tracking_token' => Str::random(40),
                    'notes' => $validated['notes'] ?? null,
                ]);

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

                $cashTendered = null;
                $cashChange = null;
                if ($validated['payment_method'] === 'cash' && !empty($validated['cash_tendered'])) {
                    $cashTendered = (float)$validated['cash_tendered'];
                    $cashChange = max(0, $cashTendered - $grandTotal);
                }

                $payment = Payment::create([
                    'order_id' => $order->id,
                    'amount' => $grandTotal,
                    'payment_method' => $validated['payment_method'],
                    'status' => $isPayNow ? 'paid' : 'pending',
                    'reference_number' => $validated['reference_number'] ?? null,
                    'verified_by_user_id' => $isPayNow ? Auth::id() : null,
                    'verified_at' => $isPayNow ? now() : null,
                    'cash_tendered' => $cashTendered,
                    'cash_change' => $cashChange,
                    'notes' => $isPayNow ? 'Pembayaran langsung di kasir' : 'Menunggu pembayaran kasir',
                ]);

                if ($isPayNow) {
                    Receipt::create([
                        'order_id' => $order->id,
                        'receipt_number' => 'REC-' . date('Ymd') . '-' . sprintf('%04d', $order->id),
                        'revision_number' => 1,
                        'issued_at' => now(),
                    ]);
                }

                AuditLog::record(
                    actionType: 'order_created',
                    summary: "Kasir " . Auth::user()->name . " membuat pesanan #{$order->order_number} senilai Rp" . number_format($grandTotal, 0, ',', '.') . ($isPayNow ? ' (Langsung Lunas)' : ' (Menunggu Bayar)'),
                    orderNumber: $order->order_number,
                    referenceType: 'Order',
                    referenceId: $order->id,
                    userId: Auth::id()
                );

                return $order;
            });

            return response()->json([
                'success' => true,
                'message' => 'Pesanan kasir berhasil dibuat!',
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'tracking_token' => $order->tracking_token,
                'redirect_url' => route('cashier.show', $order->id),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Show order details for cashier
     */
    public function show(int $id): View
    {
        $order = Order::with([
            'table',
            'items.options',
            'payments.verifiedBy',
            'receipts',
            'revisions.handledBy',
            'refunds.processedBy',
        ])->findOrFail($id);

        $availableProducts = Product::where('availability', 'available')
            ->with(['variants' => fn($v) => $v->where('is_available', true), 'options' => fn($o) => $o->where('is_available', true)])
            ->get();

        return view('cashier.show', compact('order', 'availableProducts'));
    }

    /**
     * Verify payment manually
     */
    public function verifyPayment(Request $request, int $id): RedirectResponse
    {
        $order = Order::with('payments')->findOrFail($id);

        if ($order->isPaid()) {
            return back()->with('info', 'Pesanan ini sudah berstatus lunas.');
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,bank_transfer,qris'],
            'amount' => ['required', 'numeric', 'min:0'],
            'cash_tendered' => ['nullable', 'numeric', 'min:0'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $amount = (float)$validated['amount'];
            $cashTendered = null;
            $cashChange = null;

            if ($validated['payment_method'] === 'cash' && !empty($validated['cash_tendered'])) {
                $cashTendered = (float)$validated['cash_tendered'];
                $cashChange = max(0, $cashTendered - $amount);
            }

            // Find pending payment or create new
            $payment = $order->payments()->where('status', 'pending')->first();
            if ($payment) {
                $payment->update([
                    'amount' => $amount,
                    'payment_method' => $validated['payment_method'],
                    'status' => 'paid',
                    'reference_number' => $validated['reference_number'] ?? null,
                    'verified_by_user_id' => Auth::id(),
                    'verified_at' => now(),
                    'cash_tendered' => $cashTendered,
                    'cash_change' => $cashChange,
                    'notes' => $validated['notes'] ?? 'Diverifikasi oleh kasir ' . Auth::user()->name,
                ]);
            } else {
                Payment::create([
                    'order_id' => $order->id,
                    'amount' => $amount,
                    'payment_method' => $validated['payment_method'],
                    'status' => 'paid',
                    'reference_number' => $validated['reference_number'] ?? null,
                    'verified_by_user_id' => Auth::id(),
                    'verified_at' => now(),
                    'cash_tendered' => $cashTendered,
                    'cash_change' => $cashChange,
                    'notes' => $validated['notes'] ?? 'Diverifikasi oleh kasir ' . Auth::user()->name,
                ]);
            }

            // Update order status to queued (enters barista queue!)
            $order->update([
                'payment_status' => 'paid',
                'status' => ($order->status === 'pending_payment') ? 'queued' : $order->status,
            ]);

            // Issue receipt
            Receipt::firstOrCreate(
                ['order_id' => $order->id],
                [
                    'receipt_number' => 'REC-' . date('Ymd') . '-' . sprintf('%04d', $order->id),
                    'revision_number' => 1,
                    'issued_at' => now(),
                ]
            );

            AuditLog::record(
                actionType: 'payment_verified',
                summary: "Kasir " . Auth::user()->name . " memverifikasi pembayaran pesanan #{$order->order_number} metode {$validated['payment_method']} Rp" . number_format($amount, 0, ',', '.'),
                orderNumber: $order->order_number,
                referenceType: 'Order',
                referenceId: $order->id,
                userId: Auth::id()
            );
        });

        return back()->with('success', 'Pembayaran berhasil diverifikasi! Pesanan telah masuk ke antrean barista.');
    }

    /**
     * Cashier assists customer replacing problematic item
     */
    public function assistReplacement(Request $request, int $id, int $itemId): RedirectResponse
    {
        $order = Order::findOrFail($id);
        $problemItem = OrderItem::where('order_id', $order->id)
            ->where('id', $itemId)
            ->firstOrFail();

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'option_ids' => ['nullable', 'array'],
            'quantity' => ['required', 'integer', 'min:1'],
            'temperature' => ['nullable', 'string', 'max:50'],
            'sugar_level' => ['nullable', 'string', 'max:50'],
            'cashier_notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($order, $problemItem, $validated) {
            $newProduct = Product::findOrFail($validated['product_id']);
            $unitPrice = (float)$newProduct->base_price;
            $variant = null;
            if (!empty($validated['variant_id'])) {
                $variant = ProductVariant::findOrFail($validated['variant_id']);
                $unitPrice += (float)$variant->additional_price;
            }

            $selectedOptions = [];
            if (!empty($validated['option_ids'])) {
                $options = ProductOption::whereIn('id', $validated['option_ids'])->get();
                foreach ($options as $opt) {
                    $unitPrice += (float)$opt->price;
                    $selectedOptions[] = $opt;
                }
            }

            $qty = (int)$validated['quantity'];
            $newSubtotal = $unitPrice * $qty;
            $oldSubtotal = (float)$problemItem->subtotal;
            $diff = $newSubtotal - $oldSubtotal;

            $oldTotal = (float)$order->total_amount;
            $newTotal = $oldTotal + $diff;

            // Mark old item replaced
            $problemItem->update([
                'item_status' => 'cancelled',
                'customer_notes' => ($problemItem->customer_notes ? $problemItem->customer_notes . ' | ' : '') .
                    "Diganti kasir ke {$newProduct->name}",
            ]);

            // Create replacement item in queued state
            $newItem = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $newProduct->id,
                'product_variant_id' => $variant?->id,
                'product_name_snapshot' => $newProduct->name,
                'variant_name_snapshot' => $variant?->name,
                'temperature_snapshot' => $validated['temperature'] ?? null,
                'sugar_snapshot' => $validated['sugar_level'] ?? null,
                'unit_price_snapshot' => $unitPrice,
                'quantity' => $qty,
                'subtotal' => $newSubtotal,
                'customer_notes' => $validated['cashier_notes'] ?? null,
                'item_status' => 'queued',
            ]);

            foreach ($selectedOptions as $opt) {
                OrderItemOption::create([
                    'order_item_id' => $newItem->id,
                    'product_option_id' => $opt->id,
                    'option_name_snapshot' => $opt->name,
                    'option_price_snapshot' => $opt->price,
                ]);
            }

            $problemItem->update(['replaced_by_item_id' => $newItem->id]);

            $order->update(['total_amount' => $newTotal]);

            // Revision record
            OrderRevision::create([
                'order_id' => $order->id,
                'revision_type' => 'item_replacement',
                'reason' => "Kasir membantu penggantian item '{$problemItem->product_name_snapshot}' ke '{$newProduct->name}'",
                'old_total' => $oldTotal,
                'new_total' => $newTotal,
                'difference_amount' => $diff,
                'details' => [
                    'old_item' => ['name' => $problemItem->product_name_snapshot, 'subtotal' => $oldSubtotal],
                    'new_item' => ['name' => $newProduct->name, 'subtotal' => $newSubtotal],
                ],
                'approved_by_customer' => true,
                'handled_by_user_id' => Auth::id(),
            ]);

            // Handle refund if cheaper
            if ($diff < 0) {
                Refund::create([
                    'order_id' => $order->id,
                    'amount' => abs($diff),
                    'reason' => "Selisih lebih bayar penggantian menu di kasir",
                    'processed_by_user_id' => Auth::id(),
                    'processed_at' => now(),
                ]);
            }

            // Update receipt revision
            $latestReceipt = $order->receipts()->first();
            if ($latestReceipt) {
                Receipt::create([
                    'order_id' => $order->id,
                    'receipt_number' => $latestReceipt->receipt_number,
                    'revision_number' => $latestReceipt->revision_number + 1,
                    'issued_at' => now(),
                ]);
            }

            AuditLog::record(
                actionType: 'item_replaced',
                summary: "Kasir " . Auth::user()->name . " membantu penggantian item '{$problemItem->product_name_snapshot}' -> '{$newProduct->name}' pada pesanan #{$order->order_number}",
                orderNumber: $order->order_number,
                referenceType: 'Order',
                referenceId: $order->id,
                userId: Auth::id()
            );
        });

        return back()->with('success', 'Menu pengganti berhasil diproses dan dimasukkan ke antrean barista!');
    }

    /**
     * Cancel an order
     */
    public function cancelOrder(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if (in_array($order->status, ['completed', 'cancelled'])) {
            return back()->with('error', 'Pesanan ini sudah selesai atau dibatalkan.');
        }

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order->update([
                'status' => 'cancelled',
                'payment_status' => $order->isPaid() ? 'refunded' : 'cancelled',
            ]);

            $order->items()->update(['item_status' => 'cancelled']);

            if ($order->isPaid()) {
                Refund::create([
                    'order_id' => $order->id,
                    'amount' => $order->total_amount,
                    'reason' => 'Pembatalan pesanan: ' . $validated['cancel_reason'],
                    'processed_by_user_id' => Auth::id(),
                    'processed_at' => now(),
                ]);
            }

            AuditLog::record(
                actionType: 'order_cancelled',
                summary: "Kasir " . Auth::user()->name . " membatalkan pesanan #{$order->order_number}. Alasan: {$validated['cancel_reason']}",
                orderNumber: $order->order_number,
                referenceType: 'Order',
                referenceId: $order->id,
                userId: Auth::id()
            );
        });

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }

    /**
     * Cashier menu view (to monitor and toggle availability)
     */
    public function menu(Request $request): View
    {
        $categories = Category::with(['products' => function ($q) {
            $q->with('options')->orderBy('name');
        }])->orderBy('display_order')->get();

        return view('cashier.menu', compact('categories'));
    }

    /**
     * Cashier toggle product availability (available / sold_out)
     */
    public function toggleProductAvailability(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $product = Product::findOrFail($id);
        $status = $request->validate([
            'availability' => ['required', 'in:available,sold_out'],
        ])['availability'];

        $product->update(['availability' => $status]);

        $statusLabel = $status === 'available' ? 'Tersedia' : 'Habis Sementara';

        AuditLog::record(
            actionType: 'product_availability_changed',
            summary: "Kasir " . Auth::user()->name . " mengubah status ketersediaan '{$product->name}' menjadi {$statusLabel}",
            referenceType: 'Product',
            referenceId: $product->id,
            userId: Auth::id()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Status {$product->name} berhasil diubah menjadi {$statusLabel}.",
                'availability' => $product->availability,
                'status_label' => $statusLabel,
            ]);
        }

        return back()->with('success', "Status {$product->name} berhasil diubah menjadi {$statusLabel}.");
    }

    /**
     * Cashier toggle topping / option availability (is_available true/false)
     */
    public function toggleOptionAvailability(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $option = ProductOption::with('product')->findOrFail($id);
        $isAvailable = $request->boolean('is_available');

        $option->update(['is_available' => $isAvailable]);

        $statusLabel = $isAvailable ? 'Tersedia' : 'Habis';

        AuditLog::record(
            actionType: 'option_availability_changed',
            summary: "Kasir " . Auth::user()->name . " mengubah status ketersediaan topping '{$option->name}' ({$option->product->name}) menjadi {$statusLabel}",
            referenceType: 'Product',
            referenceId: $option->product_id,
            userId: Auth::id()
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Status topping {$option->name} berhasil diubah menjadi {$statusLabel}.",
                'is_available' => $option->is_available,
                'status_label' => $statusLabel,
            ]);
        }

        return back()->with('success', "Status topping {$option->name} berhasil diubah menjadi {$statusLabel}.");
    }
}
