@extends('layouts.staff')

@section('title', 'Edit Produk: ' . $product->name . ' — KopiKita')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card card-custom p-4 shadow-sm border-0 rounded-4">
            <div class="d-flex align-items-center gap-2 mb-4">
                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary rounded-circle">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <h4 class="fw-bold mb-0">Edit Produk: {{ $product->name }}</h4>
                    <small class="text-muted">Perbarui data produk, harga dasar, serta konfigurasi kustomisasi ukuran, suhu, dan gula.</small>
                </div>
            </div>

            <form action="{{ route('admin.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- Basic Info -->
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3" value="{{ old('name', $product->name) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select rounded-3" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Harga Dasar (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="base_price" class="form-control rounded-3" value="{{ (int)old('base_price', $product->base_price) }}" min="0" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status Ketersediaan <span class="text-danger">*</span></label>
                        <select name="availability" class="form-select rounded-3">
                            <option value="available" {{ old('availability', $product->availability) === 'available' ? 'selected' : '' }}>Tersedia (Ready)</option>
                            <option value="sold_out" {{ old('availability', $product->availability) === 'sold_out' ? 'selected' : '' }}>Habis Sementara</option>
                            <option value="inactive" {{ old('availability', $product->availability) === 'inactive' ? 'selected' : '' }}>Nonaktif (Inactive)</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                    <textarea name="description" class="form-control rounded-3" rows="2">{{ old('description', $product->description) }}</textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Foto Produk</label>
                    @if($product->image)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $product->image) }}" class="rounded-3 border" style="width: 80px; height: 80px; object-fit: cover;">
                        </div>
                    @endif
                    <input type="file" name="image" class="form-control rounded-3" accept="image/*">
                    <small class="text-muted">Kosongkan jika tidak ingin mengubah foto</small>
                </div>

                <hr class="my-4">

                <!-- Customization Toggles Section -->
                <div class="mb-4">
                    <h5 class="fw-bold mb-1 text-dark">
                        <i class="bi bi-sliders me-1 text-primary"></i> Pengaturan Kustomisasi Produk
                    </h5>
                    <p class="text-muted small mb-3">
                        Aktifkan atau nonaktifkan opsi untuk produk ini. Jika opsi dinonaktifkan (seperti suhu/gula untuk makanan), pilihan tersebut tidak akan ditampilkan pada pelanggan sama sekali.
                    </p>

                    <div class="row g-3">
                        <!-- Toggle Size -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasSizeSwitch" name="has_size" value="1" {{ old('has_size', $product->has_size) ? 'checked' : '' }} onchange="toggleSection('sizeSection', this.checked)">
                                    <label class="form-check-label fw-bold" for="hasSizeSwitch">1. Pilihan Ukuran Gelas (Size)</label>
                                </div>
                                <small class="text-muted d-block">Pelanggan dapat memilih ukuran gelas dengan harga varian berbeda.</small>
                            </div>
                        </div>

                        <!-- Toggle Temperature -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasTempSwitch" name="has_temperature" value="1" {{ old('has_temperature', $product->has_temperature) ? 'checked' : '' }} onchange="toggleSection('tempSection', this.checked)">
                                    <label class="form-check-label fw-bold" for="hasTempSwitch">2. Pilihan Suhu (Dingin / Panas)</label>
                                </div>
                                <small class="text-muted d-block">Pelanggan dapat memilih penyajian dingin (Ice) atau panas (Hot).</small>
                            </div>
                        </div>

                        <!-- Toggle Sugar -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasSugarSwitch" name="has_sugar" value="1" {{ old('has_sugar', $product->has_sugar) ? 'checked' : '' }} onchange="toggleSection('sugarSection', this.checked)">
                                    <label class="form-check-label fw-bold" for="hasSugarSwitch">3. Pilihan Takaran Gula (Sugar Level)</label>
                                </div>
                                <small class="text-muted d-block">Pelanggan dapat memilih tingkat gula (Normal, Less, No Sugar).</small>
                            </div>
                        </div>

                        <!-- Toggle Options -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasOptionsSwitch" name="has_options" value="1" {{ old('has_options', $product->has_options) ? 'checked' : '' }} onchange="toggleSection('optionsSection', this.checked)">
                                    <label class="form-check-label fw-bold" for="hasOptionsSwitch">4. Opsi Tambahan (Topping / Add-on)</label>
                                </div>
                                <small class="text-muted d-block">Pelanggan dapat memilih tambahan ekstra shot atau topping.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 1. Detail Size (Variants) Container -->
                <div id="sizeSection" class="p-3 border rounded-3 mb-4 {{ old('has_size', $product->has_size) ? '' : 'd-none' }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <label class="form-label small fw-bold text-uppercase text-dark mb-0">Daftar Ukuran Gelas & Harga Tambahan</label>
                            <small class="text-muted d-block">Misal: Regular (+0), Large (+4000)</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="addVariantRow()">
                            <i class="bi bi-plus"></i> Tambah Ukuran
                        </button>
                    </div>
                    <div id="variantsContainer" class="d-flex flex-column gap-2 mt-2">
                        @forelse($product->variants as $idx => $v)
                            <div class="row g-2 align-items-center variant-row">
                                <div class="col-7">
                                    <input type="text" name="variants[{{ $idx }}][name]" class="form-control form-control-sm rounded-3" value="{{ $v->name }}" placeholder="Nama ukuran" required>
                                </div>
                                <div class="col-4">
                                    <input type="number" name="variants[{{ $idx }}][additional_price]" class="form-control form-control-sm rounded-3" value="{{ (int)$v->additional_price }}" placeholder="Tambahan harga" required>
                                </div>
                                <div class="col-1 text-center">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.variant-row').remove()"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted small my-1">Belum ada varian ukuran yang diatur untuk produk ini.</p>
                        @endforelse
                    </div>
                </div>

                <!-- 2. Detail Temperature Container -->
                <div id="tempSection" class="p-3 border rounded-3 mb-4 {{ old('has_temperature', $product->has_temperature) ? '' : 'd-none' }}">
                    <label class="form-label small fw-bold text-uppercase text-dark mb-1">Opsi Suhu / Penyajian (1 Baris per Opsi)</label>
                    <small class="text-muted d-block mb-2">Admin dapat mengedit atau menambah opsi suhu khusus untuk menu ini.</small>
                    <textarea name="temperatures" class="form-control form-control-sm rounded-3" rows="3" placeholder="Dingin (Ice)&#10;Panas (Hot)">{{ old('temperatures', implode("\n", $product->temperatures_list)) }}</textarea>
                </div>

                <!-- 3. Detail Sugar Levels Container -->
                <div id="sugarSection" class="p-3 border rounded-3 mb-4 {{ old('has_sugar', $product->has_sugar) ? '' : 'd-none' }}">
                    <label class="form-label small fw-bold text-uppercase text-dark mb-1">Opsi Takaran Gula (1 Baris per Opsi)</label>
                    <small class="text-muted d-block mb-2">Admin dapat mengedit atau menambah opsi level gula untuk menu ini.</small>
                    <textarea name="sugar_levels" class="form-control form-control-sm rounded-3" rows="4" placeholder="Normal Sugar (100%)&#10;Less Sugar (50%)&#10;No Sugar (0%)">{{ old('sugar_levels', implode("\n", $product->sugar_levels_list)) }}</textarea>
                </div>

                <!-- 4. Detail Options Container -->
                <div id="optionsSection" class="p-3 border rounded-3 mb-4 {{ old('has_options', $product->has_options) ? '' : 'd-none' }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <label class="form-label small fw-bold text-uppercase text-dark mb-0">Daftar Opsi Tambahan / Topping</label>
                            <small class="text-muted d-block">Topping atau kustomisasi berbayar lainnya</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="addOptionRow()">
                            <i class="bi bi-plus"></i> Tambah Topping
                        </button>
                    </div>
                    <div id="optionsContainer" class="d-flex flex-column gap-2 mt-2">
                        @forelse($product->options as $idx => $o)
                            <div class="row g-2 align-items-center option-row">
                                <div class="col-7">
                                    <input type="text" name="options[{{ $idx }}][name]" class="form-control form-control-sm rounded-3" value="{{ $o->name }}" placeholder="Nama opsi" required>
                                </div>
                                <div class="col-4">
                                    <input type="number" name="options[{{ $idx }}][price]" class="form-control form-control-sm rounded-3" value="{{ (int)$o->price }}" placeholder="Harga opsi" required>
                                </div>
                                <div class="col-1 text-center">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.option-row').remove()"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted small my-1">Belum ada opsi tambahan untuk produk ini.</p>
                        @endforelse
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Batal</a>
                    <button type="submit" class="btn btn-brand rounded-pill px-4 fw-bold shadow-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let varIndex = {{ $product->variants->count() + 10 }};
    let optIndex = {{ $product->options->count() + 10 }};

    function toggleSection(sectionId, isChecked) {
        const el = document.getElementById(sectionId);
        if (isChecked) {
            el.classList.remove('d-none');
        } else {
            el.classList.add('d-none');
        }
    }

    function addVariantRow() {
        const container = document.getElementById('variantsContainer');
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-center variant-row';
        row.innerHTML = `
            <div class="col-7">
                <input type="text" name="variants[${varIndex}][name]" class="form-control form-control-sm rounded-3" placeholder="Nama ukuran">
            </div>
            <div class="col-4">
                <input type="number" name="variants[${varIndex}][additional_price]" class="form-control form-control-sm rounded-3" placeholder="Tambahan harga" value="0">
            </div>
            <div class="col-1 text-center">
                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.variant-row').remove()"><i class="bi bi-trash"></i></button>
            </div>
        `;
        container.appendChild(row);
        varIndex++;
    }

    function addOptionRow() {
        const container = document.getElementById('optionsContainer');
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-center option-row';
        row.innerHTML = `
            <div class="col-7">
                <input type="text" name="options[${optIndex}][name]" class="form-control form-control-sm rounded-3" placeholder="Nama opsi">
            </div>
            <div class="col-4">
                <input type="number" name="options[${optIndex}][price]" class="form-control form-control-sm rounded-3" placeholder="Harga opsi" value="4000">
            </div>
            <div class="col-1 text-center">
                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.option-row').remove()"><i class="bi bi-trash"></i></button>
            </div>
        `;
        container.appendChild(row);
        optIndex++;
    }
</script>
@endpush
@endsection
