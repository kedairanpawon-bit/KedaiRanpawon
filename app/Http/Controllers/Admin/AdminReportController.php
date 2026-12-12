<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        $startDate = $request->query('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->query('end_date', now()->format('Y-m-d'));
        $status = $request->query('status');
        $paymentMethod = $request->query('payment_method');

        $query = Order::with(['table', 'latestPayment.verifiedBy', 'items'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($status) {
            $query->where('status', $status);
        }

        if ($paymentMethod) {
            $query->whereHas('payments', function ($q) use ($paymentMethod) {
                $q->where('payment_method', $paymentMethod);
            });
        }

        $orders = (clone $query)->latest()->paginate(20)->withQueryString();

        // Financial Metrics
        $totalOrdersCount = (clone $query)->count();
        $successfulOrdersCount = (clone $query)->where('payment_status', 'paid')->count();
        $totalRevenue = Payment::where('status', 'paid')
            ->whereDate('verified_at', '>=', $startDate)
            ->whereDate('verified_at', '<=', $endDate)
            ->sum('amount');

        $totalRefunds = Refund::whereDate('processed_at', '>=', $startDate)
            ->whereDate('processed_at', '<=', $endDate)
            ->sum('amount');

        $netRevenue = $totalRevenue - $totalRefunds;

        // Payment method breakdown
        $paymentBreakdown = Payment::select('payment_method')
            ->selectRaw('COUNT(*) as count, SUM(amount) as total')
            ->where('status', 'paid')
            ->whereDate('verified_at', '>=', $startDate)
            ->whereDate('verified_at', '<=', $endDate)
            ->groupBy('payment_method')
            ->get();

        // Top products sold in range
        $topProducts = OrderItem::select('product_name_snapshot')
            ->selectRaw('SUM(quantity) as total_qty, SUM(subtotal) as total_sales')
            ->whereHas('order', function ($q) use ($startDate, $endDate) {
                $q->where('payment_status', 'paid')
                    ->whereDate('created_at', '>=', $startDate)
                    ->whereDate('created_at', '<=', $endDate);
            })
            ->groupBy('product_name_snapshot')
            ->orderByDesc('total_qty')
            ->take(8)
            ->get();

        return view('admin.reports.index', compact(
            'orders',
            'startDate',
            'endDate',
            'status',
            'paymentMethod',
            'totalOrdersCount',
            'successfulOrdersCount',
            'totalRevenue',
            'totalRefunds',
            'netRevenue',
            'paymentBreakdown',
            'topProducts'
        ));
    }

    /**
     * Export reports to CSV
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $startDate = $request->query('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->query('end_date', now()->format('Y-m-d'));
        $status = $request->query('status');
        $paymentMethod = $request->query('payment_method');

        $query = Order::with(['table', 'latestPayment.verifiedBy', 'items'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($status) {
            $query->where('status', $status);
        }

        if ($paymentMethod) {
            $query->whereHas('payments', function ($q) use ($paymentMethod) {
                $q->where('payment_method', $paymentMethod);
            });
        }

        $orders = $query->orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"Laporan-Penjualan-KopiKita-{$startDate}-sd-{$endDate}.csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($orders) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel Indonesian UTF-8 compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // CSV Header
            fputcsv($handle, [
                'No. Pesanan',
                'Waktu Transaksi',
                'Sumber',
                'Meja',
                'Nama Pelanggan',
                'Total (Rp)',
                'Status Pesanan',
                'Status Pembayaran',
                'Metode Pembayaran',
                'Diverifikasi Oleh',
                'Rincian Item',
            ]);

            foreach ($orders as $order) {
                $itemsSummary = $order->items->map(function ($i) {
                    return "{$i->quantity}x {$i->product_name_snapshot}" . ($i->variant_name_snapshot ? " ({$i->variant_name_snapshot})" : '');
                })->implode('; ');

                $payment = $order->latestPayment;

                fputcsv($handle, [
                    $order->order_number,
                    $order->created_at->format('Y-m-d H:i:s'),
                    $order->source === 'qr_meja' ? 'QR Meja' : 'Kasir',
                    $order->table_number_snapshot ?? 'Take-away',
                    $order->customer_name,
                    (float)$order->total_amount,
                    $order->status_label,
                    $order->payment_status_label,
                    $payment ? $payment->method_label : '-',
                    $payment && $payment->verifiedBy ? $payment->verifiedBy->name : '-',
                    $itemsSummary,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
