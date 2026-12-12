@extends('layouts.staff')

@section('title', 'Manajemen Produk — KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0 text-dark">
            <i class="bi bi-box-seam me-1 text-primary"></i> Manajemen Produk & Menu
        </h5>
        <p class="text-muted small mb-0" style="font-size: 0.76rem;">Atur ketersediaan menu, harga dasar, varian ukuran, dan opsi tambahan.</p>
    </div>

    <div class="d-flex gap-1.5">
        <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
            <i class="bi bi-tags me-1"></i> Kelola Kategori
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-brand rounded-pill px-3 shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Tambah Menu Baru
        </a>
    </div>
</div>

<!-- Filters Card -->
<div class="card card-custom p-2.5 px-3 shadow-sm border-0 rounded-3 mb-3">
    <form action="{{ route('admin.products.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-12 col-md-4">
            <input type="text" name="search" class="form-control form-control-sm rounded-pill" placeholder="Cari nama produk..." value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-3">
            <select name="category_id" class="form-select form-select-sm rounded-pill">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <select name="availability" class="form-select form-select-sm rounded-pill">
                <option value="">Semua Ketersediaan</option>
                <option value="available" {{ request('availability') === 'available' ? 'selected' : '' }}>Tersedia (Ready)</option>
                <option value="sold_out" {{ request('availability') === 'sold_out' ? 'selected' : '' }}>Habis Sementara</option>
                <option value="inactive" {{ request('availability') === 'inactive' ? 'selected' : '' }}>Nonaktif (Inactive)</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-dark rounded-pill w-100">
                <i class="bi bi-funnel"></i> Filter
            </button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">Reset</a>
        </div>
    </form>
</div>

<!-- Products Table -->
<div class="card card-custom shadow-sm border-0 rounded-3 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-3">Menu & Kategori</th>
                    <th>Harga Dasar</th>
                    <th>Varian</th>
                    <th>Opsi Tambahan</th>
                    <th>Status Ketersediaan</th>
                    <th class="text-end pe-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $prod)
                    <tr>
                        <td class="ps-3">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-2 bg-light d-flex align-items-center justify-content-center overflow-hidden" style="width: 36px; height: 36px;">
                                    @if($prod->image)
                                        <img src="{{ asset('storage/' . $prod->image) }}" class="w-100 h-100 object-fit-cover" alt="{{ $prod->name }}">
                                    @else
                                        <i class="bi bi-cup-hot fs-5 text-secondary opacity-50"></i>
                                    @endif
                                </div>
                                <div>
                                    <strong class="d-block text-dark" style="font-size: 0.82rem;">{{ $prod->name }}</strong>
                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">{{ $prod->category->name }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="fw-bold text-dark">
                            Rp{{ number_format($prod->base_price, 0, ',', '.') }}
                        </td>
                        <td>
                            @if($prod->variants->isNotEmpty())
                                <span class="badge bg-light text-dark border">{{ $prod->variants->count() }} varian</span>
                                <small class="text-muted d-block" style="font-size: 0.75rem;">
                                    {{ $prod->variants->pluck('name')->join(', ') }}
                                </small>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td>
                            @if($prod->options->isNotEmpty())
                                <span class="badge bg-light text-dark border">{{ $prod->options->count() }} opsi</span>
                                <small class="text-muted d-block" style="font-size: 0.75rem;">
                                    {{ $prod->options->pluck('name')->join(', ') }}
                                </small>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td>
                            <!-- Quick Availability Toggle (Section 10.1 PRD) -->
                            <div class="dropdown">
                                <button class="btn btn-sm rounded-pill dropdown-toggle px-3 fw-semibold
                                    {{ $prod->availability === 'available' ? 'btn-success' : ($prod->availability === 'sold_out' ? 'btn-danger' : 'btn-secondary') }}" 
                                    type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    {{ $prod->availability === 'available' ? 'Tersedia' : ($prod->availability === 'sold_out' ? 'Habis Sementara' : 'Nonaktif') }}
                                </button>
                                <ul class="dropdown-menu shadow-sm">
                                    <li>
                                        <form action="{{ route('admin.products.toggle', $prod->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="availability" value="available">
                                            <button type="submit" class="dropdown-item small text-success fw-semibold">
                                                <i class="bi bi-check-circle me-1"></i> Tandai Tersedia
                                            </button>
                                        </form>
                                    </li>
                                    <li>
                                        <form action="{{ route('admin.products.toggle', $prod->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="availability" value="sold_out">
                                            <button type="submit" class="dropdown-item small text-danger fw-semibold">
                                                <i class="bi bi-slash-circle me-1"></i> Tandai Habis Sementara
                                            </button>
                                        </form>
                                    </li>
                                    <li>
                                        <form action="{{ route('admin.products.toggle', $prod->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="availability" value="inactive">
                                            <button type="submit" class="dropdown-item small text-secondary">
                                                <i class="bi bi-eye-slash me-1"></i> Nonaktifkan (Sembunyikan)
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.products.edit', $prod->id) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3" title="Edit">
                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                </a>
                                <form action="{{ route('admin.products.destroy', $prod->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menonaktifkan/menghapus produk ini?')" class="m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Hapus / Nonaktifkan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada menu produk ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($products->hasPages())
        <div class="card-footer bg-white border-top p-3">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
