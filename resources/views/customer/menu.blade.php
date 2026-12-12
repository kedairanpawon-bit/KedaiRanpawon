@extends('layouts.app')

@section('title', 'Menu Pilihan — KopiKita')

@section('content')
<div class="container py-3">

    <!-- Table Identifier Banner -->
    <div class="card border-0 rounded-4 p-3 mb-4 shadow-sm" style="background: linear-gradient(135deg, #5c3826, #3e2417); color: #ffffff;">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; font-size: 1.3rem;">
                    <i class="bi bi-geo-alt-fill text-danger"></i>
                </div>
                <div>
                    @if($currentTable)
                        <span class="badge bg-warning text-dark fw-bold px-2 py-1 mb-1">PESAN DARI MEJA</span>
                        <h5 class="fw-bold mb-0">{{ $currentTable->label }} (Meja {{ $currentTable->table_number }})</h5>
                        <small class="text-white-50">Pesanan akan diantarkan langsung ke meja Anda.</small>
                    @else
                        <span class="badge bg-light text-dark fw-bold px-2 py-1 mb-1">PESANAN TAKE-AWAY / UMUM</span>
                        <h5 class="fw-bold mb-0">Pemesanan Mandiri KopiKita</h5>
                        <small class="text-white-50">Silakan pilih menu dan selesaikan pesanan Anda.</small>
                    @endif
                </div>
            </div>

            @if(!$currentTable && $activeTables->isNotEmpty())
                <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#chooseTableModal">
                    <i class="bi bi-qr-code me-1"></i> Pilih Meja
                </button>
            @endif
        </div>
    </div>

    <!-- Category Pills Tabs (Horizontally Scrollable) -->
    <div class="d-flex gap-2 overflow-x-auto pb-2 mb-4 scrollbar-none" style="white-space: nowrap;">
        <a href="#all" class="btn btn-sm rounded-pill px-3 py-2 fw-semibold btn-brand shadow-sm category-tab active" data-cat="all">
            <i class="bi bi-grid-fill me-1"></i> Semua Menu
        </a>
        @foreach($categories as $cat)
            <a href="#cat-{{ $cat->id }}" class="btn btn-sm btn-light border rounded-pill px-3 py-2 fw-semibold category-tab" data-cat="cat-{{ $cat->id }}">
                {{ $cat->name }}
            </a>
        @endforeach
    </div>

    <!-- Product Grid Grouped by Category -->
    @foreach($categories as $category)
        <div class="category-section mb-5" id="cat-{{ $category->id }}">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-0 text-dark">{{ $category->name }}</h5>
                    @if($category->description)
                        <small class="text-muted">{{ $category->description }}</small>
                    @endif
                </div>
                <span class="badge bg-light text-muted border">{{ $category->products->count() }} Menu</span>
            </div>

            <div class="row g-3">
                @forelse($category->products as $product)
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card card-menu h-100 position-relative d-flex flex-column">
                            <!-- Availability Badge -->
                            @if($product->isSoldOut())
                                <div class="position-absolute top-0 start-0 m-2 z-1">
                                    <span class="badge badge-sold-out shadow-sm px-2 py-1">
                                        <i class="bi bi-exclamation-circle me-1"></i> Habis Sementara
                                    </span>
                                </div>
                            @endif

                            <!-- Product Image / Placeholder -->
                            <div class="bg-light d-flex align-items-center justify-content-center overflow-hidden position-relative" style="height: 150px;">
                                @if($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-100 h-100 object-fit-cover">
                                @else
                                    <div class="text-center text-muted p-3">
                                        <i class="bi bi-cup-hot display-5 text-secondary opacity-50"></i>
                                    </div>
                                @endif
                            </div>

                            <div class="card-body p-3 d-flex flex-column flex-grow-1">
                                <h6 class="fw-bold mb-1 text-truncate" title="{{ $product->name }}">{{ $product->name }}</h6>
                                <p class="text-muted small mb-2 text-truncate-2 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; font-size: 0.8rem;">
                                    {{ $product->description ?? 'Racikan pilihan terbaik dari barista KopiKita.' }}
                                </p>

                                <div class="d-flex justify-content-between align-items-center mt-auto pt-2 border-top">
                                    <div>
                                        <span class="d-block text-muted" style="font-size: 0.75rem;">Mulai dari</span>
                                        <span class="fw-bold text-dark" style="color: var(--brand-primary) !important;">
                                            Rp{{ number_format($product->base_price, 0, ',', '.') }}
                                        </span>
                                    </div>

                                    @if($product->isAvailable())
                                        <button type="button" 
                                                class="btn btn-sm btn-brand rounded-circle d-flex align-items-center justify-content-center shadow-sm" 
                                                style="width: 36px; height: 36px;"
                                                onclick="openCustomizeModal({{ $product->id }})"
                                                title="Pilih Menu">
                                            <i class="bi bi-plus-lg"></i>
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-sm btn-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;" disabled title="Habis">
                                            <i class="bi bi-slash-circle"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-3 text-muted">
                        Belum ada menu di kategori ini.
                    </div>
                @endforelse
            </div>
        </div>
    @endforeach

</div>

<!-- Sticky Bottom Floating Cart Bar -->
<div id="stickyCartBar" class="sticky-cart-bar p-3 d-none">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="position-relative">
                <button type="button" class="btn btn-dark rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;" onclick="openCartModal()">
                    <i class="bi bi-cart3 fs-5"></i>
                </button>
                <span id="cartCountBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">0</span>
            </div>
            <div>
                <small class="text-muted d-block" style="font-size: 0.75rem;">Total Estimasi</small>
                <h6 id="cartTotalText" class="fw-bold mb-0 text-dark">Rp0</h6>
            </div>
        </div>

        <button type="button" class="btn btn-brand rounded-pill px-4 py-2 fw-semibold shadow-sm" onclick="openCartModal()">
            <span>Lihat Pesanan</span> <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</div>

<!-- Modal Customize Product -->
<div class="modal fade" id="customizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom py-2.5 px-3">
                <div>
                    <h6 class="modal-title fw-bold mb-0 text-dark" id="customProductName" style="font-size: 1.05rem;">Kustomisasi Minuman</h6>
                    <small class="text-muted" id="customProductPrice" style="font-size: 0.78rem;">Rp0</small>
                </div>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <p class="text-muted mb-3" id="customProductDesc" style="font-size: 0.78rem; line-height: 1.35;"></p>

                <!-- 1. Variants / Size Container -->
                <div id="variantsSection" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-cup-hot text-primary"></i> 1. Ukuran Gelas</div>
                    <div id="variantsList" class="pill-group"></div>
                </div>

                <!-- 2. Temperature / Suhu Container -->
                <div id="temperatureSection" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-thermometer-half text-danger"></i> 2. Suhu / Penyajian</div>
                    <div id="temperatureList" class="pill-group"></div>
                </div>

                <!-- 3. Sugar Level Container -->
                <div id="sugarSection" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-droplet text-warning"></i> 3. Takaran Gula</div>
                    <div id="sugarList" class="pill-group"></div>
                </div>

                <!-- 4. Options Container -->
                <div id="optionsSection" class="mb-3 d-none">
                    <div class="pill-section-title"><i class="bi bi-plus-circle text-success"></i> 4. Opsi Tambahan / Topping</div>
                    <div id="optionsList" class="pill-group"></div>
                </div>

                <!-- 5. Notes -->
                <div class="mb-3">
                    <div class="pill-section-title"><i class="bi bi-pencil-square text-secondary"></i> 5. Catatan Khusus</div>
                    <input type="text" id="itemNotes" class="form-control form-control-sm rounded-pill px-3" style="font-size: 0.8rem;" placeholder="Contoh: Pisahkan es, sedikit susu, dsb.">
                </div>

                <!-- Quantity -->
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <span class="fw-bold" style="font-size: 0.82rem;">Jumlah</span>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.75rem;" onclick="changeCustomQty(-1)">
                            <i class="bi bi-dash"></i>
                        </button>
                        <span id="customQty" class="fw-bold px-2" style="font-size: 0.9rem;">1</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.75rem;" onclick="changeCustomQty(1)">
                            <i class="bi bi-plus"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top bg-light p-2.5 px-3">
                <button type="button" class="btn btn-brand w-100 py-2 rounded-pill fw-bold d-flex justify-content-between align-items-center" style="font-size: 0.85rem;" onclick="addCustomItemToCart()">
                    <span>Tambah ke Pesanan</span>
                    <span id="customModalTotalPrice">Rp0</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cart & Checkout -->
<div class="modal fade" id="cartModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-bag-check-fill me-2 text-warning"></i> Keranjang Pesanan Anda
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div id="cartItemsContainer" class="d-flex flex-column gap-3 mb-4">
                    <!-- Items rendered dynamically via JS -->
                </div>

                <div class="card bg-light border-0 rounded-3 p-3 mb-4">
                    <h6 class="fw-bold mb-3">Informasi Pemesanan</h6>
                    
                    <div class="mb-3">
                        <label for="checkoutCustomerName" class="form-label small fw-semibold">Nama Pemesan <span class="text-danger">*</span></label>
                        <input type="text" id="checkoutCustomerName" class="form-control rounded-3" placeholder="Masukkan nama Anda (misal: Budi / Meja 2)" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Lokasi / Meja</label>
                        @if($currentTable)
                            <div class="p-2 border rounded-3 bg-white d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <span class="fw-semibold">{{ $currentTable->label }} (Meja {{ $currentTable->table_number }})</span>
                                <input type="hidden" id="checkoutTableToken" value="{{ $currentTable->qr_code_token }}">
                            </div>
                        @else
                            <select id="checkoutTableToken" class="form-select rounded-3">
                                <option value="">Take-away / Bawa Pulang (Tanpa Meja)</option>
                                @foreach($activeTables as $tbl)
                                    <option value="{{ $tbl->qr_code_token }}">{{ $tbl->label }} (Meja {{ $tbl->table_number }})</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Metode Pembayaran</label>
                        <div class="d-flex flex-column gap-2">
                            <label class="border p-2 rounded-3 d-flex align-items-center gap-2 cursor-pointer bg-white">
                                <input type="radio" name="checkoutPaymentMethod" value="qris" checked>
                                <i class="bi bi-qr-code text-primary fs-5"></i>
                                <div>
                                    <span class="d-block fw-semibold">QRIS (Gopay / OVO / Dana / BCA dsb)</span>
                                    <small class="text-muted">Pindai kode QRIS di kasir atau dari layar pesanan</small>
                                </div>
                            </label>
                            <label class="border p-2 rounded-3 d-flex align-items-center gap-2 cursor-pointer bg-white">
                                <input type="radio" name="checkoutPaymentMethod" value="cash">
                                <i class="bi bi-cash-stack text-success fs-5"></i>
                                <div>
                                    <span class="d-block fw-semibold">Tunai (Bayar Langsung ke Kasir)</span>
                                    <small class="text-muted">Lakukan pembayaran tunai ke meja kasir</small>
                                </div>
                            </label>
                            <label class="border p-2 rounded-3 d-flex align-items-center gap-2 cursor-pointer bg-white">
                                <input type="radio" name="checkoutPaymentMethod" value="bank_transfer">
                                <i class="bi bi-bank text-info fs-5"></i>
                                <div>
                                    <span class="d-block fw-semibold">Transfer Bank</span>
                                    <small class="text-muted">Transfer manual ke rekening kedai</small>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="checkoutOrderNotes" class="form-label small fw-semibold">Catatan Pesanan Keseluruhan (Opsional)</label>
                        <input type="text" id="checkoutOrderNotes" class="form-control rounded-3" placeholder="Contoh: Tolong sediakan sedotan ramah lingkungan">
                    </div>
                </div>

                <!-- Price summary -->
                <div class="border-top pt-3 d-flex justify-content-between align-items-center">
                    <span class="fs-5 fw-bold text-dark">Total Pembayaran:</span>
                    <span id="checkoutGrandTotal" class="fs-4 fw-bold text-success">Rp0</span>
                </div>
                <small class="text-muted d-block text-end mt-1">*Harga final dihitung dan diverifikasi otomatis oleh server</small>

                <div id="checkoutAlertBox" class="alert alert-danger mt-3 d-none rounded-3 small"></div>
            </div>

            <div class="modal-footer border-top bg-light p-3">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Tambah Menu Lain</button>
                <button type="button" id="btnSubmitOrder" class="btn btn-brand rounded-pill px-4 fw-bold" onclick="submitCheckout()">
                    <span id="btnSubmitOrderText">Kirim Pesanan Sekarang</span>
                    <span id="btnSubmitOrderSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Choose Table (if user didn't scan QR) -->
<div class="modal fade" id="chooseTableModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Pilih Nomor Meja Anda</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3">Jika Anda duduk di meja, silakan pilih nomor meja Anda agar pesanan diantar dengan tepat:</p>
                <div class="row g-2">
                    @foreach($activeTables as $tbl)
                        <div class="col-6">
                            <a href="{{ route('customer.menu', ['meja' => $tbl->qr_code_token]) }}" class="btn btn-outline-dark w-100 p-2 text-start rounded-3">
                                <span class="d-block fw-bold">{{ $tbl->table_number }}</span>
                                <small class="text-muted">{{ $tbl->label }}</small>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // State
    let cart = JSON.parse(localStorage.getItem('kopikita_cart') || '[]');
    let currentCustomProduct = null;
    let customSelectedQty = 1;

    document.addEventListener('DOMContentLoaded', function () {
        updateCartUI();

        // Category tabs filtering
        const tabs = document.querySelectorAll('.category-tab');
        tabs.forEach(tab => {
            tab.addEventListener('click', function (e) {
                tabs.forEach(t => t.classList.remove('active', 'btn-brand'));
                tabs.forEach(t => t.classList.add('btn-light'));
                this.classList.remove('btn-light');
                this.classList.add('active', 'btn-brand');

                const targetCat = this.getAttribute('data-cat');
                if (targetCat === 'all') {
                    document.querySelectorAll('.category-section').forEach(s => s.classList.remove('d-none'));
                } else {
                    document.querySelectorAll('.category-section').forEach(s => {
                        if (s.id === targetCat) {
                            s.classList.remove('d-none');
                        } else {
                            s.classList.add('d-none');
                        }
                    });
                }
            });
        });
    });

    function formatRupiah(num) {
        return 'Rp' + Number(num).toLocaleString('id-ID');
    }

    async function openCustomizeModal(productId) {
        try {
            const res = await fetch(`/api/products/${productId}`);
            const data = await res.json();

            currentCustomProduct = data;
            customSelectedQty = 1;

            document.getElementById('customProductName').innerText = data.name;
            document.getElementById('customProductPrice').innerText = 'Harga dasar: ' + formatRupiah(data.base_price);
            document.getElementById('customProductDesc').innerText = data.description || '';
            document.getElementById('customQty').innerText = '1';
            document.getElementById('itemNotes').value = '';

            // Render Variants (Size)
            const varSection = document.getElementById('variantsSection');
            const varList = document.getElementById('variantsList');
            varList.innerHTML = '';

            if (data.has_size && data.variants && data.variants.length > 0) {
                varSection.classList.remove('d-none');
                data.variants.forEach((v, index) => {
                    const priceLabel = v.additional_price > 0 ? `<span class="pill-extra">(+${formatRupiah(v.additional_price)})</span>` : '';
                    const id = `custom_var_${v.id}`;
                    varList.innerHTML += `
                        <div class="pill-item">
                            <input type="radio" class="pill-option-check" name="customVariant" id="${id}" value="${v.id}" data-price="${v.additional_price}" data-name="${v.name}" ${index === 0 ? 'checked' : ''} onchange="calculateCustomModalTotal()">
                            <label class="btn-pill-option" for="${id}">
                                <span>${v.name}</span>
                                ${priceLabel}
                            </label>
                        </div>
                    `;
                });
            } else {
                varSection.classList.add('d-none');
            }

            // Render Temperature (Suhu / Dingin & Panas)
            const tempSection = document.getElementById('temperatureSection');
            const tempList = document.getElementById('temperatureList');
            tempList.innerHTML = '';

            if (data.has_temperature && data.temperatures && data.temperatures.length > 0) {
                tempSection.classList.remove('d-none');
                data.temperatures.forEach((t, index) => {
                    const id = `custom_temp_${index}`;
                    const isHot = t.toLowerCase().includes('panas') || t.toLowerCase().includes('hot');
                    const icon = isHot ? '<i class="bi bi-fire text-danger"></i>' : '<i class="bi bi-snow text-info"></i>';
                    tempList.innerHTML += `
                        <div class="pill-item">
                            <input type="radio" class="pill-option-check" name="customTemperature" id="${id}" value="${t}" ${index === 0 ? 'checked' : ''}>
                            <label class="btn-pill-option" for="${id}">
                                ${icon}
                                <span>${t}</span>
                            </label>
                        </div>
                    `;
                });
            } else {
                tempSection.classList.add('d-none');
            }

            // Render Sugar Levels (Takaran Gula)
            const sugarSection = document.getElementById('sugarSection');
            const sugarList = document.getElementById('sugarList');
            sugarList.innerHTML = '';

            if (data.has_sugar && data.sugar_levels && data.sugar_levels.length > 0) {
                sugarSection.classList.remove('d-none');
                data.sugar_levels.forEach((s, index) => {
                    const id = `custom_sugar_${index}`;
                    sugarList.innerHTML += `
                        <div class="pill-item">
                            <input type="radio" class="pill-option-check" name="customSugar" id="${id}" value="${s}" ${index === 0 ? 'checked' : ''}>
                            <label class="btn-pill-option" for="${id}">
                                <span>${s}</span>
                            </label>
                        </div>
                    `;
                });
            } else {
                sugarSection.classList.add('d-none');
            }

            // Render Options (Topping)
            const optSection = document.getElementById('optionsSection');
            const optList = document.getElementById('optionsList');
            optList.innerHTML = '';

            if (data.has_options && data.options && data.options.length > 0) {
                optSection.classList.remove('d-none');
                data.options.forEach(o => {
                    const id = `custom_opt_${o.id}`;
                    if (o.is_available) {
                        optList.innerHTML += `
                            <div class="pill-item">
                                <input type="checkbox" class="pill-option-check" name="customOption" id="${id}" value="${o.id}" data-price="${o.price}" data-name="${o.name}" onchange="calculateCustomModalTotal()">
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
                optSection.classList.add('d-none');
            }

            calculateCustomModalTotal();

            const modal = new bootstrap.Modal(document.getElementById('customizeModal'));
            modal.show();
        } catch (e) {
            alert('Gagal mengambil detail produk: ' + e.message);
        }
    }

    function changeCustomQty(delta) {
        customSelectedQty = Math.max(1, customSelectedQty + delta);
        document.getElementById('customQty').innerText = customSelectedQty;
        calculateCustomModalTotal();
    }

    function calculateCustomModalTotal() {
        if (!currentCustomProduct) return;

        let unitPrice = Number(currentCustomProduct.base_price);

        // Variant (Size)
        if (currentCustomProduct.has_size) {
            const checkedVariant = document.querySelector('input[name="customVariant"]:checked');
            if (checkedVariant) {
                unitPrice += Number(checkedVariant.getAttribute('data-price') || 0);
            }
        }

        // Options (Toppings)
        if (currentCustomProduct.has_options) {
            const checkedOptions = document.querySelectorAll('input[name="customOption"]:checked');
            checkedOptions.forEach(opt => {
                unitPrice += Number(opt.getAttribute('data-price') || 0);
            });
        }

        const total = unitPrice * customSelectedQty;
        document.getElementById('customModalTotalPrice').innerText = formatRupiah(total);
        return { unitPrice, total };
    }

    function addCustomItemToCart() {
        if (!currentCustomProduct) return;

        const checkedVariant = currentCustomProduct.has_size ? document.querySelector('input[name="customVariant"]:checked') : null;
        const checkedTemp = currentCustomProduct.has_temperature ? document.querySelector('input[name="customTemperature"]:checked') : null;
        const checkedSugar = currentCustomProduct.has_sugar ? document.querySelector('input[name="customSugar"]:checked') : null;
        const checkedOptions = currentCustomProduct.has_options ? document.querySelectorAll('input[name="customOption"]:checked') : [];

        const variantId = checkedVariant ? Number(checkedVariant.value) : null;
        const variantName = checkedVariant ? checkedVariant.getAttribute('data-name') : null;
        const variantPrice = checkedVariant ? Number(checkedVariant.getAttribute('data-price')) : 0;

        const temperature = checkedTemp ? checkedTemp.value : null;
        const sugarLevel = checkedSugar ? checkedSugar.value : null;

        const optionIds = [];
        const optionNames = [];
        let optionsPriceTotal = 0;

        checkedOptions.forEach(opt => {
            optionIds.push(Number(opt.value));
            optionNames.push(opt.getAttribute('data-name'));
            optionsPriceTotal += Number(opt.getAttribute('data-price'));
        });

        const unitPrice = Number(currentCustomProduct.base_price) + variantPrice + optionsPriceTotal;
        const notes = document.getElementById('itemNotes').value.trim();

        // Unique item identifier in cart
        const cartItemKey = `${currentCustomProduct.id}_${variantId || '0'}_${temperature || ''}_${sugarLevel || ''}_${optionIds.sort().join('-')}_${notes}`;

        const existingItemIndex = cart.findIndex(i => i.key === cartItemKey);
        if (existingItemIndex > -1) {
            cart[existingItemIndex].quantity += customSelectedQty;
            cart[existingItemIndex].subtotal = cart[existingItemIndex].quantity * cart[existingItemIndex].unit_price;
        } else {
            cart.push({
                key: cartItemKey,
                product_id: currentCustomProduct.id,
                product_name: currentCustomProduct.name,
                variant_id: variantId,
                variant_name: variantName,
                temperature: temperature,
                sugar_level: sugarLevel,
                option_ids: optionIds,
                option_names: optionNames,
                unit_price: unitPrice,
                quantity: customSelectedQty,
                subtotal: unitPrice * customSelectedQty,
                notes: notes,
            });
        }

        localStorage.setItem('kopikita_cart', JSON.stringify(cart));
        updateCartUI();

        bootstrap.Modal.getInstance(document.getElementById('customizeModal')).hide();
    }

    function updateCartUI() {
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        const grandTotal = cart.reduce((sum, item) => sum + item.subtotal, 0);

        const bar = document.getElementById('stickyCartBar');
        const countBadge = document.getElementById('cartCountBadge');
        const totalText = document.getElementById('cartTotalText');

        if (totalItems > 0) {
            bar.classList.remove('d-none');
            countBadge.innerText = totalItems;
            totalText.innerText = formatRupiah(grandTotal);
        } else {
            bar.classList.add('d-none');
        }
    }

    function openCartModal() {
        const container = document.getElementById('cartItemsContainer');
        const grandTotalText = document.getElementById('checkoutGrandTotal');
        container.innerHTML = '';

        if (cart.length === 0) {
            container.innerHTML = '<p class="text-center text-muted py-4">Keranjang Anda masih kosong.</p>';
            grandTotalText.innerText = 'Rp0';
            document.getElementById('btnSubmitOrder').disabled = true;
        } else {
            document.getElementById('btnSubmitOrder').disabled = false;
            let grandTotal = 0;

            cart.forEach((item, index) => {
                grandTotal += item.subtotal;
                const optionsBadges = item.option_names.length > 0 
                    ? `<div class="mt-1">${item.option_names.map(o => `<span class="badge bg-light text-dark border me-1 small">+ ${o}</span>`).join('')}</div>` 
                    : '';
                const noteText = item.notes ? `<div class="small text-muted fst-italic mt-1"><i class="bi bi-pencil-square"></i> "${item.notes}"</div>` : '';

                container.innerHTML += `
                    <div class="card border rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="fw-bold mb-0">${item.product_name}</h6>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    ${item.variant_name ? `<span class="badge bg-secondary-subtle text-secondary small">${item.variant_name}</span>` : ''}
                                    ${item.temperature ? `<span class="badge bg-info-subtle text-primary small"><i class="bi bi-thermometer-half"></i> ${item.temperature}</span>` : ''}
                                    ${item.sugar_level ? `<span class="badge bg-warning-subtle text-dark small"><i class="bi bi-droplet"></i> ${item.sugar_level}</span>` : ''}
                                </div>
                                ${optionsBadges}
                                ${noteText}
                                <div class="mt-2 text-muted small">${formatRupiah(item.unit_price)} × ${item.quantity} = <strong class="text-dark">${formatRupiah(item.subtotal)}</strong></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle" style="width: 28px; height: 28px; padding: 0;" onclick="changeCartItemQty(${index}, -1)">
                                    <i class="bi bi-dash"></i>
                                </button>
                                <span class="fw-bold px-1">${item.quantity}</span>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle" style="width: 28px; height: 28px; padding: 0;" onclick="changeCartItemQty(${index}, 1)">
                                    <i class="bi bi-plus"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="removeCartItem(${index})" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            });

            grandTotalText.innerText = formatRupiah(grandTotal);
        }

        const modal = new bootstrap.Modal(document.getElementById('cartModal'));
        modal.show();
    }

    function changeCartItemQty(index, delta) {
        if (!cart[index]) return;
        cart[index].quantity += delta;
        if (cart[index].quantity <= 0) {
            cart.splice(index, 1);
        } else {
            cart[index].subtotal = cart[index].quantity * cart[index].unit_price;
        }
        localStorage.setItem('kopikita_cart', JSON.stringify(cart));
        updateCartUI();
        openCartModal();
    }

    function removeCartItem(index) {
        if (!cart[index]) return;
        cart.splice(index, 1);
        localStorage.setItem('kopikita_cart', JSON.stringify(cart));
        updateCartUI();
        openCartModal();
    }

    async function submitCheckout() {
        const customerName = document.getElementById('checkoutCustomerName').value.trim();
        const tableToken = document.getElementById('checkoutTableToken').value;
        const paymentMethod = document.querySelector('input[name="checkoutPaymentMethod"]:checked').value;
        const notes = document.getElementById('checkoutOrderNotes').value.trim();
        const alertBox = document.getElementById('checkoutAlertBox');

        alertBox.classList.add('d-none');
        alertBox.innerText = '';

        if (!customerName) {
            alertBox.innerText = 'Silakan isi Nama Pemesan terlebih dahulu.';
            alertBox.classList.remove('d-none');
            document.getElementById('checkoutCustomerName').focus();
            return;
        }

        if (cart.length === 0) {
            alertBox.innerText = 'Keranjang belanja Anda kosong.';
            alertBox.classList.remove('d-none');
            return;
        }

        const btn = document.getElementById('btnSubmitOrder');
        const btnText = document.getElementById('btnSubmitOrderText');
        const spinner = document.getElementById('btnSubmitOrderSpinner');

        btn.disabled = true;
        btnText.innerText = 'Memproses Pesanan...';
        spinner.classList.remove('d-none');

        try {
            const payload = {
                table_token: tableToken,
                customer_name: customerName,
                payment_method: paymentMethod,
                notes: notes,
                items: cart.map(i => ({
                    product_id: i.product_id,
                    variant_id: i.variant_id,
                    temperature: i.temperature,
                    sugar_level: i.sugar_level,
                    option_ids: i.option_ids,
                    quantity: i.quantity,
                    notes: i.notes,
                }))
            };

            const response = await fetch('{{ route("customer.checkout") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Terjadi kesalahan saat memproses pesanan.');
            }

            // Order created successfully! Clear cart & redirect to unique tracking token URL
            localStorage.removeItem('kopikita_cart');
            window.location.href = data.redirect_url;
        } catch (err) {
            btn.disabled = false;
            btnText.innerText = 'Kirim Pesanan Sekarang';
            spinner.classList.add('d-none');
            alertBox.innerText = err.message;
            alertBox.classList.remove('d-none');
        }
    }
</script>
@endpush
@endsection
