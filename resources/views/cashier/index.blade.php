@extends('layouts.staff')

@section('title', 'Dashboard Kasir — KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0 text-dark">
            <i class="bi bi-receipt me-1 text-primary"></i> Dashboard Kasir
        </h5>
        <p class="text-muted small mb-0" style="font-size: 0.76rem;">Kelola pesanan pelanggan, verifikasi pembayaran manual, dan tangani kendala pesanan.</p>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('cashier.create') }}" class="btn btn-sm btn-brand rounded-pill px-3 shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Buat Pesanan Baru (POS)
        </a>
    </div>
</div>

<!-- Urgent Problem Alert Banner (Section 11.2 PRD) -->
@if($problematicOrders->isNotEmpty())
    <div class="card border-0 rounded-3 p-3 mb-3 shadow-sm bg-danger-subtle border-start border-4 border-danger">
        <div class="d-flex align-items-start gap-3">
            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 36px; height: 36px;">
                <i class="bi bi-bell-fill fs-6"></i>
            </div>
            <div class="flex-grow-1">
                <h6 class="fw-bold text-danger mb-1" style="font-size: 0.84rem;">
                    PERINGATAN: Ada {{ $problematicOrders->count() }} Pesanan Memerlukan Tindakan Kasir Segera!
                </h6>
                <p class="mb-2 text-secondary small" style="font-size: 0.76rem;">
                    Barista telah melaporkan kendala menu atau bahan. Silakan hampiri meja pelanggan atau bantu memilih menu pengganti:
                </p>

                <div class="d-flex flex-wrap gap-1.5">
                    @foreach($problematicOrders as $pOrder)
                        <a href="{{ route('cashier.show', $pOrder->id) }}" class="btn btn-sm btn-light border border-danger-subtle text-danger fw-bold rounded-pill px-2.5 py-0.5 shadow-xs" style="font-size: 0.72rem;">
                            <i class="bi bi-exclamation-circle-fill me-1"></i>
                            {{ $pOrder->order_number }} (Meja {{ $pOrder->table_number_snapshot ?? 'Kasir' }} — {{ $pOrder->customer_name }})
                            <i class="bi bi-chevron-right ms-1"></i>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Summary Cards -->
<div class="row g-2.5 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-semibold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.5px;">Pesanan Hari Ini</span>
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <h4 class="fw-bold mb-0 text-dark" style="font-size: 1.35rem;">{{ $todayOrdersCount }}</h4>
                        <span class="text-muted" style="font-size: 0.7rem;">transaksi</span>
                    </div>
                </div>
                <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                    <i class="bi bi-receipt-cutoff"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-0 shadow-sm rounded-3 bg-white h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-semibold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.5px;">Menunggu Pembayaran</span>
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <h4 class="fw-bold mb-0 text-warning" style="font-size: 1.35rem;">{{ $pendingPaymentCount }}</h4>
                        <span class="text-muted" style="font-size: 0.7rem;">pesanan</span>
                    </div>
                </div>
                <div class="rounded-3 bg-warning-subtle text-warning-emphasis d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                    <i class="bi bi-hourglass-split"></i>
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
                        <h4 class="fw-bold mb-0 text-info" style="font-size: 1.35rem;">{{ $queuedCount }}</h4>
                        <span class="text-muted" style="font-size: 0.7rem;">meracik</span>
                    </div>
                </div>
                <div class="rounded-3 bg-info-subtle text-info d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                    <i class="bi bi-cup-hot-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 border-0 shadow-sm rounded-3 bg-white h-100 {{ $problematicOrders->isNotEmpty() ? 'border-start border-3 border-danger' : '' }}">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted fw-semibold text-uppercase d-block" style="font-size: 0.65rem; letter-spacing: 0.5px;">Perlu Tindakan Kasir</span>
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <h4 class="fw-bold mb-0 text-danger" style="font-size: 1.35rem;">{{ $problematicOrders->count() }}</h4>
                        <span class="text-muted" style="font-size: 0.7rem;">kendala</span>
                    </div>
                </div>
                <div class="rounded-3 {{ $problematicOrders->isNotEmpty() ? 'bg-danger text-white' : 'bg-danger-subtle text-danger' }} d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.2rem;">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Orders Table Card -->
