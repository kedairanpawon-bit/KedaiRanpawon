@extends('layouts.staff')

@section('title', 'Tambah Produk Baru — KopiKita')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card card-custom p-4 shadow-sm border-0 rounded-4">
            <div class="d-flex align-items-center gap-2 mb-4">
                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary rounded-circle">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <h4 class="fw-bold mb-0">Tambah Produk Baru</h4>
                    <small class="text-muted">Atur info produk, harga dasar, serta konfigurasi opsi kustomisasi minuman / makanan.</small>
                </div>
            </div>

            <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- Basic Info -->
                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3 @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Contoh: Kopi Susu Aren" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select rounded-3 @error('category_id') is-invalid @enderror" required>
                            <option value="">Pilih Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Harga Dasar (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="base_price" class="form-control rounded-3 @error('base_price') is-invalid @enderror" value="{{ old('base_price', 18000) }}" min="0" required>
                        @error('base_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status Ketersediaan Awal <span class="text-danger">*</span></label>
                        <select name="availability" class="form-select rounded-3">
                            <option value="available" {{ old('availability', 'available') === 'available' ? 'selected' : '' }}>Tersedia (Ready)</option>
                            <option value="sold_out" {{ old('availability') === 'sold_out' ? 'selected' : '' }}>Habis Sementara</option>
                            <option value="inactive" {{ old('availability') === 'inactive' ? 'selected' : '' }}>Nonaktif (Inactive)</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                    <textarea name="description" class="form-control rounded-3" rows="2" placeholder="Komposisi dan cita rasa menu">{{ old('description') }}</textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Foto Produk (Opsional)</label>
                    <input type="file" name="image" class="form-control rounded-3" accept="image/*">
                    <small class="text-muted">Format JPG/PNG/WEBP, maksimal 2MB</small>
                </div>

                <hr class="my-4">

                <!-- Customization Toggles Section -->
                <div class="mb-4">
                    <h5 class="fw-bold mb-1 text-dark">
                        <i class="bi bi-sliders me-1 text-primary"></i> Pengaturan Kustomisasi Produk
                    </h5>
                    <p class="text-muted small mb-3">
                        Aktifkan opsi yang relevan untuk produk ini. Untuk makanan (seperti croissant/snack), Anda dapat menonaktifkan ukuran, suhu, dan gula sehingga yang tampil pada pelanggan hanya produk dasar dan catatan.
                    </p>

                    <div class="row g-3">
                        <!-- Toggle Size -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasSizeSwitch" name="has_size" value="1" {{ old('has_size', '1') ? 'checked' : '' }} onchange="toggleSection('sizeSection', this.checked)">
                                    <label class="form-check-label fw-bold" for="hasSizeSwitch">1. Pilihan Ukuran Gelas (Size)</label>
                                </div>
                                <small class="text-muted d-block">Pelanggan dapat memilih ukuran (Regular, Large, dsb.) dengan perbedaan harga.</small>
                            </div>
                        </div>

                        <!-- Toggle Temperature -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasTempSwitch" name="has_temperature" value="1" {{ old('has_temperature', '1') ? 'checked' : '' }} onchange="toggleSection('tempSection', this.checked)">
                                    <label class="form-check-label fw-bold" for="hasTempSwitch">2. Pilihan Suhu (Dingin / Panas)</label>
                                </div>
                                <small class="text-muted d-block">Pelanggan dapat memilih penyajian minuman dingin (Ice) atau hangat/panas (Hot).</small>
                            </div>
                        </div>

                        <!-- Toggle Sugar -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasSugarSwitch" name="has_sugar" value="1" {{ old('has_sugar', '1') ? 'checked' : '' }} onchange="toggleSection('sugarSection', this.checked)">
                                    <label class="form-check-label fw-bold" for="hasSugarSwitch">3. Pilihan Takaran Gula (Sugar Level)</label>
                                </div>
                                <small class="text-muted d-block">Pelanggan dapat memilih tingkat kemanisan (Normal, Less Sugar, No Sugar).</small>
                            </div>
                        </div>

                        <!-- Toggle Options -->
                        <div class="col-md-6">
                            <div class="p-3 border rounded-3 bg-light h-100">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hasOptionsSwitch" name="has_options" value="1" {{ old('has_options', '1') ? 'checked' : '' }} onchange="toggleSection('optionsSection', this.checked)">
                                    <label class="form-check-label fw-bold" for="hasOptionsSwitch">4. Opsi Tambahan (Topping / Add-on)</label>
                                </div>
                                <small class="text-muted d-block">Pelanggan dapat memilih tambahan berbayar (Extra shot, Jelly, Oat milk, dsb.).</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 1. Detail Size (Variants) Container -->
                <div id="sizeSection" class="p-3 border rounded-3 mb-4 {{ old('has_size', '1') ? '' : 'd-none' }}">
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
                        <div class="row g-2 align-items-center variant-row">
                            <div class="col-7">
                                <input type="text" name="variants[0][name]" class="form-control form-control-sm rounded-3" placeholder="Nama ukuran (misal: Regular)" value="Regular">
                            </div>
                            <div class="col-4">
                                <input type="number" name="variants[0][additional_price]" class="form-control form-control-sm rounded-3" placeholder="Tambahan harga" value="0">
                            </div>
                            <div class="col-1 text-center">
                                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.variant-row').remove()"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                        <div class="row g-2 align-items-center variant-row">
                            <div class="col-7">
                                <input type="text" name="variants[1][name]" class="form-control form-control-sm rounded-3" placeholder="Nama ukuran (misal: Large)" value="Large">
                            </div>
                            <div class="col-4">
                                <input type="number" name="variants[1][additional_price]" class="form-control form-control-sm rounded-3" placeholder="Tambahan harga" value="4000">
                            </div>
                            <div class="col-1 text-center">
                                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.variant-row').remove()"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Detail Temperature Container -->
                <div id="tempSection" class="p-3 border rounded-3 mb-4 {{ old('has_temperature', '1') ? '' : 'd-none' }}">
                    <label class="form-label small fw-bold text-uppercase text-dark mb-1">Opsi Suhu / Penyajian (1 Baris per Opsi)</label>
                    <small class="text-muted d-block mb-2">Admin dapat menambah atau mengubah pilihan suhu. Kosongkan jika ingin memakai standar.</small>
                    <textarea name="temperatures" class="form-control form-control-sm rounded-3" rows="3" placeholder="Dingin (Ice)&#10;Panas (Hot)">{{ old('temperatures', "Dingin (Ice)\nPanas (Hot)") }}</textarea>
                </div>

                <!-- 3. Detail Sugar Levels Container -->
                <div id="sugarSection" class="p-3 border rounded-3 mb-4 {{ old('has_sugar', '1') ? '' : 'd-none' }}">
                    <label class="form-label small fw-bold text-uppercase text-dark mb-1">Opsi Takaran Gula (1 Baris per Opsi)</label>
                    <small class="text-muted d-block mb-2">Admin dapat menyesuaikan level gula yang tersedia untuk minuman ini.</small>
                    <textarea name="sugar_levels" class="form-control form-control-sm rounded-3" rows="4" placeholder="Normal Sugar (100%)&#10;Less Sugar (50%)&#10;No Sugar (0%)">{{ old('sugar_levels', "Normal Sugar (100%)\nLess Sugar (50%)\nNo Sugar (0%)") }}</textarea>
                </div>

                <!-- 4. Detail Options Container -->
                <div id="optionsSection" class="p-3 border rounded-3 mb-4 {{ old('has_options', '1') ? '' : 'd-none' }}">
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
                        <div class="row g-2 align-items-center option-row">
                            <div class="col-7">
                                <input type="text" name="options[0][name]" class="form-control form-control-sm rounded-3" placeholder="Nama opsi (misal: Extra Shot Espresso)">
                            </div>
                            <div class="col-4">
                                <input type="number" name="options[0][price]" class="form-control form-control-sm rounded-3" placeholder="Harga opsi (misal: 4000)" value="4000">
                            </div>
                            <div class="col-1 text-center">
                                <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.option-row').remove()"><i class="bi bi-trash"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Batal</a>
                    <button type="submit" class="btn btn-brand rounded-pill px-4 fw-bold shadow-sm">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let varIndex = 2;
    let optIndex = 1;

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
                <input type="text" name="options[${optIndex}][name]" class="form-control form-control-sm rounded-3" placeholder="Nama opsi (misal: Oat Milk)">
            </div>
            <div class="col-4">
                <input type="number" name="options[${optIndex}][price]" class="form-control form-control-sm rounded-3" placeholder="Harga opsi" value="5000">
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
