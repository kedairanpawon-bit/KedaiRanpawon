@extends('layouts.staff')

@section('title', 'Laporan Penjualan & Transaksi — KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0 text-dark">
            <i class="bi bi-file-earmark-bar-graph me-1 text-primary"></i> Laporan Penjualan & Transaksi
        </h5>
        <p class="text-muted small mb-0" style="font-size: 0.76rem;">Analisis pendapatan, distribusi metode pembayaran, dan ekspor data transaksi ke spreadsheet.</p>
    </div>

    <!-- Export Button (Section 14.5 PRD) -->
    <a href="{{ route('admin.reports.export', request()->all()) }}" class="btn btn-sm btn-success rounded-pill px-3 fw-bold shadow-sm">
        <i class="bi bi-file-earmark-excel me-1"></i> Ekspor ke CSV / Excel
    </a>
</div>

<!-- Filters Card -->
<div class="card card-custom p-2.5 px-3 shadow-sm border-0 rounded-3 mb-3">
    <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold">Tanggal Mulai</label>
            <input type="date" name="start_date" class="form-control form-control-sm rounded-pill" value="{{ $startDate }}">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold">Tanggal Akhir</label>
            <input type="date" name="end_date" class="form-control form-control-sm rounded-pill" value="{{ $endDate }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold">Status Pesanan</label>
            <select name="status" class="form-select form-select-sm rounded-pill">
                <option value="">Semua Status</option>
                <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Selesai</option>
                <option value="ready" {{ $status === 'ready' ? 'selected' : '' }}>Siap Diambil</option>
                <option value="preparing" {{ $status === 'preparing' ? 'selected' : '' }}>Sedang Diracik</option>
                <option value="queued" {{ $status === 'queued' ? 'selected' : '' }}>Antrean</option>
                <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold">Metode Pembayaran</label>
            <select name="payment_method" class="form-select form-select-sm rounded-pill">
                <option value="">Semua Metode</option>
                <option value="cash" {{ $paymentMethod === 'cash' ? 'selected' : '' }}>Tunai (Cash)</option>
                <option value="qris" {{ $paymentMethod === 'qris' ? 'selected' : '' }}>QRIS</option>
                <option value="bank_transfer" {{ $paymentMethod === 'bank_transfer' ? 'selected' : '' }}>Transfer Bank</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-dark rounded-pill w-100">
                <i class="bi bi-funnel"></i> Terapkan
            </button>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">Reset</a>
        </div>
    </form>
</div>

<!-- Financial Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-start border-4 border-success">
            <small class="text-muted fw-semibold">Total Pendapatan Kotor</small>
            <h4 class="fw-bold mb-0 text-success mt-1">Rp{{ number_format($totalRevenue, 0, ',', '.') }}</h4>
            <span class="small text-muted">{{ $successfulOrdersCount }} transaksi lunas</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-start border-4 border-danger">
            <small class="text-muted fw-semibold">Total Pengembalian (Refund)</small>
            <h4 class="fw-bold mb-0 text-danger mt-1">Rp{{ number_format($totalRefunds, 0, ',', '.') }}</h4>
            <span class="small text-muted">Selisih menu / batal</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-start border-4 border-primary">
            <small class="text-muted fw-semibold">Pendapatan Bersih (Net)</small>
            <h4 class="fw-bold mb-0 text-primary mt-1">Rp{{ number_format($netRevenue, 0, ',', '.') }}</h4>
            <span class="small text-muted">Kotor dikurangi refund</span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-start border-4 border-dark">
            <small class="text-muted fw-semibold">Total Keseluruhan Pesanan</small>
            <h4 class="fw-bold mb-0 text-dark mt-1">{{ $totalOrdersCount }}</h4>
            <span class="small text-muted">Periode terpilih</span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Payment Methods Breakdown -->
    <div class="col-12 col-md-6">
        <div class="card card-custom p-4 shadow-sm border-0 rounded-4 h-100">
            <h6 class="fw-bold mb-3 text-dark">
                <i class="bi bi-wallet2 me-1 text-primary"></i> Distribusi Metode Pembayaran
            </h6>
            <div class="d-flex flex-column gap-2">
                @forelse($paymentBreakdown as $pb)
                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                        <div>
                            <strong class="d-block text-dark">{{ strtoupper($pb->payment_method) }}</strong>
                            <small class="text-muted">{{ $pb->count }} kali transaksi</small>
                        </div>
                        <span class="fw-bold text-success fs-6">Rp{{ number_format($pb->total, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-muted small text-center my-3">Belum ada pembayaran pada periode ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Top Products in Range -->
    <div class="col-12 col-md-6">
        <div class="card card-custom p-4 shadow-sm border-0 rounded-4 h-100">
            <h6 class="fw-bold mb-3 text-dark">
                <i class="bi bi-trophy me-1 text-warning"></i> Menu Terlaris di Periode Ini
            </h6>
            <div class="d-flex flex-column gap-2">
                @forelse($topProducts as $idx => $tp)
                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-circle bg-dark text-white" style="width: 22px; height: 22px; line-height: 16px;">{{ $idx + 1 }}</span>
                            <span class="fw-semibold text-dark">{{ $tp->product_name_snapshot }}</span>
                        </div>
                        <span class="badge bg-success-subtle text-success fs-6">{{ $tp->total_qty }} cup</span>
                    </div>
                @empty
                    <p class="text-muted small text-center my-3">Belum ada data penjualan pada rentang ini.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Detailed Transactions Table -->
<div class="card card-custom shadow-sm border-0 rounded-4 overflow-hidden">
    <div class="card-header bg-white border-bottom p-3">
        <h5 class="fw-bold mb-0 text-dark">Daftar Transaksi Lengkap</h5>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-4">No. Pesanan</th>
                    <th>Waktu</th>
                    <th>Sumber / Meja</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                    <th>Metode</th>
                    <th>Status Pesanan</th>
                    <th>Status Bayar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $ord)
                    <tr>
                        <td class="ps-4 fw-bold">
                            <a href="{{ route('cashier.show', $ord->id) }}" class="text-decoration-none text-dark">
                                {{ $ord->order_number }}
                            </a>
                        </td>
                        <td class="small text-muted">{{ $ord->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <span class="badge {{ $ord->source === 'qr_meja' ? 'bg-primary' : 'bg-dark' }} px-2 py-1">
                                {{ $ord->source === 'qr_meja' ? 'QR Meja' : 'Kasir' }}
                            </span>
                            <span class="small ms-1">{{ $ord->table_number_snapshot ? 'Meja ' . $ord->table_number_snapshot : 'Take-Away' }}</span>
                        </td>
                        <td>{{ $ord->customer_name }}</td>
                        <td class="fw-bold">Rp{{ number_format($ord->total_amount, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $ord->latestPayment ? $ord->latestPayment->method_label : '-' }}
                            </span>
                        </td>
                        <td>
                            <span class="badge 
                                {{ $ord->status === 'completed' ? 'bg-success' : 
                                ($ord->status === 'cancelled' ? 'bg-danger' : 
                                ($ord->status === 'ready' ? 'bg-primary' : 
                                ($ord->status === 'preparing' ? 'bg-warning text-dark' : 'bg-secondary'))) }}">
                                {{ $ord->status_label }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $ord->isPaid() ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                {{ $ord->payment_status_label }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Tidak ada transaksi yang cocok dengan filter yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orders->hasPages())
        <div class="card-footer bg-white border-top p-3">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