<div class="card card-custom shadow-sm border-0 rounded-3 overflow-hidden">
    <div class="card-header bg-white border-bottom p-2.5 px-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
            
            <!-- Filter Tabs -->
            <div class="d-flex flex-wrap gap-1">
                <a href="{{ route('cashier.dashboard') }}" class="btn btn-sm rounded-pill px-2.5 py-1 {{ !request('status') ? 'btn-dark' : 'btn-outline-secondary' }}">
                    Semua Pesanan
                </a>
                <a href="{{ route('cashier.dashboard', ['status' => 'pending_payment']) }}" class="btn btn-sm rounded-pill px-2.5 py-1 {{ request('status') === 'pending_payment' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' }}">
                    Menunggu Bayar
                    @if($pendingPaymentCount > 0)
                        <span class="badge {{ request('status') === 'pending_payment' ? 'bg-dark text-white' : 'bg-secondary' }} ms-1" style="font-size: 0.62rem;">{{ $pendingPaymentCount }}</span>
                    @endif
                </a>
                <a href="{{ route('cashier.dashboard', ['status' => 'queued']) }}" class="btn btn-sm rounded-pill px-2.5 py-1 {{ request('status') === 'queued' ? 'btn-info text-dark fw-bold' : 'btn-outline-secondary' }}">
                    Dalam Antrean
                    @if($queuedCount > 0)
                        <span class="badge {{ request('status') === 'queued' ? 'bg-dark text-white' : 'bg-secondary' }} ms-1" style="font-size: 0.62rem;">{{ $queuedCount }}</span>
                    @endif
                </a>
                <a href="{{ route('cashier.dashboard', ['status' => 'needs_action']) }}" class="btn btn-sm rounded-pill px-2.5 py-1 {{ request('status') === 'needs_action' ? 'btn-danger text-white fw-bold' : 'btn-outline-secondary' }}">
                    Perlu Tindakan
                    @if($problematicOrders->count() > 0)
                        <span class="badge {{ request('status') === 'needs_action' ? 'bg-white text-danger' : 'bg-danger' }} ms-1" style="font-size: 0.62rem;">{{ $problematicOrders->count() }}</span>
                    @endif
                </a>
                <a href="{{ route('cashier.dashboard', ['status' => 'ready']) }}" class="btn btn-sm rounded-pill px-2.5 py-1 {{ request('status') === 'ready' ? 'btn-primary text-white fw-bold' : 'btn-outline-secondary' }}">
                    Siap Diambil
                </a>
            </div>

            <!-- Search -->
            <form action="{{ route('cashier.dashboard') }}" method="GET" class="d-flex gap-2">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control rounded-start-pill" placeholder="Cari no. pesanan / nama..." value="{{ request('search') }}">
                    <button class="btn btn-outline-secondary rounded-end-pill px-2.5" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-4">No. Pesanan</th>
                    <th>Sumber / Meja</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                    <th>Status Bayar</th>
                    <th>Status Pesanan</th>
                    <th>Waktu</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    @php $hasProblem = $order->hasProblematicItems(); @endphp
                    <tr class="{{ $hasProblem ? 'table-danger' : '' }}">
                        <td class="ps-4 fw-bold">
                            <a href="{{ route('cashier.show', $order->id) }}" class="text-decoration-none text-dark">
                                {{ $order->order_number }}
                            </a>
                            @if($hasProblem)
                                <span class="badge bg-danger ms-1 small">Kendala Menu!</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $order->source === 'qr_meja' ? 'bg-primary' : 'bg-secondary' }} px-2 py-1">
                                {{ $order->source === 'qr_meja' ? 'QR Meja' : 'Kasir' }}
                            </span>
                            <span class="fw-semibold ms-1">{{ $order->table_number_snapshot ? 'Meja ' . $order->table_number_snapshot : 'Take-Away' }}</span>
                        </td>
                        <td>{{ $order->customer_name }}</td>
                        <td class="fw-bold text-dark">
                            Rp{{ number_format($order->total_amount, 0, ',', '.') }}
                        </td>
                        <td>
                            @if($order->payment_status === 'paid')
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    <i class="bi bi-check-circle-fill me-1"></i> Lunas
                                </span>
                            @elseif($order->payment_status === 'pending')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                    <i class="bi bi-hourglass-split me-1"></i> Menunggu
                                </span>
                            @elseif($order->payment_status === 'refunded')
                                <span class="badge bg-info-subtle text-info border px-2 py-1">Refund</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary px-2 py-1">{{ ucfirst($order->payment_status) }}</span>
                            @endif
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
                        <td class="small text-muted">{{ $order->created_at->format('H:i') }}</td>
                        <td class="text-end pe-4">
                            <a href="{{ route('cashier.show', $order->id) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                Kelola <i class="bi bi-chevron-right ms-1"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            Tidak ada data pesanan yang ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($orders->hasPages())
        <div class="card-footer bg-white p-3 border-top">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // Silent Background Polling for Cashier Dashboard (Tanpa reload browser)
    let isFetchingCashier = false;
    async function updateCashierOrdersSilently() {
        if (isFetchingCashier) return;
        if (document.querySelector('.modal.show') || (document.activeElement && document.activeElement.tagName === 'INPUT')) return;

        isFetchingCashier = true;
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;

            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            // Perbarui tabel pesanan
            const newTable = doc.querySelector('.table-responsive');
            const curTable = document.querySelector('.table-responsive');
            if (newTable && curTable && newTable.innerHTML.trim() !== curTable.innerHTML.trim()) {
                curTable.innerHTML = newTable.innerHTML;
            }

            // Perbarui kartu ringkasan
            const newSummary = doc.querySelector('.row.g-2\\.5.mb-3');
            const curSummary = document.querySelector('.row.g-2\\.5.mb-3');
            if (newSummary && curSummary && newSummary.innerHTML.trim() !== curSummary.innerHTML.trim()) {
                curSummary.innerHTML = newSummary.innerHTML;
            }
        } catch (e) {
            // Silently ignore
        } finally {
            isFetchingCashier = false;
        }
    }

    // Fast, Non-Blocking Live Cashier Check (Eksekusi 1ms, hanya fetch HTML saat ada transaksi berubah)
    let lastCashierHash = null;

    async function checkCashierLiveUpdate() {
        if (document.hidden) return;

        try {
            const res = await fetch('{{ route('cashier.orders-hash') }}');
            if (!res.ok) return;
            const data = await res.json();

            if (!lastCashierHash) {
                lastCashierHash = data.hash;
                return;
            }

            if (data.hash !== lastCashierHash) {
                lastCashierHash = data.hash;
                updateCashierOrdersSilently();
            }
        } catch (e) {}
    }

    // Cek ringan tiap 3 detik hanya saat tab aktif
    setInterval(checkCashierLiveUpdate, 3000);

    // Cek seketika saat kasir kembali ke tab ini
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            checkCashierLiveUpdate();
        }
    });
</script>
@endpush
