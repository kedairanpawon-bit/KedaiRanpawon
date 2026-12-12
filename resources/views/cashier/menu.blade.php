@extends('layouts.staff')

@section('title', 'Ketersediaan Menu — Kasir KopiKita')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">
                    <i class="bi bi-cup-hot-fill text-warning me-2"></i> Ketersediaan Menu Kedai
                </h4>
                <p class="text-muted small mb-0">
                    Kasir dapat memperbarui status ketersediaan menu secara langsung saat stok atau bahan habis.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <input type="text" id="menuSearchInput" class="form-control form-control-sm rounded-pill px-3" style="width: 240px;" placeholder="Cari nama menu..." onkeyup="filterMenuTable()">
            </div>
        </div>

        <div id="availabilityAlert" class="alert alert-success d-none alert-dismissible fade show rounded-3" role="alert">
            <span id="alertMsg"></span>
            <button type="button" class="btn-close" onclick="this.parentElement.classList.add('d-none')"></button>
        </div>

        @foreach($categories as $cat)
            <div class="card card-custom p-3 shadow-sm border-0 rounded-4 mb-4 category-card" data-cat-id="{{ $cat->id }}">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-tag-fill me-2 text-primary"></i> {{ $cat->name }}
                        <span class="badge bg-light text-muted border ms-2">{{ $cat->products->count() }} Item</span>
                    </h6>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Nama Menu</th>
                                <th>Harga Dasar</th>
                                <th>Kustomisasi Aktif</th>
                                <th>Status Menu</th>
                                <th class="text-end" style="width: 180px;">Aksi Cepat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($cat->products as $idx => $p)
                                <tr class="menu-row" data-name="{{ strtolower($p->name) }}" id="product-row-{{ $p->id }}">
                                    <td class="text-muted small">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $p->name }}</div>
                                        @if($p->description)
                                            <small class="text-muted text-truncate d-block" style="max-width: 280px;">{{ $p->description }}</small>
                                        @endif
                                        @if($p->options->isNotEmpty())
                                            <div class="mt-1.5 pt-1 border-top">
                                                <small class="text-muted fw-bold d-block mb-1" style="font-size: 0.68rem;"><i class="bi bi-plus-circle text-success me-1"></i>Status Opsi Topping:</small>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @foreach($p->options as $opt)
                                                        <div class="btn-group btn-group-sm rounded-pill border shadow-xs" id="opt-group-{{ $opt->id }}" style="font-size: 0.68rem;">
                                                            <span class="btn btn-light py-0 px-2 fw-semibold text-dark disabled" style="font-size: 0.68rem; opacity: 1;">
                                                                {{ $opt->name }}
                                                            </span>
                                                            <button type="button" 
                                                                id="btn-opt-avail-{{ $opt->id }}"
                                                                class="btn py-0 px-2 {{ $opt->is_available ? 'btn-success fw-bold' : 'btn-outline-secondary' }}" 
                                                                style="font-size: 0.66rem;"
                                                                onclick="toggleOptionAvailability({{ $opt->id }}, true)">
                                                                Tersedia
                                                            </button>
                                                            <button type="button" 
                                                                id="btn-opt-sold-{{ $opt->id }}"
                                                                class="btn py-0 px-2 {{ !$opt->is_available ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}" 
                                                                style="font-size: 0.66rem;"
                                                                onclick="toggleOptionAvailability({{ $opt->id }}, false)">
                                                                Habis
                                                            </button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="fw-semibold">Rp{{ number_format($p->base_price, 0, ',', '.') }}</td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @if($p->has_size)
                                                <span class="badge bg-secondary-subtle text-secondary small" title="Pilihan Ukuran Gelas Aktif">Ukuran</span>
                                            @endif
                                            @if($p->has_temperature)
                                                <span class="badge bg-info-subtle text-primary small" title="Pilihan Suhu / Dingin & Panas Aktif">Suhu</span>
                                            @endif
                                            @if($p->has_sugar)
                                                <span class="badge bg-warning-subtle text-dark small" title="Pilihan Takaran Gula Aktif">Gula</span>
                                            @endif
                                            @if($p->has_options)
                                                <span class="badge bg-success-subtle text-success small" title="Pilihan Topping / Tambahan Aktif">Topping</span>
                                            @endif
                                            @if(!$p->has_size && !$p->has_temperature && !$p->has_sugar && !$p->has_options)
                                                <span class="text-muted small fst-italic">Tanpa kustomisasi</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span id="status-badge-{{ $p->id }}" class="badge {{ $p->isAvailable() ? 'bg-success' : ($p->isSoldOut() ? 'bg-danger' : 'bg-secondary') }}">
                                            {{ $p->isAvailable() ? 'Tersedia' : ($p->isSoldOut() ? 'Habis Sementara' : 'Nonaktif') }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @if($p->availability !== 'inactive')
                                            <div class="btn-group btn-group-sm rounded-pill shadow-sm" role="group">
                                                <button type="button" 
                                                    id="btn-available-{{ $p->id }}"
                                                    class="btn {{ $p->isAvailable() ? 'btn-success fw-bold' : 'btn-outline-secondary' }}" 
                                                    onclick="toggleAvailability({{ $p->id }}, 'available')">
                                                    <i class="bi bi-check2"></i> Tersedia
                                                </button>
                                                <button type="button" 
                                                    id="btn-sold-out-{{ $p->id }}"
                                                    class="btn {{ $p->isSoldOut() ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}" 
                                                    onclick="toggleAvailability({{ $p->id }}, 'sold_out')">
                                                    <i class="bi bi-x-circle"></i> Habis
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-muted small fst-italic">Dinonaktifkan Admin</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted small py-3">Belum ada produk di kategori ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
    function filterMenuTable() {
        const query = document.getElementById('menuSearchInput').value.toLowerCase().trim();
        document.querySelectorAll('.menu-row').forEach(row => {
            const name = row.getAttribute('data-name');
            if (name.includes(query)) {
                row.classList.remove('d-none');
            } else {
                row.classList.add('d-none');
            }
        });
    }

    async function toggleAvailability(productId, newStatus) {
        const token = document.querySelector('meta[name="csrf-token"]').content;
        const btnAvail = document.getElementById(`btn-available-${productId}`);
        const btnSold = document.getElementById(`btn-sold-out-${productId}`);
        const badge = document.getElementById(`status-badge-${productId}`);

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

            if (newStatus === 'available') {
                btnAvail.className = 'btn btn-success fw-bold';
                btnSold.className = 'btn btn-outline-secondary';
                badge.className = 'badge bg-success';
                badge.innerText = 'Tersedia';
            } else {
                btnAvail.className = 'btn btn-outline-secondary';
                btnSold.className = 'btn btn-danger fw-bold';
                badge.className = 'badge bg-danger';
                badge.innerText = 'Habis Sementara';
            }

            const alertBox = document.getElementById('availabilityAlert');
            const alertMsg = document.getElementById('alertMsg');
            alertMsg.innerText = data.message;
            alertBox.classList.remove('d-none');
            setTimeout(() => alertBox.classList.add('d-none'), 3500);

        } catch (err) {
            alert('Terjadi kesalahan: ' + err.message);
        }
    }

    async function toggleOptionAvailability(optionId, isAvailable) {
        const token = document.querySelector('meta[name="csrf-token"]').content;
        const btnAvail = document.getElementById(`btn-opt-avail-${optionId}`);
        const btnSold = document.getElementById(`btn-opt-sold-${optionId}`);

        try {
            const res = await fetch(`/kasir/menu/options/${optionId}/toggle-availability`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({ is_available: isAvailable })
            });

            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Gagal mengubah status topping');
            }

            if (isAvailable) {
                btnAvail.className = 'btn py-0 px-2 btn-success fw-bold';
                btnSold.className = 'btn py-0 px-2 btn-outline-secondary';
            } else {
                btnAvail.className = 'btn py-0 px-2 btn-outline-secondary';
                btnSold.className = 'btn py-0 px-2 btn-danger fw-bold';
            }

            const alertBox = document.getElementById('availabilityAlert');
            const alertMsg = document.getElementById('alertMsg');
            alertMsg.innerText = data.message;
            alertBox.classList.remove('d-none');
            setTimeout(() => alertBox.classList.add('d-none'), 3500);

        } catch (err) {
            alert('Terjadi kesalahan: ' + err.message);
        }
    }
</script>
@endpush
@endsection
