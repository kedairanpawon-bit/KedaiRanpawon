@extends('layouts.staff')

@section('title', 'Detail Pesanan #' . $order->order_number . ' — Kasir KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('cashier.dashboard') }}" class="btn btn-sm btn-outline-secondary rounded-circle me-1" title="Kembali">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h5 class="fw-bold mb-0 text-dark">Pesanan #{{ $order->order_number }}</h5>
            <span class="badge {{ $order->source === 'qr_meja' ? 'bg-primary' : 'bg-dark' }} px-2 py-0.5" style="font-size: 0.68rem;">
                {{ $order->source === 'qr_meja' ? 'QR Meja' : 'Kasir' }}
            </span>
        </div>
        <small class="text-muted" style="font-size: 0.75rem;">Dibuat pada {{ $order->created_at->format('d M Y, H:i') }} WIB</small>
    </div>

    <div class="d-flex flex-wrap gap-1.5">
        <a href="{{ route('customer.tracking', $order->tracking_token) }}" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-2.5">
            <i class="bi bi-box-arrow-up-right me-1"></i> Tautan Pelacakan
        </a>

        @if($order->isPaid())
            <a href="{{ route('customer.receipt.print', $order->tracking_token) }}" target="_blank" class="btn btn-sm btn-brand rounded-pill px-2.5">
                <i class="bi bi-printer me-1"></i> Cetak Nota
            </a>
            <a href="{{ route('customer.receipt.download', $order->tracking_token) }}" class="btn btn-sm btn-outline-danger rounded-pill px-2.5">
                <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
            </a>
        @endif

        @if(!in_array($order->status, ['completed', 'cancelled']))
            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
                <i class="bi bi-x-circle me-1"></i> Batalkan
            </button>
        @endif
    </div>
</div>

<!-- Problematic Item Alert for Cashier -->
@if($order->hasProblematicItems())
    <div class="alert alert-danger rounded-3 p-2.5 px-3 mb-3 border-2 shadow-sm">
        <div class="d-flex align-items-start gap-2.5">
            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center p-2" style="width: 36px; height: 36px;">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            </div>
            <div>
                <h6 class="fw-bold text-danger mb-0.5" style="font-size: 0.85rem;">Ada Item Bermasalah Pada Pesanan Ini!</h6>
                <p class="mb-1.5 text-muted small" style="font-size: 0.76rem;">Barista melaporkan item tidak dapat dibuat. Pelanggan dapat mengganti via tautan pelacakannya, atau Anda dapat membantu mengganti menu sekarang:</p>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($order->items->whereIn('item_status', ['needs_customer_confirmation', 'replacement_pending']) as $probItem)
                        <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold shadow-sm" onclick="openCashierAssistModal({{ $probItem->id }}, '{{ addslashes($probItem->product_name_snapshot) }}', {{ $probItem->quantity }}, {{ $probItem->subtotal }})">
                            <i class="bi bi-arrow-repeat me-1"></i> Bantu Ganti: {{ $probItem->product_name_snapshot }} ({{ $probItem->quantity }}x)
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif

<div class="row g-4">
    <!-- Left Column: Items Breakdown -->
    <div class="col-12 col-lg-8">
        <div class="card card-custom p-4 shadow-sm border-0 rounded-4 mb-4">
            <h5 class="fw-bold mb-3 text-dark">Rincian Menu Pesanan</h5>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th>Menu</th>
                            <th>Harga Satuan</th>
                            <th class="text-center">Jumlah</th>
                            <th>Subtotal</th>
                            <th>Status Item</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr class="{{ in_array($item->item_status, ['needs_customer_confirmation', 'replacement_pending']) ? 'table-danger' : '' }}">
                                <td>
                                    <strong class="d-block text-dark">{{ $item->product_name_snapshot }}</strong>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @if($item->variant_name_snapshot)
                                            <span class="badge bg-secondary-subtle text-secondary small">{{ $item->variant_name_snapshot }}</span>
                                        @endif
                                        @if($item->temperature_snapshot)
                                            <span class="badge {{ str_contains(strtolower($item->temperature_snapshot), 'panas') || str_contains(strtolower($item->temperature_snapshot), 'hot') ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-primary' }} small">
                                                <i class="bi {{ str_contains(strtolower($item->temperature_snapshot), 'panas') || str_contains(strtolower($item->temperature_snapshot), 'hot') ? 'bi-fire' : 'bi-snow' }} me-1"></i>{{ $item->temperature_snapshot }}
                                            </span>
                                        @endif
                                        @if($item->sugar_snapshot)
                                            <span class="badge bg-warning-subtle text-dark small">
                                                <i class="bi bi-droplet me-1"></i>{{ $item->sugar_snapshot }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($item->options->isNotEmpty())
                                        <div class="small text-muted mt-1">
                                            + {{ $item->options->pluck('option_name_snapshot')->join(', ') }}
                                        </div>
                                    @endif
                                    @if($item->customer_notes)
                                        <div class="small text-danger fst-italic">"{{ $item->customer_notes }}"</div>
                                    @endif
                                    @if($item->problem_reason)
                                        <div class="badge bg-danger mt-1">Alasan: {{ $item->problem_reason }}</div>
                                    @endif
                                </td>
                                <td>Rp{{ number_format($item->unit_price_snapshot, 0, ',', '.') }}</td>
                                <td class="text-center fw-bold">{{ $item->quantity }}</td>
                                <td class="fw-bold text-dark">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge 
                                        {{ $item->item_status === 'completed' ? 'bg-success' : 
                                        ($item->item_status === 'needs_customer_confirmation' ? 'bg-danger' : 
                                        ($item->item_status === 'ready' ? 'bg-primary' : 
                                        ($item->item_status === 'preparing' ? 'bg-warning text-dark' : 'bg-secondary'))) }}">
                                        {{ $item->item_status_label }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @if(in_array($item->item_status, ['needs_customer_confirmation', 'replacement_pending']))
                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" onclick="openCashierAssistModal({{ $item->id }}, '{{ addslashes($item->product_name_snapshot) }}', {{ $item->quantity }}, {{ $item->subtotal }})">
                                            Ganti Menu
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="3" class="fw-bold text-end fs-6">Grand Total:</td>
                            <td colspan="3" class="fw-bold text-success fs-5">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Order Revisions History (Section 13 PRD) -->
        @if($order->revisions->isNotEmpty())
            <div class="card card-custom p-4 shadow-sm border-0 rounded-4 mb-4">
                <h6 class="fw-bold mb-3 text-dark">
                    <i class="bi bi-clock-history me-1 text-primary"></i> Jejak Revisi Pesanan
                </h6>
                <div class="d-flex flex-column gap-2">
                    @foreach($order->revisions as $rev)
                        <div class="p-3 bg-light border rounded-3 small">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $rev->reason }}</strong>
                                <span class="text-muted">{{ $rev->created_at->format('d M H:i:s') }}</span>
                            </div>
                            <div class="text-muted mt-1">
                                Total Lama: Rp{{ number_format($rev->old_total, 0, ',', '.') }} → 
                                Total Baru: Rp{{ number_format($rev->new_total, 0, ',', '.') }} 
                                (Selisih: {{ $rev->difference_amount >= 0 ? '+' : '' }}Rp{{ number_format($rev->difference_amount, 0, ',', '.') }})
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Right Column: Customer Info & Payment Verification Form -->
    <div class="col-12 col-lg-4">
        <!-- Customer Details Card -->
        <div class="card card-custom p-4 shadow-sm border-0 rounded-4 mb-4">
            <h6 class="fw-bold mb-3 text-dark">Informasi Pelanggan</h6>
            <div class="mb-2">
                <small class="text-muted d-block">Nama Pelanggan:</small>
                <strong>{{ $order->customer_name }}</strong>
            </div>
            <div class="mb-2">
                <small class="text-muted d-block">Meja / Lokasi:</small>
                <strong>{{ $order->table_number_snapshot ? 'Meja ' . $order->table_number_snapshot : 'Take-Away / Bawa Pulang' }}</strong>
            </div>
            @if($order->notes)
                <div class="mb-2">
                    <small class="text-muted d-block">Catatan Keseluruhan:</small>
                    <span class="text-dark fst-italic">"{{ $order->notes }}"</span>
                </div>
            @endif
            <div class="mb-0">
                <small class="text-muted d-block">Status Pembuatan:</small>
                <span class="badge bg-secondary fs-6">{{ $order->status_label }}</span>
            </div>
        </div>

        <!-- Payment Verification Card (Section 8 PRD) -->
        <div class="card card-custom p-4 shadow-sm border-0 rounded-4 mb-4 {{ $order->isPaid() ? 'border-success' : 'border-warning' }}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0 text-dark">Status Pembayaran</h6>
                <span class="badge {{ $order->isPaid() ? 'bg-success' : 'bg-warning text-dark' }} px-2 py-1">
                    {{ $order->payment_status_label }}
                </span>
            </div>

            @if(!$order->isPaid() && $order->status !== 'cancelled')
                <div class="alert alert-warning small rounded-3 mb-3">
                    <i class="bi bi-info-circle me-1"></i> Pesanan hanya akan masuk antrean barista setelah Anda memverifikasi pembayaran di bawah ini.
                </div>

                <form action="{{ route('cashier.verify-payment', $order->id) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Metode Pembayaran <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payMethod" class="form-select rounded-3" onchange="toggleCashFields()">
                            <option value="cash">Tunai (Cash)</option>
                            <option value="qris">QRIS</option>
                            <option value="bank_transfer">Transfer Bank</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" class="form-control rounded-3" value="{{ (int)$order->total_amount }}" required>
                    </div>

                    <div id="cashFields" class="mb-3">
                        <label class="form-label small fw-semibold">Uang Tunai Diterima (Rp)</label>
                        <input type="number" name="cash_tendered" id="cashTenderedInput" class="form-control rounded-3" placeholder="0" onkeyup="calcCashChange()">
                        <small class="text-muted d-block mt-1">Kembalian: <strong id="cashChangeOutput" class="text-success">Rp0</strong></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Referensi / Trace (Opsional)</label>
                        <input type="text" name="reference_number" class="form-control rounded-3" placeholder="Contoh: QRIS-9921">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Kasir</label>
                        <input type="text" name="notes" class="form-control rounded-3" placeholder="Catatan opsional">
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2 rounded-3 fw-bold shadow-sm">
                        <i class="bi bi-check-circle me-1"></i> Verifikasi Lunas & Teruskan ke Barista
                    </button>
                </form>
            @else
                @php $pay = $order->latestPayment; @endphp
                <div class="p-3 bg-light rounded-3 small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Metode:</span>
                        <strong>{{ $pay ? $pay->method_label : '-' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Nominal:</span>
                        <strong>Rp{{ number_format($pay ? $pay->amount : $order->total_amount, 0, ',', '.') }}</strong>
                    </div>
                    @if($pay && $pay->cash_tendered)
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Uang Diterima:</span>
                            <span>Rp{{ number_format($pay->cash_tendered, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Kembalian:</span>
                            <span class="text-success fw-bold">Rp{{ number_format($pay->cash_change, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($pay && $pay->verifiedBy)
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Verifikator:</span>
                            <span>{{ $pay->verifiedBy->name }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Waktu Verifikasi:</span>
                            <span>{{ $pay->verified_at ? $pay->verified_at->format('H:i:s') : '-' }}</span>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Cashier Assist Replacement (Section 11.4 PRD) -->
<div class="modal fade" id="cashierAssistModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0">
            <form id="cashierAssistForm" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger">
                        <i class="bi bi-arrow-repeat me-1"></i> Bantuan Kasir: Ganti Menu Habis
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded-3 mb-3">
                        <small class="text-muted d-block">Item Bermasalah:</small>
                        <strong id="assistItemName" class="text-dark fs-6"></strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Pilih Produk Pengganti <span class="text-danger">*</span></label>
                        <select name="product_id" id="assistSelectProduct" class="form-select rounded-3" required onchange="onAssistProductChange()">
                            <option value="">-- Pilih Minuman Tersedia --</option>
                            @foreach($availableProducts as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }} (Rp{{ number_format($prod->base_price, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="assistVariantsContainer" class="mb-3 d-none">
                        <div class="pill-section-title"><i class="bi bi-cup-hot text-primary"></i> Pilih Varian</div>
                        <div id="assistVariantsList" class="pill-group"></div>
                    </div>

                    <div id="assistOptionsContainer" class="mb-3 d-none">
                        <div class="pill-section-title"><i class="bi bi-plus-circle text-success"></i> Opsi Tambahan</div>
                        <div id="assistOptionsList" class="pill-group"></div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label fw-bold small">Jumlah</label>
                            <input type="number" name="quantity" id="assistQtyInput" class="form-control rounded-3" value="1" min="1" onchange="calcAssistDiff()">
                        </div>
                        <div class="col-8">
                            <label class="form-label fw-bold small">Catatan Kasir</label>
                            <input type="text" name="cashier_notes" class="form-control rounded-3" placeholder="Contoh: Disepakati ganti ke Caffe Latte">
                        </div>
                    </div>

                    <div class="card bg-light border p-3 rounded-3">
                        <div class="d-flex justify-content-between">
                            <span class="small text-muted">Subtotal Baru:</span>
                            <strong id="assistNewSubtotalText">Rp0</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-1 pt-1 border-top">
                            <span class="fw-bold">Selisih Transaksi:</span>
                            <span class="fw-bold fs-5" id="assistDiffText">Rp0</span>
                        </div>
                        <small class="text-muted mt-1 d-block" id="assistDiffNote"></small>
                    </div>
                </div>

                <div class="modal-footer border-top bg-light p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                        Simpan Penggantian & Teruskan ke Barista
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Cancel Order -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form action="{{ route('cashier.cancel', $order->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger">Batalkan Pesanan #{{ $order->order_number }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-muted mb-3">Jika pesanan sudah dibayar, pembatalan akan otomatis mencatat kewajiban pengembalian dana (refund) kepada pelanggan.</p>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Alasan Pembatalan <span class="text-danger">*</span></label>
                        <textarea name="cancel_reason" class="form-control rounded-3" rows="3" required placeholder="Contoh: Pelanggan tidak bersedia mengganti menu / darurat"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">Konfirmasi Pembatalan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const orderTotal = {{ (float)$order->total_amount }};
    const availableProducts = @json($availableProducts);
    let assistOldSubtotal = 0;

    function formatRupiah(num) {
        return 'Rp' + Number(num).toLocaleString('id-ID');
    }

    function toggleCashFields() {
        const method = document.getElementById('payMethod').value;
        const cashFields = document.getElementById('cashFields');
        if (method === 'cash') {
            cashFields.classList.remove('d-none');
        } else {
            cashFields.classList.add('d-none');
        }
    }

    function calcCashChange() {
        const tendered = Number(document.getElementById('cashTenderedInput').value || 0);
        const change = Math.max(0, tendered - orderTotal);
        document.getElementById('cashChangeOutput').innerText = formatRupiah(change);
    }

    function openCashierAssistModal(itemId, itemName, qty, subtotal) {
        assistOldSubtotal = Number(subtotal);
        document.getElementById('assistItemName').innerText = `${itemName} (${qty}x) — ${formatRupiah(subtotal)}`;
        document.getElementById('assistQtyInput').value = qty;
        document.getElementById('assistSelectProduct').value = '';
        document.getElementById('assistVariantsContainer').classList.add('d-none');
        document.getElementById('assistOptionsContainer').classList.add('d-none');
        document.getElementById('cashierAssistForm').action = `/kasir/pesanan/{{ $order->id }}/items/${itemId}/ganti-menu`;

        calcAssistDiff();

        const modal = new bootstrap.Modal(document.getElementById('cashierAssistModal'));
        modal.show();
    }

    function onAssistProductChange() {
        const pId = Number(document.getElementById('assistSelectProduct').value);
        const prod = availableProducts.find(p => p.id === pId);

        const vCont = document.getElementById('assistVariantsContainer');
        const vList = document.getElementById('assistVariantsList');
        vList.innerHTML = '';
        if (prod && prod.variants && prod.variants.length > 0) {
            vCont.classList.remove('d-none');
            prod.variants.forEach((v, idx) => {
                const priceLabel = v.additional_price > 0 ? `<span class="pill-extra">(+${formatRupiah(v.additional_price)})</span>` : '';
                const id = `assist_var_${v.id}`;
                vList.innerHTML += `
                    <div class="pill-item">
                        <input type="radio" class="pill-option-check" name="variant_id" id="${id}" value="${v.id}" data-price="${v.additional_price}" ${idx === 0 ? 'checked' : ''} onchange="calcAssistDiff()">
                        <label class="btn-pill-option" for="${id}">
                            <span>${v.name}</span>
                            ${priceLabel}
                        </label>
                    </div>
                `;
            });
        } else {
            vCont.classList.add('d-none');
        }

        const oCont = document.getElementById('assistOptionsContainer');
        const oList = document.getElementById('assistOptionsList');
        oList.innerHTML = '';
        if (prod && prod.options && prod.options.length > 0) {
            oCont.classList.remove('d-none');
            prod.options.forEach(o => {
                const id = `assist_opt_${o.id}`;
                oList.innerHTML += `
                    <div class="pill-item">
                        <input type="checkbox" class="pill-option-check" name="option_ids[]" id="${id}" value="${o.id}" data-price="${o.price}" onchange="calcAssistDiff()">
                        <label class="btn-pill-option" for="${id}">
                            <i class="bi bi-plus-lg me-1 small"></i>
                            <span>${o.name}</span>
                            <span class="pill-extra">+${formatRupiah(o.price)}</span>
                        </label>
                    </div>
                `;
            });
        } else {
            oCont.classList.add('d-none');
        }

        calcAssistDiff();
    }

    function calcAssistDiff() {
        const pId = Number(document.getElementById('assistSelectProduct').value);
        const prod = availableProducts.find(p => p.id === pId);
        const qty = Number(document.getElementById('assistQtyInput').value || 1);

        if (!prod) {
            document.getElementById('assistNewSubtotalText').innerText = 'Rp0';
            document.getElementById('assistDiffText').innerText = 'Rp0';
            document.getElementById('assistDiffNote').innerText = 'Pilih produk baru.';
            return;
        }

        let unit = Number(prod.base_price);
        const checkedV = document.querySelector('input[name="variant_id"]:checked');
        if (checkedV) unit += Number(checkedV.getAttribute('data-price') || 0);

        const checkedO = document.querySelectorAll('input[name="option_ids[]"]:checked');
        checkedO.forEach(o => unit += Number(o.getAttribute('data-price') || 0));

        const newSub = unit * qty;
        const diff = newSub - assistOldSubtotal;

        document.getElementById('assistNewSubtotalText').innerText = formatRupiah(newSub);
        const diffEl = document.getElementById('assistDiffText');
        const noteEl = document.getElementById('assistDiffNote');

        if (diff > 0) {
            diffEl.innerText = '+' + formatRupiah(diff) + ' (Kurang Bayar)';
            diffEl.className = 'fw-bold fs-5 text-danger';
            noteEl.innerText = 'Minta tambahan pembayaran tunai/transfer kepada pelanggan.';
        } else if (diff < 0) {
            diffEl.innerText = '-' + formatRupiah(Math.abs(diff)) + ' (Lebih Bayar)';
            diffEl.className = 'fw-bold fs-5 text-success';
            noteEl.innerText = 'Kembalikan uang selisih secara tunai kepada pelanggan.';
        } else {
            diffEl.innerText = 'Rp0 (Sama)';
            diffEl.className = 'fw-bold fs-5 text-primary';
            noteEl.innerText = 'Harga sama persis, tidak ada selisih uang.';
        }
    }
</script>
@endpush
@endsection
