<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemOption;
use App\Models\OrderRevision;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\Receipt;
use App\Models\Refund;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderTrackingController extends Controller
{
    /**
     * Show tracking page by unique secure token
     */
    public function show(string $token): View
    {
        $order = Order::with([
            'table',
            'items' => function ($q) {
                $q->with('options');
            },
            'payments' => function ($q) {
                $q->latest();
            },
            'receipts',
            'revisions.handledBy',
            'refunds',
        ])->where('tracking_token', $token)->firstOrFail();

        $availableProducts = Product::where('availability', 'available')
            ->with(['variants' => fn($v) => $v->where('is_available', true), 'options' => fn($o) => $o->where('is_available', true)])
            ->get();

        return view('customer.tracking', compact('order', 'availableProducts'));
    }

    /**
     * Format status payload for JSON polling and SSE stream
     */
     private function formatOrderStatusPayload(Order $order): array
     {
         $hasProblematicItems = $order->items->contains(function ($item) {
             return in_array($item->item_status, ['needs_customer_confirmation', 'replacement_pending']);
         });

         return [
             'order_number' => $order->order_number,
             'status' => $order->status,
             'status_label' => $order->status_label,
             'payment_status' => $order->payment_status,
             'payment_status_label' => $order->payment_status_label,
             'total_amount' => (float)$order->total_amount,
             'has_problematic_items' => $hasProblematicItems,
             'items' => $order->items->map(fn($item) => [
                 'id' => $item->id,
                 'name' => $item->product_name_snapshot,
                 'variant' => $item->variant_name_snapshot,
                 'temperature' => $item->temperature_snapshot,
                 'sugar' => $item->sugar_snapshot,
                 'quantity' => $item->quantity,
                 'unit_price' => (float)$item->unit_price_snapshot,
                 'subtotal' => (float)$item->subtotal,
                 'item_status' => $item->item_status,
                 'item_status_label' => $item->item_status_label,
                 'problem_reason' => $item->problem_reason,
                 'options' => $item->options->pluck('option_name_snapshot'),
             ]),
             'has_receipt' => $order->receipts->isNotEmpty(),
             'is_completed' => in_array($order->status, ['completed', 'cancelled']),
         ];
     }

    /**
     * Non-blocking live status check with hash validation
     * Finishes in ~1ms without tying up web server worker processes
     */
    public function statusJson(Request $request, string $token): JsonResponse
    {
        $order = Order::with(['items.options', 'receipts', 'payments'])
            ->where('tracking_token', $token)
            ->firstOrFail();

        $currentHash = md5(
            $order->status . '|' .
            $order->payment_status . '|' .
            $order->total_amount . '|' .
            $order->updated_at?->timestamp . '|' .
            $order->items->map(fn($i) => $i->id . ':' . $i->item_status . ':' . $i->subtotal . ':' . $i->updated_at?->timestamp)->join(';')
        );

        $clientHash = $request->query('hash');
        if ($clientHash && $clientHash === $currentHash) {
            return response()->json([
                'changed' => false,
                'hash' => $currentHash,
            ]);
        }

        $payload = $this->formatOrderStatusPayload($order);
        $payload['changed'] = true;
        $payload['hash'] = $currentHash;

        return response()->json($payload);
    }

    /**
     * Submit item replacement by customer on the same order
     */
    public function submitReplacement(Request $request, string $token, int $itemId): JsonResponse
    {
        $order = Order::where('tracking_token', $token)->firstOrFail();

        $problemItem = OrderItem::where('order_id', $order->id)
            ->where('id', $itemId)
            ->whereIn('item_status', ['needs_customer_confirmation', 'replacement_pending'])
            ->firstOrFail();

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'variant_id' => ['nullable', 'integer'],
            'temperature' => ['nullable', 'string', 'max:50'],
            'sugar_level' => ['nullable', 'string', 'max:50'],
            'option_ids' => ['nullable', 'array'],
            'option_ids.*' => ['integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'customer_notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::transaction(function () use ($order, $problemItem, $validated) {
                $newProduct = Product::where('availability', 'available')
                    ->lockForUpdate()
                    ->findOrFail($validated['product_id']);

                $unitPrice = (float)$newProduct->base_price;
                $variant = null;
                if (!empty($validated['variant_id'])) {
                    $variant = ProductVariant::where('product_id', $newProduct->id)
                        ->where('id', $validated['variant_id'])
                        ->where('is_available', true)
                        ->firstOrFail();
                    $unitPrice += (float)$variant->additional_price;
                }

                $selectedOptions = [];
                if (!empty($validated['option_ids'])) {
                    $options = ProductOption::where('product_id', $newProduct->id)
                        ->whereIn('id', $validated['option_ids'])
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

                $newQty = (int)$validated['quantity'];
                $newSubtotal = $unitPrice * $newQty;
                $oldSubtotal = (float)$problemItem->subtotal;
                $difference = $newSubtotal - $oldSubtotal;

                $oldTotal = (float)$order->total_amount;
                $newTotal = $oldTotal + $difference;

                // 1. Mark old item as cancelled/replaced
                $problemItem->update([
                    'item_status' => 'cancelled',
                    'customer_notes' => ($problemItem->customer_notes ? $problemItem->customer_notes . ' | ' : '') .
                        "Diganti dengan {$newProduct->name}",
                ]);

                // 2. Create new replacement item
                $newItemStatus = 'queued';
                if ($difference > 0) {
                    // Customer owes additional payment, needs cashier verification before queueing
                    $newItemStatus = 'needs_customer_confirmation';
                }

                $newItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $newProduct->id,
                    'product_variant_id' => $variant?->id,
                    'product_name_snapshot' => $newProduct->name,
                    'variant_name_snapshot' => $variant?->name,
                    'temperature_snapshot' => $validated['temperature'] ?? null,
                    'sugar_snapshot' => $validated['sugar_level'] ?? null,
                    'unit_price_snapshot' => $unitPrice,
                    'quantity' => $newQty,
                    'subtotal' => $newSubtotal,
                    'customer_notes' => $validated['customer_notes'] ?? null,
                    'item_status' => $newItemStatus,
                ]);

                foreach ($selectedOptions as $optData) {
                    OrderItemOption::create([
                        'order_item_id' => $newItem->id,
                        'product_option_id' => $optData['id'],
                        'option_name_snapshot' => $optData['name'],
                        'option_price_snapshot' => $optData['price'],
                    ]);
                }

                $problemItem->update(['replaced_by_item_id' => $newItem->id]);

                // 3. Update order total amount
                $order->update([
                    'total_amount' => $newTotal,
                ]);

                // 4. Log Order Revision
                OrderRevision::create([
                    'order_id' => $order->id,
                    'revision_type' => 'item_replacement',
                    'reason' => "Item '{$problemItem->product_name_snapshot}' diganti '{$newProduct->name}' karena kendala stok",
                    'old_total' => $oldTotal,
                    'new_total' => $newTotal,
                    'difference_amount' => $difference,
                    'details' => [
                        'old_item' => [
                            'name' => $problemItem->product_name_snapshot,
                            'quantity' => $problemItem->quantity,
                            'subtotal' => $oldSubtotal,
                        ],
                        'new_item' => [
                            'name' => $newProduct->name,
                            'quantity' => $newQty,
                            'subtotal' => $newSubtotal,
                        ],
                    ],
                    'approved_by_customer' => true,
                    'handled_by_user_id' => null,
                ]);

                // 5. Handle overpayment (refund) or underpayment
                if ($difference < 0) {
                    $refundAmount = abs($difference);
                    Refund::create([
                        'order_id' => $order->id,
                        'amount' => $refundAmount,
                        'reason' => "Selisih penggantian item {$problemItem->product_name_snapshot} ke {$newProduct->name}",
                        'processed_by_user_id' => null,
                        'processed_at' => now(),
                    ]);
                }

                // 6. Update receipt revision if receipt already existed
                $latestReceipt = $order->receipts()->first();
                if ($latestReceipt) {
                    Receipt::create([
                        'order_id' => $order->id,
                        'receipt_number' => $latestReceipt->receipt_number,
                        'revision_number' => $latestReceipt->revision_number + 1,
                        'issued_at' => now(),
                    ]);
                }

                // 7. Audit Log
                AuditLog::record(
                    actionType: 'item_replaced',
                    summary: "Pelanggan mengganti item '{$problemItem->product_name_snapshot}' dengan '{$newProduct->name}' (Selisih: Rp" . number_format($difference, 0, ',', '.') . ")",
                    orderNumber: $order->order_number,
                    referenceType: 'Order',
                    referenceId: $order->id
                );
            });

            return response()->json([
                'success' => true,
                'message' => 'Menu pengganti berhasil disimpan!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengganti menu: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Download digital receipt as PDF
     */
    public function downloadReceipt(string $token): Response|RedirectResponse
    {
        $order = Order::with(['table', 'items.options', 'payments.verifiedBy', 'receipts', 'revisions'])
            ->where('tracking_token', $token)
            ->firstOrFail();

        if (!$order->isPaid()) {
            return back()->with('error', 'Nota final hanya tersedia setelah pembayaran diverifikasi.');
        }

        $receipt = $order->latestReceipt ?? Receipt::firstOrCreate(
            ['order_id' => $order->id],
            [
                'receipt_number' => 'REC-' . date('Ymd') . '-' . sprintf('%04d', $order->id),
                'revision_number' => 1,
                'issued_at' => now(),
            ]
        );

        $pdf = Pdf::loadView('receipt.pdf', compact('order', 'receipt'));
        $pdf->setPaper([0, 0, 226.77, 600], 'portrait'); // 80mm thermal receipt width

        $filename = "Nota-KopiKita-{$order->order_number}-Rev{$receipt->revision_number}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Printable view of the receipt
     */
    public function printReceipt(string $token): View|RedirectResponse
    {
        $order = Order::with(['table', 'items.options', 'payments.verifiedBy', 'receipts', 'revisions'])
            ->where('tracking_token', $token)
            ->firstOrFail();

        if (!$order->isPaid()) {
            return back()->with('error', 'Nota final hanya dapat dicetak setelah pembayaran diverifikasi.');
        }

        $receipt = $order->latestReceipt ?? Receipt::firstOrCreate(
            ['order_id' => $order->id],
            [
                'receipt_number' => 'REC-' . date('Ymd') . '-' . sprintf('%04d', $order->id),
                'revision_number' => 1,
                'issued_at' => now(),
            ]
        );

        return view('receipt.print', compact('order', 'receipt'));
    }
}
