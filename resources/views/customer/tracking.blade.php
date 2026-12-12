@extends('layouts.app')

@section('title', 'Pelacakan Pesanan #' . $order->order_number . ' — KopiKita')

@push('styles')
<style>
    .tracking-container {
        max-width: 680px;
        margin: 0 auto;
    }
    .text-brand {
        color: var(--brand-primary) !important;
    }
    .bg-brand-subtle {
        background-color: #f7ede8 !important;
        color: #4a2d1d !important;
    }
    .tracking-order-num {
        font-size: 0.95rem;
        letter-spacing: -0.2px;
    }
    .tracking-status-pill {
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.2px;
    }
    .tracking-hero-status {
        border-radius: 12px;
        transition: all 0.3s ease;
    }
    .hero-status-icon {
        font-size: 1.25rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    /* Connected Horizontal Stepper */
    .tracking-progress-wrapper {
        position: relative;
        padding: 4px 6px 0 6px;
    }
    .tracking-progress-track {
        position: absolute;
        top: 19px;
        left: calc(10% + 4px);
        right: calc(10% + 4px);
        height: 3px;
        background-color: #ede6df;
        z-index: 1;
        border-radius: 4px;
    }
    .tracking-progress-bar {
        height: 100%;
        background-color: var(--brand-primary);
        border-radius: 4px;
        transition: width 0.4s ease-in-out;
    }
    .tracking-steps-container {
        position: relative;
        display: flex;
        justify-content: space-between;
        z-index: 2;
    }
    .tracking-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 20%;
        text-align: center;
    }
    .tracking-step-circle {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #ffffff;
        border: 2px solid #ddd5ce;
        color: #9c8e85;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        transition: all 0.25s ease;
    }
    .tracking-step.done .tracking-step-circle {
        background-color: #2e7d32;
        border-color: #2e7d32;
        color: #ffffff;
    }
    .tracking-step.active .tracking-step-circle {
        background-color: var(--brand-primary);
        border-color: var(--brand-primary);
        color: #ffffff;
        box-shadow: 0 0 0 4px rgba(92, 56, 38, 0.16);
    }
    .tracking-step.pending .tracking-step-circle {
        background-color: #ffffff;
        border-color: #e4dcd5;
        color: #b0a49c;
    }
    .tracking-step-label {
        font-size: 0.72rem;
        font-weight: 700;
        margin-top: 6px;
        color: #4a3e39;
        line-height: 1.1;
    }
    .tracking-step.active .tracking-step-label {
        color: var(--brand-primary);
    }
    .tracking-step.done .tracking-step-label {
        color: #2e7d32;
    }
    .tracking-step-sub {
        font-size: 0.62rem;
        color: #8c8078;
        line-height: 1.1;
        margin-top: 2px;
    }
    .tracking-step.active .tracking-step-sub {
        color: var(--brand-primary);
        font-weight: 600;
    }

    @media (max-width: 400px) {
        .tracking-step-circle {
            width: 28px;
            height: 28px;
            font-size: 0.74rem;
        }
        .tracking-progress-track {
            top: 17px;
        }
        .tracking-step-label {
            font-size: 0.66rem;
        }
        .tracking-step-sub {
            font-size: 0.58rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container py-2 py-md-4 tracking-container">

    <!-- Top Info Bar -->
    <div class="card border-0 shadow-sm rounded-3 p-3 p-md-3.5 mb-2.5 bg-white">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1.5">
            <div class="d-flex align-items-center gap-1.5">
                <span class="badge bg-secondary-subtle text-secondary fw-semibold px-2 py-0.5" style="font-size: 0.7rem;">NO. PESANAN</span>
                <span class="fw-bold text-dark tracking-order-num" id="dispOrderNumber">{{ $order->order_number }}</span>
            </div>
            <span id="dispOverallStatusBadge" class="badge px-2.5 py-1 tracking-status-pill 
                {{ $order->status === 'completed' ? 'bg-success' : ($order->status === 'cancelled' ? 'bg-danger' : ($order->status === 'ready' ? 'bg-primary' : ($order->status === 'preparing' ? 'bg-warning text-dark' : 'bg-secondary'))) }}">
                {{ $order->status_label }}
            </span>
        </div>
        <div class="text-muted d-flex align-items-center flex-wrap gap-2" style="font-size: 0.78rem;">
            <span><i class="bi bi-clock me-1 text-secondary"></i>{{ $order->created_at->format('d M, H:i') }} WIB</span>
            <span class="text-black-50">•</span>
            <span><i class="bi bi-geo-alt me-1 text-secondary"></i>{{ $order->table_number_snapshot ? 'Meja ' . $order->table_number_snapshot : 'Take-Away' }}</span>
            <span class="text-black-50">•</span>
            <span><i class="bi bi-person me-1 text-secondary"></i>{{ $order->customer_name }}</span>
        </div>
    </div>

    <!-- Out-of-Stock / Problem Alert Banner (Section 11 PRD) -->
    <div id="problematicAlertBanner" class="alert alert-danger rounded-3 p-3 mb-2.5 shadow-sm border-2 {{ $order->hasProblematicItems() ? '' : 'd-none' }}">
        <div class="d-flex align-items-start gap-2.5">
            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                <i class="bi bi-exclamation-triangle-fill fs-6"></i>
            </div>
            <div class="flex-grow-1">
                <h6 class="fw-bold text-danger mb-1" style="font-size: 0.95rem;">Ada Kendala Pada Pesanan Anda</h6>
                <p class="mb-2 small text-dark" style="font-size: 0.8rem; line-height: 1.4;">Bahan habis atau kendala operasional pada menu yang dipesan. <strong>Silakan pilih menu pengganti di bawah ini.</strong></p>
                <div class="d-flex flex-wrap gap-1.5 align-items-center">
                    <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.78rem;" onclick="scrollToProblemItem()">
                        <i class="bi bi-arrow-down-circle me-1"></i> Pilih Menu Pengganti
                    </button>
                    <span class="badge bg-light text-danger border" style="font-size: 0.72rem;">Nomor Pesanan Tetap Sama</span>
                </div>
            </div>
        </div>
    </div>

    @php
        $isPaid = $order->isPaid();
        $status = $order->status;
        
        $pct = 10;
        $s1 = 'pending'; $s2 = 'pending'; $s3 = 'pending'; $s4 = 'pending'; $s5 = 'pending';
        $heroIcon = 'bi-credit-card-fill text-warning';
        $heroTitle = 'Menunggu Pembayaran';
        $heroDesc = 'Silakan selesaikan pembayaran di kasir agar pesanan segera dibuat.';
        $heroBg = 'bg-warning-subtle text-dark';

        if ($status === 'cancelled') {
            $heroIcon = 'bi-x-circle-fill text-danger';
            $heroTitle = 'Pesanan Dibatalkan';
            $heroDesc = 'Pesanan ini telah dibatalkan.';
            $heroBg = 'bg-danger-subtle text-dark';
            $pct = 0;
        } elseif ($status === 'completed') {
            $s1 = 'done'; $s2 = 'done'; $s3 = 'done'; $s4 = 'done'; $s5 = 'done';
            $pct = 100;
            $heroIcon = 'bi-check-circle-fill text-success';
            $heroTitle = 'Pesanan Selesai';
            $heroDesc = 'Pesanan Anda telah selesai dan diterima. Terima kasih telah memesan!';
            $heroBg = 'bg-success-subtle text-dark';
        } elseif ($status === 'ready') {
            $s1 = 'done'; $s2 = 'done'; $s3 = 'done'; $s4 = 'active'; $s5 = 'pending';
            $pct = 75;
            $heroIcon = 'bi-bell-fill text-primary';
            $heroTitle = 'Pesanan Siap Diambil!';
            $heroDesc = $order->table_number_snapshot ? 'Pesanan siap disajikan ke Meja ' . $order->table_number_snapshot . '.' : 'Pesanan sudah siap di counter pick-up. Silakan ambil!';
            $heroBg = 'bg-primary-subtle text-dark';
        } elseif ($status === 'preparing') {
            $s1 = 'done'; $s2 = 'done'; $s3 = 'active'; $s4 = 'pending'; $s5 = 'pending';
            $pct = 50;
            $heroIcon = 'bi-cup-hot-fill text-brand';
            $heroTitle = 'Sedang Diracik Barista';
            $heroDesc = 'Barista sedang meracik pesanan minuman Anda dengan sepenuh hati.';
            $heroBg = 'bg-brand-subtle text-dark';
        } elseif ($isPaid) {
            $s1 = 'done'; $s2 = 'active'; $s3 = 'pending'; $s4 = 'pending'; $s5 = 'pending';
            $pct = 25;
            $heroIcon = 'bi-hourglass-split text-secondary';
            $heroTitle = 'Masuk Antrean Barista';
            $heroDesc = 'Pembayaran terkonfirmasi. Menunggu giliran peracikan oleh barista.';
            $heroBg = 'bg-secondary-subtle text-dark';
        } else {
            $s1 = 'active';
            $pct = 10;
        }
    @endphp

    <!-- Stepper / Status Progress -->
    <div class="card border-0 shadow-sm rounded-3 p-3 p-md-3.5 mb-2.5 bg-white">
        <!-- Hero Status Banner -->
        <div id="heroStatusBox" class="tracking-hero-status p-3 mb-3 text-center {{ $heroBg }}">
            <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                <span id="heroStatusIcon" class="hero-status-icon"><i class="bi {{ $heroIcon }}"></i></span>
                <h6 class="fw-bold mb-0" id="heroStatusTitle" style="font-size: 0.98rem;">{{ $heroTitle }}</h6>
            </div>
            <p class="small text-muted mb-0" id="heroStatusDesc" style="font-size: 0.78rem;">{{ $heroDesc }}</p>
        </div>

        <!-- 5-Step Connected Progress Bar -->
        <div class="tracking-progress-wrapper">
            <div class="tracking-progress-track">
                <div class="tracking-progress-bar" id="progressBarFill" style="width: {{ $pct }}%;"></div>
            </div>

            <div class="tracking-steps-container">
                <!-- Step 1: Bayar -->
                <div class="tracking-step {{ $s1 }}" id="stepNode1">
                    <div class="tracking-step-circle" id="stepIcon1">
                        <i class="bi {{ $isPaid ? 'bi-check-lg' : 'bi-credit-card' }}"></i>
                    </div>
                    <span class="tracking-step-label">Bayar</span>
                    <span class="tracking-step-sub" id="stepText1">{{ $isPaid ? 'Lunas' : 'Menunggu' }}</span>
                </div>

                <!-- Step 2: Antre -->
                <div class="tracking-step {{ $s2 }}" id="stepNode2">
                    <div class="tracking-step-circle" id="stepIcon2">
                        <i class="bi {{ in_array($status, ['preparing', 'ready', 'completed']) && $isPaid ? 'bi-check-lg' : 'bi-hourglass-split' }}"></i>
                    </div>
                    <span class="tracking-step-label">Antre</span>
                    <span class="tracking-step-sub" id="stepText2">{{ $status === 'queued' ? 'Giliran' : (in_array($status, ['preparing', 'ready', 'completed']) ? 'Lewat' : 'Tunggu') }}</span>
                </div>

                <!-- Step 3: Racik -->
                <div class="tracking-step {{ $s3 }}" id="stepNode3">
                    <div class="tracking-step-circle" id="stepIcon3">
                        <i class="bi {{ in_array($status, ['ready', 'completed']) ? 'bi-check-lg' : 'bi-cup-hot-fill' }}"></i>
                    </div>
                    <span class="tracking-step-label">Racik</span>
                    <span class="tracking-step-sub" id="stepText3">{{ $status === 'preparing' ? 'Proses' : (in_array($status, ['ready', 'completed']) ? 'Selesai' : 'Tunggu') }}</span>
                </div>

                <!-- Step 4: Siap -->
                <div class="tracking-step {{ $s4 }}" id="stepNode4">
                    <div class="tracking-step-circle" id="stepIcon4">
                        <i class="bi {{ $status === 'completed' ? 'bi-check-lg' : 'bi-bell-fill' }}"></i>
                    </div>
                    <span class="tracking-step-label">Siap</span>
                    <span class="tracking-step-sub" id="stepText4">{{ $status === 'ready' ? 'Ambil' : ($status === 'completed' ? 'Selesai' : 'Tunggu') }}</span>
                </div>

                <!-- Step 5: Selesai -->
                <div class="tracking-step {{ $s5 }}" id="stepNode5">
                    <div class="tracking-step-circle" id="stepIcon5">
                        <i class="bi bi-check2-all"></i>
                    </div>
                    <span class="tracking-step-label">Selesai</span>
                    <span class="tracking-step-sub" id="stepText5">{{ $status === 'completed' ? 'Diterima' : 'Akhir' }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Instruction Card (If not paid yet) -->
    @if(!$order->isPaid() && $order->status !== 'cancelled')
        <div class="card border-0 shadow-sm rounded-3 p-3 p-md-3.5 mb-2.5 bg-white border-start border-4 border-warning">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2.5">
                <div>
                    <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.95rem;">
                        <i class="bi bi-wallet2 me-1.5 text-warning"></i> Instruksi Pembayaran
                    </h6>
                    <p class="text-muted small mb-2" style="font-size: 0.78rem;">Pesanan akan <strong>masuk antrean barista setelah diverifikasi kasir</strong>.</p>
                    
                    @php $latestPay = $order->latestPayment; @endphp
                    @if($latestPay && $latestPay->payment_method === 'qris')
                        <div class="p-2.5 bg-light rounded-3 d-inline-block">
                            <span class="fw-semibold d-block mb-1 small"><i class="bi bi-qr-code me-1 text-primary"></i> Pembayaran QRIS</span>
                            <small class="text-muted d-block" style="font-size: 0.74rem;">Scan QRIS di kasir atau tunjukkan saat pembayaran:</small>
                            <div class="mt-1.5 p-1.5 bg-white border rounded text-center d-inline-block">
                                <i class="bi bi-qr-code text-dark" style="font-size: 2.2rem;"></i>
                                <span class="d-block text-muted" style="font-size: 0.65rem;">KopiKita Official QRIS</span>
                            </div>
                        </div>
                    @elseif($latestPay && $latestPay->payment_method === 'cash')
                        <div class="p-2.5 bg-light rounded-3 d-inline-block">
                            <span class="fw-semibold d-block mb-1 small"><i class="bi bi-cash-stack me-1 text-success"></i> Pembayaran Tunai</span>
                            <small class="text-muted" style="font-size: 0.74rem;">Silakan menuju kasir untuk melakukan pembayaran tunai.</small>
                        </div>
                    @else
                        <div class="p-2.5 bg-light rounded-3 d-inline-block">
                            <span class="fw-semibold d-block mb-1 small"><i class="bi bi-bank me-1 text-info"></i> Transfer Bank</span>
                            <small class="text-muted" style="font-size: 0.74rem;">BCA: <strong>8820-192-881</strong> a.n. KopiKita. Tunjukkan bukti transfer ke kasir.</small>
                        </div>
                    @endif
                </div>

                <div class="p-2.5 rounded-3 bg-light text-start text-md-end w-100 w-md-auto">
                    <span class="text-muted d-block" style="font-size: 0.72rem;">Nominal Pembayaran:</span>
                    <h5 class="fw-bold mb-1 text-dark" style="color: var(--brand-primary) !important;">
                        Rp{{ number_format($order->total_amount, 0, ',', '.') }}
                    </h5>
                    <span class="badge bg-warning text-dark" style="font-size: 0.7rem;"><i class="bi bi-hourglass-split me-1"></i> Menunggu Kasir</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Order Items Breakdown -->
    <div class="card border-0 shadow-sm rounded-3 p-3 p-md-3.5 mb-2.5 bg-white" id="orderItemsSection">
        <div class="d-flex justify-content-between align-items-center mb-2.5">
            <h6 class="fw-bold mb-0" style="font-size: 0.95rem;">Rincian Menu Pesanan</h6>
            <span class="badge bg-light text-dark border" style="font-size: 0.72rem;">{{ $order->items->count() }} Item</span>
        </div>

        <div class="d-flex flex-column gap-2" id="itemsListContainer">
            @foreach($order->items as $item)
                <div class="card border rounded-3 p-2.5 p-md-3 {{ in_array($item->item_status, ['needs_customer_confirmation', 'replacement_pending']) ? 'border-danger bg-danger-subtle' : '' }}" id="item-card-{{ $item->id }}">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-2">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="fw-bold text-dark" style="font-size: 0.88rem;">{{ $item->product_name_snapshot }}</span>
                                <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">×{{ $item->quantity }}</span>
                            </div>

                            <div class="d-flex flex-wrap gap-1 mt-1">
                                @if($item->variant_name_snapshot)
                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.68rem; padding: 2px 6px;">{{ $item->variant_name_snapshot }}</span>
                                @endif
                                @if($item->temperature_snapshot)
                                    <span class="badge {{ str_contains(strtolower($item->temperature_snapshot), 'panas') || str_contains(strtolower($item->temperature_snapshot), 'hot') ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-primary' }}" style="font-size: 0.68rem; padding: 2px 6px;">
                                        <i class="bi {{ str_contains(strtolower($item->temperature_snapshot), 'panas') || str_contains(strtolower($item->temperature_snapshot), 'hot') ? 'bi-fire' : 'bi-snow' }} me-0.5"></i>{{ $item->temperature_snapshot }}
                                    </span>
                                @endif
                                @if($item->sugar_snapshot)
                                    <span class="badge bg-warning-subtle text-dark" style="font-size: 0.68rem; padding: 2px 6px;">
                                        <i class="bi bi-droplet me-0.5"></i>{{ $item->sugar_snapshot }}
                                    </span>
                                @endif
                            </div>

                            @if($item->options->isNotEmpty())
                                <div class="mt-1 d-flex flex-wrap gap-1">
                                    @foreach($item->options as $opt)
                                        <span class="badge bg-white text-dark border" style="font-size: 0.68rem; padding: 2px 6px;">+ {{ $opt->option_name_snapshot }}</span>
                                    @endforeach
                                </div>
                            @endif

                            @if($item->customer_notes)
                                <div class="text-muted fst-italic mt-1" style="font-size: 0.72rem;">
                                    <i class="bi bi-pencil-square"></i> "{{ $item->customer_notes }}"
                                </div>
                            @endif

                            <div class="text-muted mt-1.5" style="font-size: 0.75rem;">
                                Rp{{ number_format($item->unit_price_snapshot, 0, ',', '.') }} × {{ $item->quantity }} = 
                                <strong class="text-dark">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                            </div>
                        </div>

                        <!-- Item Status and Replacement Action -->
                        <div class="text-start text-md-end d-flex flex-column align-items-start align-items-md-end gap-1.5 w-100 w-md-auto">
                            <div>
                                @if($item->item_status === 'needs_customer_confirmation')
                                    <span class="badge bg-danger text-white py-1 px-2" style="font-size: 0.72rem;">
                                        <i class="bi bi-exclamation-octagon-fill me-1"></i> Perlu Menu Pengganti
                                    </span>
                                @elseif($item->item_status === 'queued')
                                    <span class="badge bg-secondary py-1 px-2" style="font-size: 0.72rem;">Antrean</span>
                                @elseif($item->item_status === 'preparing')
                                    <span class="badge bg-warning text-dark py-1 px-2" style="font-size: 0.72rem;">Sedang Diracik</span>
                                @elseif($item->item_status === 'ready')
                                    <span class="badge bg-primary py-1 px-2" style="font-size: 0.72rem;">Siap Diambil</span>
                                @elseif($item->item_status === 'completed')
                                    <span class="badge bg-success py-1 px-2" style="font-size: 0.72rem;">Selesai</span>
                                @elseif($item->item_status === 'cancelled')
                                    <span class="badge bg-secondary text-decoration-line-through py-1 px-2" style="font-size: 0.72rem;">Dibatalkan / Diganti</span>
                                @endif
                            </div>

                            @if($item->problem_reason)
                                <small class="text-danger fw-semibold d-block" style="font-size: 0.72rem;">
                                    Kendala: {{ $item->problem_reason }}
                                </small>
                            @endif

                            <!-- Replace Button (Section 11.4 PRD) -->
                            @if(in_array($item->item_status, ['needs_customer_confirmation', 'replacement_pending']))
                                <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 py-1 fw-semibold shadow-sm" style="font-size: 0.76rem;" onclick="openReplacementModal({{ $item->id }}, '{{ addslashes($item->product_name_snapshot) }}', {{ $item->quantity }}, {{ $item->subtotal }})">
                                    <i class="bi bi-arrow-repeat me-1"></i> Pilih Pengganti
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Total Price Summary -->
        <div class="border-top pt-2.5 mt-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark" style="font-size: 0.88rem;">Total Transaksi:</span>
            <span class="fw-bold fs-5 text-success" id="dispTotalAmount">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span>
        </div>
    </div>

    <!-- Revision History (If any) -->
    @if($order->revisions->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-3 p-3 p-md-3.5 mb-2.5 bg-white">
            <h6 class="fw-bold mb-2.5 text-dark" style="font-size: 0.88rem;">
                <i class="bi bi-clock-history me-1 text-primary"></i> Riwayat Revisi Transaksi
            </h6>
            <div class="d-flex flex-column gap-1.5">
                @foreach($order->revisions as $rev)
                    <div class="p-2.5 rounded-3 bg-light border" style="font-size: 0.75rem;">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $rev->reason }}</strong>
                            <span class="text-muted">{{ $rev->created_at->format('H:i:s') }}</span>
                        </div>
                        <div class="text-muted mt-1">
                            Awal: Rp{{ number_format($rev->old_total, 0, ',', '.') }} → Baru: Rp{{ number_format($rev->new_total, 0, ',', '.') }} 
                            (Selisih: {{ $rev->difference_amount >= 0 ? '+' : '' }}Rp{{ number_format($rev->difference_amount, 0, ',', '.') }})
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Receipt Actions (If Paid) -->
    @if($order->isPaid())
        <div class="card border-0 shadow-sm rounded-3 p-3 p-md-3.5 mb-2.5 bg-white text-center">
            <h6 class="fw-bold mb-1" style="font-size: 0.92rem;">Nota Digital KopiKita</h6>
            <p class="text-muted small mb-2.5" style="font-size: 0.75rem;">Nota resmi telah diterbitkan. Anda dapat mencetak atau mengunduh PDF.</p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                <a href="{{ route('customer.receipt.download', $order->tracking_token) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3 py-1.5">
                    <i class="bi bi-file-earmark-pdf me-1 text-danger"></i> Unduh PDF Nota
                </a>
                <a href="{{ route('customer.receipt.print', $order->tracking_token) }}" target="_blank" class="btn btn-sm btn-brand rounded-pill px-3 py-1.5">
                    <i class="bi bi-printer me-1"></i> Cetak Nota
                </a>
            </div>
        </div>
    @endif

    <!-- Live Status Indicator -->
    <div class="text-center text-muted py-1" style="font-size: 0.72rem;">
        <span class="spinner-grow spinner-grow-sm text-success me-1" role="status" style="width: 0.55rem; height: 0.55rem;"></span>
        Terhubung langsung (Live Event Stream). Status ter-update seketika saat ada perubahan.
    </div>

</div>

<!-- Modal Replacement Item (Section 11.4 PRD) -->
<div class="modal fade" id="replacementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title fw-bold text-danger">
                        <i class="bi bi-arrow-repeat me-1"></i> Pilih Menu Pengganti
                    </h5>
                    <small class="text-muted" id="repOldItemLabel"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <p class="text-muted small mb-3">Pilih produk yang tersedia di bawah ini. Nomor pesanan Anda akan tetap sama.</p>

                <!-- Product Selection -->
                <div class="mb-3">
                    <label class="form-label fw-bold small">Pilih Produk Pengganti <span class="text-danger">*</span></label>
                    <select id="repSelectProduct" class="form-select rounded-3" onchange="onRepProductChange()">
                        <option value="">-- Pilih Minuman Tersedia --</option>
                        @foreach($availableProducts as $prod)
                            <option value="{{ $prod->id }}" data-price="{{ $prod->base_price }}">{{ $prod->name }} — Rp{{ number_format($prod->base_price, 0, ',', '.') }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Variants Container -->
                <div id="repVariantsContainer" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-cup-hot text-primary"></i> Pilih Ukuran Varian</div>
                    <div id="repVariantsList" class="pill-group"></div>
                </div>

                <!-- Options Container -->
                <div id="repOptionsContainer" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-plus-circle text-success"></i> Opsi Tambahan / Topping</div>
                    <div id="repOptionsList" class="pill-group"></div>
                </div>

                <!-- Quantity -->
                <div class="mb-3">
                    <label class="form-label fw-bold small">Jumlah</label>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle" style="width: 32px; height: 32px;" onclick="changeRepQty(-1)">-</button>
                        <span id="repQtyDisplay" class="fw-bold px-2">1</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle" style="width: 32px; height: 32px;" onclick="changeRepQty(1)">+</button>
                    </div>
                </div>

                <!-- Notes -->
                <div class="mb-3">
                    <label for="repNotes" class="form-label fw-bold small">Catatan Pengganti</label>
                    <input type="text" id="repNotes" class="form-control rounded-3" placeholder="Contoh: Less ice / manis sedang">
                </div>

                <!-- Price Difference Calculation Box -->
                <div class="card bg-light border p-3 rounded-3 mt-4">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Subtotal Item Lama:</span>
                        <span class="small fw-semibold" id="repOldSubtotalText">Rp0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Subtotal Item Baru:</span>
                        <span class="small fw-semibold" id="repNewSubtotalText">Rp0</span>
                    </div>
                    <div class="border-top pt-2 d-flex justify-content-between align-items-center">
                        <span class="fw-bold" id="repDiffLabel">Selisih Harga:</span>
                        <span class="fw-bold fs-5" id="repDiffValue">Rp0</span>
                    </div>
                    <small class="text-muted mt-2 d-block" id="repDiffExplainText"></small>
                </div>

                <div id="repAlertBox" class="alert alert-danger mt-3 d-none small rounded-3"></div>
            </div>

            <div class="modal-footer border-top bg-light p-3">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                <button type="button" id="btnConfirmReplacement" class="btn btn-danger rounded-pill px-4 fw-bold" onclick="submitReplacementItem()">
                    Konfirmasi Menu Pengganti
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const trackingToken = '{{ $order->tracking_token }}';
    let isCompletedOrCancelled = {{ in_array($order->status, ['completed', 'cancelled']) ? 'true' : 'false' }};
    let pollingInterval = 5000;
    let currentProblemItemId = null;
    let oldItemSubtotal = 0;
    let repQty = 1;
    let availableProductsData = @json($availableProducts);

    document.addEventListener('DOMContentLoaded', function () {
        initRealtimeStream();
    });

    function formatRupiah(num) {
        return 'Rp' + Number(num).toLocaleString('id-ID');
    }

    function scrollToProblemItem() {
        const elem = document.querySelector('.border-danger');
        if (elem) {
            elem.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function applyOrderUpdate(data) {
        // Update Overall Status Badge
        const overallBadge = document.getElementById('dispOverallStatusBadge');
        if (overallBadge && data.status_label) {
            overallBadge.innerText = data.status_label;
            let badgeClass = 'bg-secondary';
            if (data.status === 'completed') badgeClass = 'bg-success';
            else if (data.status === 'cancelled') badgeClass = 'bg-danger';
            else if (data.status === 'ready') badgeClass = 'bg-primary';
            else if (data.status === 'preparing') badgeClass = 'bg-warning text-dark';
            overallBadge.className = 'badge px-2.5 py-1 tracking-status-pill ' + badgeClass;
        }

        // Update Total Amount
        const totalEl = document.getElementById('dispTotalAmount');
        if (totalEl) totalEl.innerText = formatRupiah(data.total_amount);

        // Update Problematic Alert Banner
        const alertBanner = document.getElementById('problematicAlertBanner');
        if (alertBanner) {
            if (data.has_problematic_items) {
                alertBanner.classList.remove('d-none');
            } else {
                alertBanner.classList.add('d-none');
            }
        }

        // Update Stepper
        updateStepperUI(data);

        if (data.is_completed) {
            isCompletedOrCancelled = true;
            if (eventSourceInstance) {
                eventSourceInstance.close();
            }
        }
    }

    let currentOrderHash = null;

    // Fast, Non-Blocking Live Status Check (Checks ONLY when tab is active, finishes in 1ms)
    async function checkOrderLiveStatus() {
        if (isCompletedOrCancelled || document.hidden) return;

        try {
            const url = `/pesanan/lacak/${trackingToken}/status` + (currentOrderHash ? `?hash=${currentOrderHash}` : '');
            const res = await fetch(url);
            if (!res.ok) return;

            const data = await res.json();
            // If unchanged, server returns changed: false in 1ms -> do nothing!
            if (data.changed === false) {
                return;
            }

            currentOrderHash = data.hash;
            applyOrderUpdate(data);
        } catch (err) {}
    }

    function initRealtimeStream() {
        if (isCompletedOrCancelled) return;

        // Check immediately on load
        checkOrderLiveStatus();

        // Check periodically every 3 seconds ONLY when user is actively on this tab
        const timer = setInterval(() => {
            if (isCompletedOrCancelled) {
                clearInterval(timer);
                return;
            }
            checkOrderLiveStatus();
        }, 3000);

        // Instant check when user switches back to this tab
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                checkOrderLiveStatus();
            }
        });
    }

    function updateStepperUI(data) {
        const isPaid = data.payment_status === 'paid';
        const status = data.status;

        let pct = 10;
        let s1 = 'pending', s2 = 'pending', s3 = 'pending', s4 = 'pending', s5 = 'pending';
        let hIcon = 'bi-credit-card-fill text-warning';
        let hTitle = 'Menunggu Pembayaran';
        let hDesc = 'Silakan selesaikan pembayaran di kasir agar pesanan segera dibuat.';
        let hBg = 'bg-warning-subtle text-dark';

        if (status === 'cancelled') {
            hIcon = 'bi-x-circle-fill text-danger';
            hTitle = 'Pesanan Dibatalkan';
            hDesc = 'Pesanan ini telah dibatalkan.';
            hBg = 'bg-danger-subtle text-dark';
            pct = 0;
        } else if (status === 'completed') {
            s1 = 'done'; s2 = 'done'; s3 = 'done'; s4 = 'done'; s5 = 'done';
            pct = 100;
            hIcon = 'bi-check-circle-fill text-success';
            hTitle = 'Pesanan Selesai';
            hDesc = 'Pesanan Anda telah selesai dan diterima. Terima kasih telah memesan!';
            hBg = 'bg-success-subtle text-dark';
        } else if (status === 'ready') {
            s1 = 'done'; s2 = 'done'; s3 = 'done'; s4 = 'active'; s5 = 'pending';
            pct = 75;
            hIcon = 'bi-bell-fill text-primary';
            hTitle = 'Pesanan Siap Diambil!';
            hDesc = 'Pesanan Anda sudah siap. Silakan ambil di meja/bar penjemputan!';
            hBg = 'bg-primary-subtle text-dark';
        } else if (status === 'preparing') {
            s1 = 'done'; s2 = 'done'; s3 = 'active'; s4 = 'pending'; s5 = 'pending';
            pct = 50;
            hIcon = 'bi-cup-hot-fill text-brand';
            hTitle = 'Sedang Diracik Barista';
            hDesc = 'Barista sedang meracik pesanan minuman Anda dengan sepenuh hati.';
            hBg = 'bg-brand-subtle text-dark';
        } else if (isPaid) {
            s1 = 'done'; s2 = 'active'; s3 = 'pending'; s4 = 'pending'; s5 = 'pending';
            pct = 25;
            hIcon = 'bi-hourglass-split text-secondary';
            hTitle = 'Masuk Antrean Barista';
            hDesc = 'Pembayaran terkonfirmasi. Menunggu giliran peracikan oleh barista.';
            hBg = 'bg-secondary-subtle text-dark';
        } else {
            s1 = 'active';
            pct = 10;
        }

        // Update Progress Bar
        const bar = document.getElementById('progressBarFill');
        if (bar) bar.style.width = pct + '%';

        // Update Hero Banner
        const heroBox = document.getElementById('heroStatusBox');
        const heroIconElem = document.getElementById('heroStatusIcon');
        const heroTitleElem = document.getElementById('heroStatusTitle');
        const heroDescElem = document.getElementById('heroStatusDesc');

        if (heroBox) heroBox.className = 'tracking-hero-status p-3 mb-3 text-center ' + hBg;
        if (heroIconElem) heroIconElem.innerHTML = `<i class="bi ${hIcon}"></i>`;
        if (heroTitleElem) heroTitleElem.innerText = hTitle;
        if (heroDescElem) heroDescElem.innerText = hDesc;

        function setStepNode(num, state, iconClass, labelSub) {
            const node = document.getElementById('stepNode' + num);
            const icon = document.getElementById('stepIcon' + num);
            const text = document.getElementById('stepText' + num);
            if (node) {
                node.className = 'tracking-step ' + state;
            }
            if (icon) {
                icon.innerHTML = `<i class="bi ${iconClass}"></i>`;
            }
            if (text) {
                text.innerText = labelSub;
            }
        }

        setStepNode(1, s1, s1 === 'done' ? 'bi-check-lg' : 'bi-credit-card', isPaid ? 'Lunas' : 'Menunggu');
        setStepNode(2, s2, s2 === 'done' ? 'bi-check-lg' : 'bi-hourglass-split', s2 === 'active' ? 'Giliran' : (s2 === 'done' ? 'Lewat' : 'Tunggu'));
        setStepNode(3, s3, s3 === 'done' ? 'bi-check-lg' : 'bi-cup-hot-fill', s3 === 'active' ? 'Proses' : (s3 === 'done' ? 'Selesai' : 'Tunggu'));
        setStepNode(4, s4, s4 === 'done' ? 'bi-check-lg' : 'bi-bell-fill', s4 === 'active' ? 'Ambil' : (s4 === 'done' ? 'Selesai' : 'Tunggu'));
        setStepNode(5, s5, 'bi-check2-all', status === 'completed' ? 'Diterima' : 'Akhir');
    }

    // Replacement Modal Logic
    function openReplacementModal(itemId, itemName, qty, subtotal) {
        currentProblemItemId = itemId;
        oldItemSubtotal = Number(subtotal);
        repQty = Number(qty);

        document.getElementById('repOldItemLabel').innerText = `Item bermasalah: ${itemName} (${qty}x) — ${formatRupiah(subtotal)}`;
        document.getElementById('repOldSubtotalText').innerText = formatRupiah(subtotal);
        document.getElementById('repQtyDisplay').innerText = repQty;
        document.getElementById('repSelectProduct').value = '';
        document.getElementById('repNotes').value = '';
        document.getElementById('repVariantsContainer').classList.add('d-none');
        document.getElementById('repOptionsContainer').classList.add('d-none');
        document.getElementById('repAlertBox').classList.add('d-none');

        calculateRepTotal();

        const modal = new bootstrap.Modal(document.getElementById('replacementModal'));
        modal.show();
    }

    function onRepProductChange() {
        const prodId = Number(document.getElementById('repSelectProduct').value);
        const product = availableProductsData.find(p => p.id === prodId);

        const varContainer = document.getElementById('repVariantsContainer');
        const varList = document.getElementById('repVariantsList');
        varList.innerHTML = '';

        if (product && product.variants && product.variants.length > 0) {
            varContainer.classList.remove('d-none');
            product.variants.forEach((v, index) => {
                const priceLabel = v.additional_price > 0 ? `<span class="pill-extra">(+${formatRupiah(v.additional_price)})</span>` : '';
                const id = `rep_var_${v.id}`;
                varList.innerHTML += `
                    <div class="pill-item">
                        <input type="radio" class="pill-option-check" name="repVariant" id="${id}" value="${v.id}" data-price="${v.additional_price}" ${index === 0 ? 'checked' : ''} onchange="calculateRepTotal()">
                        <label class="btn-pill-option" for="${id}">
                            <span>${v.name}</span>
                            ${priceLabel}
                        </label>
                    </div>
                `;
            });
        } else {
            varContainer.classList.add('d-none');
        }

        const optContainer = document.getElementById('repOptionsContainer');
        const optList = document.getElementById('repOptionsList');
        optList.innerHTML = '';

        if (product && product.options && product.options.length > 0) {
            optContainer.classList.remove('d-none');
            product.options.forEach(o => {
                const id = `rep_opt_${o.id}`;
                optList.innerHTML += `
                    <div class="pill-item">
                        <input type="checkbox" class="pill-option-check" name="repOption" id="${id}" value="${o.id}" data-price="${o.price}" onchange="calculateRepTotal()">
                        <label class="btn-pill-option" for="${id}">
                            <i class="bi bi-plus-lg me-1 small"></i>
                            <span>${o.name}</span>
                            <span class="pill-extra">+${formatRupiah(o.price)}</span>
                        </label>
                    </div>
                `;
            });
        } else {
            optContainer.classList.add('d-none');
        }

        calculateRepTotal();
    }

    function changeRepQty(delta) {
        repQty = Math.max(1, repQty + delta);
        document.getElementById('repQtyDisplay').innerText = repQty;
        calculateRepTotal();
    }

    function calculateRepTotal() {
        const prodId = Number(document.getElementById('repSelectProduct').value);
        const product = availableProductsData.find(p => p.id === prodId);

        if (!product) {
            document.getElementById('repNewSubtotalText').innerText = 'Rp0';
            document.getElementById('repDiffValue').innerText = 'Rp0';
            document.getElementById('repDiffExplainText').innerText = 'Silakan pilih menu pengganti terlebih dahulu.';
            return;
        }

        let unitPrice = Number(product.base_price);
        const checkedVariant = document.querySelector('input[name="repVariant"]:checked');
        if (checkedVariant) {
            unitPrice += Number(checkedVariant.getAttribute('data-price') || 0);
        }

        const checkedOptions = document.querySelectorAll('input[name="repOption"]:checked');
        checkedOptions.forEach(opt => {
            unitPrice += Number(opt.getAttribute('data-price') || 0);
        });

        const newSubtotal = unitPrice * repQty;
        const diff = newSubtotal - oldItemSubtotal;

        document.getElementById('repNewSubtotalText').innerText = formatRupiah(newSubtotal);

        const diffLabel = document.getElementById('repDiffLabel');
        const diffValue = document.getElementById('repDiffValue');
        const explain = document.getElementById('repDiffExplainText');

        if (diff > 0) {
            diffLabel.innerText = 'Kurang Bayar (Tambahan):';
            diffValue.innerText = '+' + formatRupiah(diff);
            diffValue.className = 'fw-bold fs-5 text-danger';
            explain.innerText = `Menu baru lebih mahal sebesar ${formatRupiah(diff)}. Silakan selesaikan pembayaran selisih di kasir.`;
        } else if (diff < 0) {
            diffLabel.innerText = 'Lebih Bayar (Pengembalian Dana):';
            diffValue.innerText = '-' + formatRupiah(Math.abs(diff));
            diffValue.className = 'fw-bold fs-5 text-success';
            explain.innerText = `Menu baru lebih murah sebesar ${formatRupiah(Math.abs(diff))}. Kasir akan mengembalikan selisih dana kepada Anda.`;
        } else {
            diffLabel.innerText = 'Selisih Harga:';
            diffValue.innerText = 'Rp0 (Sama)';
            diffValue.className = 'fw-bold fs-5 text-primary';
            explain.innerText = 'Harga menu baru sama persis dengan menu sebelumnya. Pesanan langsung masuk antrean.';
        }
    }

    async function submitReplacementItem() {
        const prodId = document.getElementById('repSelectProduct').value;
        const alertBox = document.getElementById('repAlertBox');
        alertBox.classList.add('d-none');

        if (!prodId) {
            alertBox.innerText = 'Silakan pilih produk pengganti.';
            alertBox.classList.remove('d-none');
            return;
        }

        const checkedVariant = document.querySelector('input[name="repVariant"]:checked');
        const checkedOptions = document.querySelectorAll('input[name="repOption"]:checked');

        const variantId = checkedVariant ? Number(checkedVariant.value) : null;
        const optionIds = Array.from(checkedOptions).map(o => Number(o.value));
        const notes = document.getElementById('repNotes').value.trim();

        const btn = document.getElementById('btnConfirmReplacement');
        btn.disabled = true;
        btn.innerText = 'Menyimpan...';

        try {
            const res = await fetch(`/pesanan/lacak/${trackingToken}/items/${currentProblemItemId}/replace`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    product_id: Number(prodId),
                    variant_id: variantId,
                    option_ids: optionIds,
                    quantity: repQty,
                    customer_notes: notes,
                })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal menyimpan menu pengganti.');
            }

            // Reload page so full breakdown and status refresh with new revision
            window.location.reload();
        } catch (err) {
            btn.disabled = false;
            btn.innerText = 'Konfirmasi Menu Pengganti';
            alertBox.innerText = err.message;
            alertBox.classList.remove('d-none');
        }
    }
</script>
@endpush
@endsection
