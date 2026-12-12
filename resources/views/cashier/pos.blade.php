@extends('layouts.staff')

@section('title', 'Point of Sale (POS) — Kasir KopiKita')

@section('content')
<div class="row g-4">
    <!-- Left Column: Menu Items Selection -->
    <div class="col-12 col-lg-7">
        <div class="card card-custom p-3 shadow-sm border-0 rounded-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Pilih Menu Kopi & Makanan</h5>
                <input type="text" id="posSearch" class="form-control form-control-sm w-50 rounded-pill" placeholder="Cari nama menu..." onkeyup="filterPosProducts()">
            </div>

            <!-- Categories Tabs -->
            <div class="d-flex gap-2 overflow-x-auto pb-2 mb-3 scrollbar-none" style="white-space: nowrap;">
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 py-1 pos-cat-btn active" onclick="filterPosCat('all', this)">Semua</button>
                @foreach($categories as $cat)
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 pos-cat-btn" onclick="filterPosCat({{ $cat->id }}, this)">{{ $cat->name }}</button>
                @endforeach
            </div>

            <!-- Products Grid -->
            <div class="row g-2 overflow-y-auto" style="max-height: 600px;">
                @foreach($categories as $cat)
                    @foreach($cat->products as $p)
                        <div class="col-6 col-md-4 pos-item-col" data-cat="{{ $cat->id }}" data-name="{{ strtolower($p->name) }}" id="pos-col-{{ $p->id }}">
                            <div class="card h-100 border p-2 rounded-3 cursor-pointer hover-shadow position-relative {{ $p->isSoldOut() ? 'opacity-75 bg-light' : '' }}" onclick="{{ $p->isAvailable() ? 'openPosCustomModal(' . $p->id . ')' : '' }}" id="pos-card-{{ $p->id }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span id="pos-badge-{{ $p->id }}" class="badge {{ $p->isSoldOut() ? 'bg-danger' : 'bg-success-subtle text-success' }}" style="font-size: 0.65rem;">
                                        {{ $p->isSoldOut() ? 'Habis' : 'Tersedia' }}
                                    </span>
                                    <button type="button" class="btn btn-link p-0 text-muted" style="font-size: 0.75rem;" title="Ubah status ketersediaan menu" onclick="event.stopPropagation(); quickToggleAvailability({{ $p->id }}, '{{ $p->isSoldOut() ? 'available' : 'sold_out' }}')">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </div>
                                <div class="fw-bold text-dark text-truncate small" title="{{ $p->name }}">{{ $p->name }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $cat->name }}</div>
                                <div class="fw-bold text-success small mt-1">Rp{{ number_format($p->base_price, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>

    <!-- Right Column: Order Cart & Cashier Checkout Form -->
    <div class="col-12 col-lg-5">
        <div class="card card-custom p-4 shadow-sm border-0 rounded-4">
            <h5 class="fw-bold mb-3 text-dark">
                <i class="bi bi-cart3 me-1 text-primary"></i> Rincian Pesanan Kasir
            </h5>

            <!-- Customer & Table -->
            <div class="row g-2 mb-3">
                <div class="col-7">
                    <label class="form-label small fw-semibold">Nama Pelanggan <span class="text-danger">*</span></label>
                    <input type="text" id="posCustomerName" class="form-control form-control-sm rounded-3" placeholder="Contoh: Rian / Meja 3" required>
                </div>
                <div class="col-5">
                    <label class="form-label small fw-semibold">Meja</label>
                    <select id="posTableSelect" class="form-select form-select-sm rounded-3">
                        <option value="">Take-away</option>
                        @foreach($tables as $tbl)
                            <option value="{{ $tbl->id }}">{{ $tbl->table_number }} ({{ $tbl->label }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Cart Items List -->
            <div id="posCartList" class="d-flex flex-column gap-2 mb-3 overflow-y-auto border rounded-3 p-2 bg-light" style="max-height: 250px; min-height: 120px;">
                <p class="text-center text-muted small my-auto">Pilih menu di samping untuk menambahkan item.</p>
            </div>

            <!-- Notes -->
            <div class="mb-3">
                <label for="posNotes" class="form-label small fw-semibold">Catatan Transaksi</label>
                <input type="text" id="posNotes" class="form-control form-control-sm rounded-3" placeholder="Opsional">
            </div>

            <!-- Payment Configuration -->
            <div class="card bg-light border-0 p-3 rounded-3 mb-3">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Metode Pembayaran</label>
                    <div class="d-flex gap-2">
                        <label class="btn btn-outline-dark btn-sm flex-fill active">
                            <input type="radio" name="posPaymentMethod" value="cash" checked onchange="togglePosCashTendered()"> Tunai
                        </label>
                        <label class="btn btn-outline-dark btn-sm flex-fill">
                            <input type="radio" name="posPaymentMethod" value="qris" onchange="togglePosCashTendered()"> QRIS
                        </label>
                        <label class="btn btn-outline-dark btn-sm flex-fill">
                            <input type="radio" name="posPaymentMethod" value="bank_transfer" onchange="togglePosCashTendered()"> Transfer
                        </label>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold">Aksi Pembayaran</label>
                    <div class="d-flex gap-2">
                        <label class="btn btn-outline-success btn-sm flex-fill active">
                            <input type="radio" name="posPaymentAction" value="pay_now" checked> Langsung Lunas (Masuk Antrean)
                        </label>
                        <label class="btn btn-outline-secondary btn-sm flex-fill">
                            <input type="radio" name="posPaymentAction" value="pay_later"> Bayar Nanti (Pending)
                        </label>
                    </div>
                </div>

                <!-- Cash Tendered & Change -->
                <div id="posCashSection">
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Uang Diterima (Rp)</label>
                            <input type="number" id="posCashTendered" class="form-control form-control-sm rounded-3" placeholder="0" onkeyup="calculateChange()">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Kembalian (Rp)</label>
                            <input type="text" id="posCashChange" class="form-control form-control-sm rounded-3 bg-white" readonly value="Rp0">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total -->
            <div class="d-flex justify-content-between align-items-center mb-3 pt-2 border-top">
                <span class="fs-5 fw-bold">Total Tagihan:</span>
                <span class="fs-4 fw-bold text-success" id="posGrandTotal">Rp0</span>
            </div>

            <div id="posAlert" class="alert alert-danger small d-none rounded-3 mb-3"></div>

            <button type="button" id="btnPosSubmit" class="btn btn-brand w-100 py-2 rounded-3 fw-bold shadow-sm" onclick="submitPosOrder()">
                <i class="bi bi-check-circle me-1"></i> Simpan & Proses Pesanan
            </button>
        </div>
    </div>
</div>

<!-- Customize Modal for POS -->
<div class="modal fade" id="posCustomizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom py-2.5 px-3">
                <div>
                    <h6 class="modal-title fw-bold mb-0 text-dark" id="posCustomName" style="font-size: 1rem;">Kustomisasi Menu</h6>
                    <small class="text-muted" style="font-size: 0.75rem;">Pilih preferensi pesanan pelanggan</small>
                </div>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <!-- 1. Variants / Size -->
                <div id="posCustomVariants" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-cup-hot text-primary"></i> 1. Ukuran Gelas</div>
                    <div id="posVariantsList" class="pill-group"></div>
                </div>

                <!-- 2. Temperature -->
                <div id="posCustomTemperature" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-thermometer-half text-danger"></i> 2. Suhu / Penyajian</div>
                    <div id="posTemperatureList" class="pill-group"></div>
                </div>

                <!-- 3. Sugar Levels -->
                <div id="posCustomSugar" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-droplet text-warning"></i> 3. Takaran Gula</div>
                    <div id="posSugarList" class="pill-group"></div>
                </div>

                <!-- 4. Options -->
                <div id="posCustomOptions" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-plus-circle text-success"></i> 4. Opsi Tambahan / Topping</div>
                    <div id="posOptionsList" class="pill-group"></div>
                </div>

                <!-- 5. Notes -->
                <div class="mb-3">
                    <div class="pill-section-title"><i class="bi bi-pencil-square text-secondary"></i> 5. Catatan Pelanggan</div>
                    <input type="text" id="posItemNotes" class="form-control form-control-sm rounded-pill px-3" style="font-size: 0.8rem;" placeholder="Contoh: Kurang manis, tanpa sedotan">
                </div>

                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <span class="fw-bold" style="font-size: 0.82rem;">Jumlah</span>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" onclick="changePosModalQty(-1)">-</button>
                        <span id="posModalQty" class="fw-bold px-2" style="font-size: 0.9rem;">1</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" onclick="changePosModalQty(1)">+</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light p-2.5 px-3">
                <button type="button" class="btn btn-brand w-100 fw-bold rounded-pill py-2" style="font-size: 0.85rem;" onclick="addPosItemToCart()">
                    Tambahkan ke Pesanan
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let posCart = [];
    let currentPosProduct = null;
    let posModalQty = 1;

    function formatRupiah(num) {
        return 'Rp' + Number(num).toLocaleString('id-ID');
    }

    function filterPosCat(catId, btn) {
        document.querySelectorAll('.pos-cat-btn').forEach(b => b.classList.remove('btn-dark', 'active'));
        document.querySelectorAll('.pos-cat-btn').forEach(b => b.classList.add('btn-outline-secondary'));
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-dark', 'active');

        document.querySelectorAll('.pos-item-col').forEach(col => {
            if (catId === 'all' || col.getAttribute('data-cat') == catId) {
                col.classList.remove('d-none');
            } else {
                col.classList.add('d-none');
            }
        });
    }

    function filterPosProducts() {
        const query = document.getElementById('posSearch').value.toLowerCase().trim();
        document.querySelectorAll('.pos-item-col').forEach(col => {
            const name = col.getAttribute('data-name');
            if (name.includes(query)) {
                col.classList.remove('d-none');
            } else {
                col.classList.add('d-none');
            }
        });
    }

    async function openPosCustomModal(prodId) {
        try {
            const res = await fetch(`/api/products/${prodId}`);
            const data = await res.json();
            currentPosProduct = data;
            posModalQty = 1;

            document.getElementById('posCustomName').innerText = data.name;
            document.getElementById('posModalQty').innerText = '1';
            document.getElementById('posItemNotes').value = '';

            // 1. Variants / Size
            const varSec = document.getElementById('posCustomVariants');
            const varList = document.getElementById('posVariantsList');
            varList.innerHTML = '';
            if (data.has_size && data.variants && data.variants.length > 0) {
                varSec.classList.remove('d-none');
                data.variants.forEach((v, idx) => {
                    const priceLabel = v.additional_price > 0 ? `<span class="pill-extra">(+${formatRupiah(v.additional_price)})</span>` : '';
                    const id = `pos_var_${v.id}`;
                    varList.innerHTML += `
                        <div class="pill-item">
                            <input type="radio" class="pill-option-check" name="posVariant" id="${id}" value="${v.id}" data-price="${v.additional_price}" data-name="${v.name}" ${idx === 0 ? 'checked' : ''}>
                            <label class="btn-pill-option" for="${id}">
                                <span>${v.name}</span>
                                ${priceLabel}
                            </label>
                        </div>
                    `;
                });
            } else {
                varSec.classList.add('d-none');
            }

            // 2. Temperature (Dingin / Panas)
            const tempSec = document.getElementById('posCustomTemperature');
            const tempList = document.getElementById('posTemperatureList');
            tempList.innerHTML = '';
            if (data.has_temperature && data.temperatures && data.temperatures.length > 0) {
                tempSec.classList.remove('d-none');
                data.temperatures.forEach((t, idx) => {
                    const id = `pos_temp_${idx}`;
                    const isHot = t.toLowerCase().includes('panas') || t.toLowerCase().includes('hot');
                    const icon = isHot ? '<i class="bi bi-fire text-danger"></i>' : '<i class="bi bi-snow text-info"></i>';
                    tempList.innerHTML += `
                        <div class="pill-item">
                            <input type="radio" class="pill-option-check" name="posTemperature" id="${id}" value="${t}" ${idx === 0 ? 'checked' : ''}>
                            <label class="btn-pill-option" for="${id}">
                                ${icon}
                                <span>${t}</span>
                            </label>
                        </div>
                    `;
                });
            } else {
                tempSec.classList.add('d-none');
            }

            // 3. Sugar Level
            const sugarSec = document.getElementById('posCustomSugar');
            const sugarList = document.getElementById('posSugarList');
            sugarList.innerHTML = '';
            if (data.has_sugar && data.sugar_levels && data.sugar_levels.length > 0) {
                sugarSec.classList.remove('d-none');
                data.sugar_levels.forEach((s, idx) => {
                    const id = `pos_sugar_${idx}`;
                    sugarList.innerHTML += `
                        <div class="pill-item">
                            <input type="radio" class="pill-option-check" name="posSugar" id="${id}" value="${s}" ${idx === 0 ? 'checked' : ''}>
                            <label class="btn-pill-option" for="${id}">
                                <span>${s}</span>
                            </label>
                        </div>
                    `;
                });
            } else {
                sugarSec.classList.add('d-none');
            }

            // 4. Options (Toppings)
            const optSec = document.getElementById('posCustomOptions');
            const optList = document.getElementById('posOptionsList');
            optList.innerHTML = '';
            if (data.has_options && data.options && data.options.length > 0) {
                optSec.classList.remove('d-none');
                data.options.forEach(o => {
                    const id = `pos_opt_${o.id}`;
                    if (o.is_available) {
                        optList.innerHTML += `
                            <div class="pill-item">
                                <input type="checkbox" class="pill-option-check" name="posOption" id="${id}" value="${o.id}" data-price="${o.price}" data-name="${o.name}">
                                <label class="btn-pill-option" for="${id}">
                                    <i class="bi bi-plus-lg me-1 small"></i>
                                    <span>${o.name}</span>
                                    <span class="pill-extra">+${formatRupiah(o.price)}</span>
                                </label>
                            </div>
                        `;
                    } else {
                        optList.innerHTML += `
                            <div class="pill-item">
                                <div class="btn-pill-option disabled" style="opacity: 0.55; cursor: not-allowed; text-decoration: line-through; background-color: #f1f3f5; border-color: #dee2e6;">
                                    <span>${o.name}</span>
                                    <span class="badge bg-secondary ms-1" style="font-size: 0.65rem; text-decoration: none;">Habis</span>
                                </div>
                            </div>
                        `;
                    }
                });
            } else {
                optSec.classList.add('d-none');
            }

            const modal = new bootstrap.Modal(document.getElementById('posCustomizeModal'));
            modal.show();
        } catch (e) {
            alert('Gagal memuat produk: ' + e.message);
        }
    }

    function changePosModalQty(delta) {
        posModalQty = Math.max(1, posModalQty + delta);
        document.getElementById('posModalQty').innerText = posModalQty;
    }

    function addPosItemToCart() {
        if (!currentPosProduct) return;

        const checkedVar = currentPosProduct.has_size ? document.querySelector('input[name="posVariant"]:checked') : null;
        const checkedTemp = currentPosProduct.has_temperature ? document.querySelector('input[name="posTemperature"]:checked') : null;
        const checkedSugar = currentPosProduct.has_sugar ? document.querySelector('input[name="posSugar"]:checked') : null;
        const checkedOpts = currentPosProduct.has_options ? document.querySelectorAll('input[name="posOption"]:checked') : [];

        const varId = checkedVar ? Number(checkedVar.value) : null;
        const varName = checkedVar ? checkedVar.getAttribute('data-name') : null;
        const varPrice = checkedVar ? Number(checkedVar.getAttribute('data-price')) : 0;

        const temperature = checkedTemp ? checkedTemp.value : null;
        const sugarLevel = checkedSugar ? checkedSugar.value : null;

        const optIds = [];
        const optNames = [];
        let optPriceTotal = 0;

        checkedOpts.forEach(o => {
            optIds.push(Number(o.value));
            optNames.push(o.getAttribute('data-name'));
            optPriceTotal += Number(o.getAttribute('data-price'));
        });

        const unitPrice = Number(currentPosProduct.base_price) + varPrice + optPriceTotal;
        const notes = document.getElementById('posItemNotes').value.trim();

        posCart.push({
            product_id: currentPosProduct.id,
            product_name: currentPosProduct.name,
            variant_id: varId,
            variant_name: varName,
            temperature: temperature,
            sugar_level: sugarLevel,
            option_ids: optIds,
            option_names: optNames,
            unit_price: unitPrice,
            quantity: posModalQty,
            subtotal: unitPrice * posModalQty,
            notes: notes,
        });

        updatePosCartUI();
        bootstrap.Modal.getInstance(document.getElementById('posCustomizeModal')).hide();
    }

    function updatePosCartUI() {
        const container = document.getElementById('posCartList');
        const totalEl = document.getElementById('posGrandTotal');
        container.innerHTML = '';

        if (posCart.length === 0) {
            container.innerHTML = '<p class="text-center text-muted small my-auto">Pilih menu di samping untuk menambahkan item.</p>';
            totalEl.innerText = 'Rp0';
            calculateChange();
            return;
        }

        let grandTotal = 0;
        posCart.forEach((item, index) => {
            grandTotal += item.subtotal;
            container.innerHTML += `
                <div class="p-2 border rounded bg-white">
                    <div class="d-flex justify-content-between">
                        <strong>${item.product_name}</strong>
                        <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removePosItem(${index})"><i class="bi bi-x-circle"></i></button>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        ${item.variant_name ? `<span class="badge bg-secondary-subtle text-secondary small">${item.variant_name}</span>` : ''}
                        ${item.temperature ? `<span class="badge bg-info-subtle text-primary small"><i class="bi bi-thermometer-half"></i> ${item.temperature}</span>` : ''}
                        ${item.sugar_level ? `<span class="badge bg-warning-subtle text-dark small"><i class="bi bi-droplet"></i> ${item.sugar_level}</span>` : ''}
                    </div>
                    ${item.option_names.length ? `<div class="small text-muted mt-1">+ ${item.option_names.join(', ')}</div>` : ''}
                    ${item.notes ? `<div class="small text-danger fst-italic mt-1">"${item.notes}"</div>` : ''}
                    <div class="d-flex justify-content-between align-items-center mt-2 small">
                        <span>${formatRupiah(item.unit_price)} × ${item.quantity}</span>
                        <strong>${formatRupiah(item.subtotal)}</strong>
                    </div>
                </div>
            `;
        });

        totalEl.innerText = formatRupiah(grandTotal);
        calculateChange();
    }

    function removePosItem(index) {
        posCart.splice(index, 1);
        updatePosCartUI();
    }

    function togglePosCashTendered() {
        const method = document.querySelector('input[name="posPaymentMethod"]:checked').value;
        const cashSection = document.getElementById('posCashSection');
        if (method === 'cash') {
            cashSection.classList.remove('d-none');
        } else {
            cashSection.classList.add('d-none');
        }
    }

    function calculateChange() {
        const tendered = Number(document.getElementById('posCashTendered').value || 0);
        const grandTotal = posCart.reduce((sum, i) => sum + i.subtotal, 0);
        const change = Math.max(0, tendered - grandTotal);
        document.getElementById('posCashChange').value = formatRupiah(change);
    }

    async function submitPosOrder() {
        const customerName = document.getElementById('posCustomerName').value.trim();
        const tableId = document.getElementById('posTableSelect').value;
        const method = document.querySelector('input[name="posPaymentMethod"]:checked').value;
        const action = document.querySelector('input[name="posPaymentAction"]:checked').value;
        const tendered = document.getElementById('posCashTendered').value;
        const notes = document.getElementById('posNotes').value.trim();
        const alertBox = document.getElementById('posAlert');

        alertBox.classList.add('d-none');

        if (!customerName) {
            alertBox.innerText = 'Nama pelanggan wajib diisi.';
            alertBox.classList.remove('d-none');
            return;
        }

        if (posCart.length === 0) {
            alertBox.innerText = 'Keranjang pesanan masih kosong.';
            alertBox.classList.remove('d-none');
            return;
        }

        const btn = document.getElementById('btnPosSubmit');
        btn.disabled = true;
        btn.innerText = 'Memproses...';

        try {
            const res = await fetch('{{ route("cashier.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    customer_name: customerName,
                    table_id: tableId ? Number(tableId) : null,
                    payment_method: method,
                    payment_action: action,
                    cash_tendered: tendered ? Number(tendered) : null,
                    notes: notes,
                    items: posCart.map(i => ({
                        product_id: i.product_id,
                        variant_id: i.variant_id,
                        temperature: i.temperature || null,
                        sugar_level: i.sugar_level || null,
                        option_ids: i.option_ids,
                        quantity: i.quantity,
                        notes: i.notes
                    }))
                })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal membuat pesanan kasir');
            }

            window.location.href = data.redirect_url;
        } catch (err) {
            btn.disabled = false;
            btn.innerText = 'Simpan & Proses Pesanan';
            alertBox.innerText = err.message;
            alertBox.classList.remove('d-none');
        }
    }

    async function quickToggleAvailability(productId, newStatus) {
        const token = document.querySelector('meta[name="csrf-token"]').content;
        try {
            const res = await fetch(`/kasir/menu/${productId}/toggle-availability`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({ availability: newStatus })
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal mengubah status');
            }
            window.location.reload();
        } catch (err) {
            alert('Gagal mengubah status: ' + err.message);
        }
    }
</script>
@endpush
@endsection
