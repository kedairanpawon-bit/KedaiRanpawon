<?php

namespace App\Http\Controllers\Barista;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BaristaController extends Controller
{
    /**
     * Kitchen Display System (KDS) Queue
     */
    public function queue(Request $request): View
    {
        $statusTab = $request->query('tab', 'active'); // 'active', 'ready', 'history'

        $query = Order::with(['table', 'items.options'])
            ->where('payment_status', 'paid');

        if ($statusTab === 'active') {
            $query->whereIn('status', ['queued', 'preparing']);
        } elseif ($statusTab === 'ready') {
            $query->where('status', 'ready');
        } elseif ($statusTab === 'history') {
            $query->where('status', 'completed')->whereDate('updated_at', today());
        }

        $orders = $query->orderBy('created_at', 'asc')->get();

        $activeCount = Order::where('payment_status', 'paid')->whereIn('status', ['queued', 'preparing'])->count();
        $readyCount = Order::where('payment_status', 'paid')->where('status', 'ready')->count();
        $completedTodayCount = Order::where('payment_status', 'paid')->where('status', 'completed')->whereDate('updated_at', today())->count();

        return view('barista.queue', compact('orders', 'statusTab', 'activeCount', 'readyCount', 'completedTodayCount'));
    }

    /**
     * AJAX endpoint for polling queue updates
     */
    public function queueJson(): JsonResponse
    {
        $orders = Order::with(['table', 'items.options'])
            ->where('payment_status', 'paid')
            ->whereIn('status', ['queued', 'preparing', 'ready'])
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'orders' => $orders->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'source' => $order->source,
                    'table_number' => $order->table_number_snapshot ?? 'Kasir / Take-away',
                    'customer_name' => $order->customer_name,
                    'status' => $order->status,
                    'status_label' => $order->status_label,
                    'created_at_time' => $order->created_at->format('H:i'),
                    'elapsed_minutes' => (int)$order->created_at->diffInMinutes(now()),
                    'notes' => $order->notes,
                    'items' => $order->items->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'name' => $item->product_name_snapshot,
                            'variant' => $item->variant_name_snapshot,
                            'quantity' => $item->quantity,
                            'customer_notes' => $item->customer_notes,
                            'item_status' => $item->item_status,
                            'item_status_label' => $item->item_status_label,
                            'problem_reason' => $item->problem_reason,
                            'options' => $item->options->pluck('option_name_snapshot'),
                        ];
                    }),
                ];
            }),
        ]);
    }

    /**
     * Update individual item status (queued -> preparing -> ready -> completed)
     */
    public function updateItemStatus(Request $request, int $itemId): JsonResponse|RedirectResponse
    {
        $item = OrderItem::with('order.items')->findOrFail($itemId);

        $validated = $request->validate([
            'status' => ['required', 'in:queued,preparing,ready,completed'],
        ]);

        DB::transaction(function () use ($item, $validated) {
            $item->update(['item_status' => $validated['status']]);

            // Evaluate parent order status
            $order = $item->order;
            $activeItems = $order->items->where('item_status', '!=', 'cancelled');

            if ($activeItems->isNotEmpty()) {
                $allReadyOrDone = $activeItems->every(fn($i) => in_array($i->item_status, ['ready', 'completed']));
                $allCompleted = $activeItems->every(fn($i) => $i->item_status === 'completed');
                $anyPreparing = $activeItems->contains(fn($i) => $i->item_status === 'preparing');

                if ($allCompleted) {
                    $order->update(['status' => 'completed']);
                } elseif ($allReadyOrDone) {
                    $order->update(['status' => 'ready']);
                } elseif ($anyPreparing) {
                    $order->update(['status' => 'preparing']);
                }
            }

            AuditLog::record(
                actionType: 'item_status_updated',
                summary: "Barista " . Auth::user()->name . " mengubah status item '{$item->product_name_snapshot}' menjadi '{$validated['status']}' pada pesanan #{$order->order_number}",
                orderNumber: $order->order_number,
                referenceType: 'Order',
                referenceId: $order->id,
                userId: Auth::id()
            );
        });

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Status item berhasil diperbarui!');
    }

    /**
     * Update entire order status
     */
    public function updateOrderStatus(Request $request, int $id): RedirectResponse
    {
        $order = Order::with('items')->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:queued,preparing,ready,completed'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $order->update(['status' => $validated['status']]);

            // Sync item status if appropriate
            if ($validated['status'] === 'preparing') {
                $order->items()->where('item_status', 'queued')->update(['item_status' => 'preparing']);
            } elseif ($validated['status'] === 'ready') {
                $order->items()->whereIn('item_status', ['queued', 'preparing'])->update(['item_status' => 'ready']);
            } elseif ($validated['status'] === 'completed') {
                $order->items()->whereIn('item_status', ['queued', 'preparing', 'ready'])->update(['item_status' => 'completed']);
            }

            AuditLog::record(
                actionType: 'order_status_updated',
                summary: "Barista " . Auth::user()->name . " memperbarui status pesanan #{$order->order_number} menjadi '{$validated['status']}'",
                orderNumber: $order->order_number,
                referenceType: 'Order',
                referenceId: $order->id,
                userId: Auth::id()
            );
        });

        return back()->with('success', "Status pesanan #{$order->order_number} diperbarui menjadi {$order->status_label}!");
    }

    /**
     * Report problem on item (Out of stock / machine issue)
     */
    public function reportProblem(Request $request, int $itemId): RedirectResponse
    {
        $item = OrderItem::with(['order', 'options'])->findOrFail($itemId);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'mark_product_sold_out' => ['nullable', 'boolean'],
            'topping_option_id' => ['nullable', 'integer'],
        ]);

        DB::transaction(function () use ($item, $validated, $request) {
            $item->update([
                'item_status' => 'needs_customer_confirmation',
                'problem_reason' => $validated['reason'],
            ]);

            // If barista indicated a specific topping is out of stock, mark that topping unavailable
            if (!empty($validated['topping_option_id'])) {
                $option = ProductOption::find($validated['topping_option_id']);
                if ($option) {
                    $option->update(['is_available' => false]);
                }
            }

            // Check if this is exclusively a topping issue
            $isToppingOnly = !empty($validated['topping_option_id']) || str_contains(strtolower($validated['reason']), 'topping');

            // Only mark base product as sold out if mark_product_sold_out was checked AND it's not purely a topping issue
            if ($item->product_id && $request->boolean('mark_product_sold_out') && !$isToppingOnly) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->update(['availability' => 'sold_out']);
                }
            }

            AuditLog::record(
                actionType: 'item_problem_reported',
                summary: "Barista " . Auth::user()->name . " melaporkan kendala pada item '{$item->product_name_snapshot}' pesanan #{$item->order->order_number}: {$validated['reason']}",
                orderNumber: $item->order->order_number,
                referenceType: 'Order',
                referenceId: $item->order->id,
                userId: Auth::id()
            );
        });

        return back()->with('warning', "Kendala pada item '{$item->product_name_snapshot}' telah dilaporkan. Kasir dan pelanggan telah menerima peringatan!");
    }

    /**
     * Lightweight queue change check (1ms execution, non-blocking)
     */
    public function queueHash(): JsonResponse
    {
        $today = today();
        $orderStats = Order::where('payment_status', 'paid')
            ->whereDate('created_at', $today)
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as max_order_up')
            ->first();

        $itemMaxUp = OrderItem::whereHas('order', function ($q) use ($today) {
            $q->where('payment_status', 'paid')->whereDate('created_at', $today);
        })->max('updated_at');

        $hash = md5(($orderStats->total ?? 0) . '|' . ($orderStats->max_order_up ?? '') . '|' . ($itemMaxUp ?? ''));

        return response()->json(['hash' => $hash]);
    }
}
