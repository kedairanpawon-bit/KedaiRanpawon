@extends('layouts.staff')

@section('title', 'Admin Dashboard — KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0 text-dark">
            <i class="bi bi-speedometer2 me-1 text-primary"></i> Dashboard Administrator
        </h5>
        <p class="text-muted small mb-0" style="font-size: 0.76rem;">Ringkasan performa operasional, penjualan, dan antrean kedai kopi hari ini.</p>
    </div>

    <div class="d-flex gap-1.5">
        <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-bar-chart me-1"></i> Laporan Lengkap
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-brand rounded-pill px-3">
            <i class="bi bi-plus-circle me-1"></i> Tambah Produk
        </a>
    </div>
</div>

<!-- Primary Metric Cards -->
<!-- Primary Metric Cards -->
<div class="row g-2.5 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-semibold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.5px;">Pendapatan Hari Ini</span>
                    <h5 class="fw-bold mb-0 text-success mt-1" style="font-size: 1.35rem;">Rp{{ number_format($todayRevenue, 0, ',', '.') }}</h5>
                </div>
                <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-semibold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.5px;">Total Pesanan Hari Ini</span>
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <h4 class="fw-bold mb-0 text-primary" style="font-size: 1.35rem;">{{ $todayOrdersCount }}</h4>
                        <span class="text-muted" style="font-size: 0.7rem;">transaksi</span>
                    </div>
                </div>
                <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-semibold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.5px;">Antrean Barista</span>
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <h4 class="fw-bold mb-0 text-warning" style="font-size: 1.35rem;">{{ $queuedCount + $preparingCount }}</h4>
                        <span class="text-muted" style="font-size: 0.7rem;">antre / racik</span>
                    </div>
                </div>
                <div class="rounded-3 bg-warning-subtle text-warning-emphasis d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                    <i class="bi bi-cup-hot-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-0 shadow-sm rounded-3 bg-white h-100 {{ $actionNeededCount > 0 ? 'border-start border-3 border-danger' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-semibold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.5px;">Perlu Tindakan Kasir</span>
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <h4 class="fw-bold mb-0 text-danger" style="font-size: 1.35rem;">{{ $actionNeededCount }}</h4>
                        <span class="text-muted" style="font-size: 0.7rem;">kendala</span>
                    </div>
                </div>
                <div class="rounded-3 {{ $actionNeededCount > 0 ? 'bg-danger text-white' : 'bg-danger-subtle text-danger' }} d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Left Column: Recent Orders -->
    <div class="col-12 col-lg-8">
        <div class="card card-custom shadow-sm border-0 rounded-3 overflow-hidden mb-3">
            <div class="card-header bg-white border-bottom p-2.5 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-clock-history me-1 text-primary"></i> Pesanan Terbaru
                </h6>
                <a href="{{ route('cashier.dashboard') }}" class="btn btn-sm btn-link text-decoration-none p-0" style="font-size: 0.75rem;">Lihat Semua</a>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th class="ps-4">No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Lokasi</th>
                            <th>Total</th>
                            <th>Status Bayar</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td class="ps-4 fw-bold">
                                    <a href="{{ route('cashier.show', $order->id) }}" class="text-decoration-none text-dark">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td>{{ $order->customer_name }}</td>
                                <td>{{ $order->table_number_snapshot ? 'Meja ' . $order->table_number_snapshot : 'Take-Away' }}</td>
                                <td class="fw-bold">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $order->isPaid() ? 'bg-success' : 'bg-warning text-dark' }}">
                                        {{ $order->payment_status_label }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge 
                                        {{ $order->status === 'completed' ? 'bg-success' : 
                                        ($order->status === 'cancelled' ? 'bg-danger' : 
                                        ($order->status === 'ready' ? 'bg-primary' : 
                                        ($order->status === 'preparing' ? 'bg-warning text-dark' : 'bg-secondary'))) }}">
                                        {{ $order->status_label }}
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('cashier.show', $order->id) }}" class="btn btn-sm btn-outline-dark rounded-pill px-2">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada pesanan hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Audit Log Trail (Section 15 PRD) -->
        <div class="card card-custom shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-journal-text me-1 text-primary"></i> Aktivitas Audit Staf Terbaru
                </h5>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-link text-decoration-none">Lihat Semua Log</a>
            </div>

            <div class="list-group list-group-flush">
                @forelse($recentAuditLogs as $log)
                    <div class="list-group-item p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="badge bg-secondary-subtle text-secondary small me-1">{{ $log->action_type }}</span>
                                <strong class="text-dark">{{ $log->user ? $log->user->name : 'Sistem' }}</strong>: 
                                <span>{{ $log->summary }}</span>
                            </div>
                            <small class="text-muted ms-2">{{ $log->created_at->diffForHumans() }}</small>
                        </div>
                    </div>
                @empty
                    <div class="p-3 text-center text-muted small">Belum ada riwayat aktivitas staf.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right Column: Top Products & Quick Shortcuts -->
    <div class="col-12 col-lg-4">
        <!-- Top Products Sold -->
        <div class="card card-custom shadow-sm border-0 rounded-4 p-4 mb-4">
            <h5 class="fw-bold mb-3 text-dark">
                <i class="bi bi-star-fill me-1 text-warning"></i> Menu Terlaris
            </h5>

            <div class="d-flex flex-column gap-3">
                @forelse($topProducts as $idx => $tp)
                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-circle bg-dark text-white" style="width: 24px; height: 24px; line-height: 18px;">{{ $idx + 1 }}</span>
                            <span class="fw-semibold text-dark">{{ $tp->product_name_snapshot }}</span>
                        </div>
                        <div class="text-end">
                            <strong class="d-block text-success">{{ $tp->total_qty }} cup</strong>
                            <small class="text-muted">Rp{{ number_format($tp->total_sales, 0, ',', '.') }}</small>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small text-center my-3">Belum ada data penjualan tercatat.</p>
                @endforelse
            </div>
        </div>

        <!-- System Quick Shortcuts -->
        <div class="card card-custom shadow-sm border-0 rounded-4 p-4">
            <h6 class="fw-bold mb-3 text-dark">Akses Cepat Pengaturan</h6>
            <div class="d-grid gap-2">
                <a href="{{ route('admin.tables.index') }}" class="btn btn-outline-dark text-start rounded-3 py-2">
                    <i class="bi bi-qr-code-scan me-2 text-primary"></i> Kelola Meja & Cetak QR Code
                </a>
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-dark text-start rounded-3 py-2">
                    <i class="bi bi-box-seam me-2 text-warning"></i> Kelola Menu & Stok Habis
                </a>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-dark text-start rounded-3 py-2">
                    <i class="bi bi-people me-2 text-success"></i> Kelola Akun Kasir & Barista
                </a>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-dark text-start rounded-3 py-2">
                    <i class="bi bi-download me-2 text-danger"></i> Ekspor Laporan Penjualan (CSV)
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Fast, Non-Blocking Live Admin Dashboard Check (Eksekusi 1ms, hanya fetch HTML saat ada transaksi berubah)
    let lastAdminHash = null;
    let isFetchingAdmin = false;

    async function checkAdminLiveUpdate() {
        if (document.hidden) return;

        try {
            const res = await fetch('{{ route('admin.dashboard-hash') }}');
            if (!res.ok) return;
            const data = await res.json();

            if (!lastAdminHash) {
                lastAdminHash = data.hash;
                return;
            }

            if (data.hash !== lastAdminHash) {
                lastAdminHash = data.hash;
                refreshAdminDashboard();
            }
        } catch (e) {}
    }

    async function refreshAdminDashboard() {
        if (isFetchingAdmin) return;
        isFetchingAdmin = true;
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            const newMetricRows = doc.querySelectorAll('.row.g-2\\.5.mb-3');
            const curMetricRows = document.querySelectorAll('.row.g-2\\.5.mb-3');
            if (newMetricRows.length > 0 && curMetricRows.length > 0) {
                curMetricRows[0].innerHTML = newMetricRows[0].innerHTML;
            }
            if (newMetricRows.length > 1 && curMetricRows.length > 1) {
                curMetricRows[1].innerHTML = newMetricRows[1].innerHTML;
            }

            const newRecentOrders = doc.querySelector('.table-responsive');
            const curRecentOrders = document.querySelector('.table-responsive');
            if (newRecentOrders && curRecentOrders) {
                curRecentOrders.innerHTML = newRecentOrders.innerHTML;
            }
        } catch (err) {} finally {
            isFetchingAdmin = false;
        }
    }

    // Cek ringan tiap 3 detik hanya saat tab aktif
    setInterval(checkAdminLiveUpdate, 3000);

    // Cek seketika saat admin beralih ke tab dashboard
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            checkAdminLiveUpdate();
        }
    });
</script>
@endpush
