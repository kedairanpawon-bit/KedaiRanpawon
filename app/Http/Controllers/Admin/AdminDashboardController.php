<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $today = today();

        $todayOrdersCount = Order::whereDate('created_at', $today)->count();
        $todayRevenue = Payment::where('status', 'paid')
            ->whereDate('verified_at', $today)
            ->sum('amount');

        $pendingPaymentCount = Order::where('payment_status', 'pending')->count();
        $queuedCount = Order::where('status', 'queued')->where('payment_status', 'paid')->count();
        $preparingCount = Order::where('status', 'preparing')->count();
        $readyCount = Order::where('status', 'ready')->count();

        $actionNeededCount = Order::whereHas('items', function ($q) {
            $q->whereIn('item_status', ['needs_customer_confirmation', 'replacement_pending']);
        })->whereNotIn('status', ['cancelled', 'completed'])->count();

        $recentOrders = Order::with(['table', 'latestPayment'])
            ->latest()
            ->take(8)
            ->get();

        $recentAuditLogs = AuditLog::with('user')
            ->latest()
            ->take(6)
            ->get();

        // Top 5 products this month
        $topProducts = OrderItem::select('product_name_snapshot')
            ->selectRaw('SUM(quantity) as total_qty')
            ->selectRaw('SUM(subtotal) as total_sales')
            ->whereHas('order', function ($q) {
                $q->where('payment_status', 'paid');
            })
            ->groupBy('product_name_snapshot')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'todayOrdersCount',
            'todayRevenue',
            'pendingPaymentCount',
            'queuedCount',
            'preparingCount',
            'readyCount',
            'actionNeededCount',
            'recentOrders',
            'recentAuditLogs',
            'topProducts'
        ));
    }

    /**
     * Lightweight admin dashboard change check (1ms execution, non-blocking)
     */
    public function dashboardHash(): JsonResponse
    {
        $today = today();
        $orderStats = Order::whereDate('created_at', $today)
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as max_order_up')
            ->first();

        $revStats = Payment::where('status', 'paid')
            ->whereDate('verified_at', $today)
            ->selectRaw('COUNT(*) as total, SUM(amount) as revenue, MAX(updated_at) as max_pay_up')
            ->first();

        $hash = md5(
            ($orderStats->total ?? 0) . '|' . 
            ($orderStats->max_order_up ?? '') . '|' . 
            ($revStats->total ?? 0) . '|' . 
            ($revStats->revenue ?? 0) . '|' . 
            ($revStats->max_pay_up ?? '')
        );

        return response()->json(['hash' => $hash]);
    }
}
