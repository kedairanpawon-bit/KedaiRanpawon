@extends('layouts.staff')

@section('title', 'Manajemen Meja & QR Code — KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0 text-dark">
            <i class="bi bi-qr-code-scan me-1 text-primary"></i> Manajemen Meja & QR Code
        </h5>
        <p class="text-muted small mb-0" style="font-size: 0.76rem;">Atur nomor meja kedai kopi, buat dan cetak kartu QR Code untuk pemesanan mandiri pelanggan.</p>
    </div>

    <button type="button" class="btn btn-sm btn-brand rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addTableModal">
        <i class="bi bi-plus-circle me-1"></i> Tambah Meja Baru
    </button>
</div>

<div class="card card-custom shadow-sm border-0 rounded-3 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-3">No. Meja</th>
                    <th>Label / Lokasi</th>
                    <th>Status</th>
                    <th>Total Pesanan</th>
                    <th>Tautan Pemesanan QR</th>
                    <th class="text-end pe-3">Aksi QR & Pengaturan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tables as $tbl)
                    @php $tableOrderUrl = route('customer.menu', ['meja' => $tbl->qr_code_token]); @endphp
                    <tr>
                        <td class="ps-3">
                            <span class="badge bg-dark rounded-circle d-inline-flex align-items-center justify-content-center p-0" style="width: 28px; height: 28px; font-size: 0.72rem;">
                                {{ $tbl->table_number }}
                            </span>
                        </td>
                        <td>
                            <strong class="d-block text-dark">{{ $tbl->label }}</strong>
                            <small class="text-muted">Token: {{ substr($tbl->qr_code_token, 0, 10) }}••••</small>
                        </td>
                        <td>
                            @if($tbl->status === 'active')
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $tbl->orders_count }} pesanan</span>
                        </td>
                        <td>
                            <div class="input-group input-group-sm" style="max-width: 280px;">
                                <input type="text" class="form-control bg-light" value="{{ $tableOrderUrl }}" readonly id="url-{{ $tbl->id }}">
                                <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText('{{ $tableOrderUrl }}'); alert('Tautan meja disalin!')" title="Salin URL">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-1">
                                <!-- Print QR Tent Card (Section 14.3 PRD) -->
                                <a href="{{ route('admin.tables.print-qr', $tbl->id) }}" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3" title="Cetak Kartu QR">
                                    <i class="bi bi-printer me-1"></i> Cetak Kartu
                                </a>

                                <!-- Download SVG (Section 14.3 PRD) -->
                                <a href="{{ route('admin.tables.download-qr', $tbl->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="Unduh SVG QR">
                                    <i class="bi bi-download"></i>
                                </a>

                                <!-- Edit Table Modal -->
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2" onclick="openEditTableModal({{ $tbl->id }}, '{{ addslashes($tbl->table_number) }}', '{{ addslashes($tbl->label) }}', '{{ $tbl->status }}')" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <!-- Regenerate QR Token (Section 14.3 PRD) -->
                                <form action="{{ route('admin.tables.regenerate-qr', $tbl->id) }}" method="POST" onsubmit="return confirm('Regenerasi QR Code Meja {{ $tbl->table_number }}? Tautan lama tidak akan berlaku lagi.')" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-2" title="Ganti Token QR">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada meja yang terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add Table -->
<div class="modal fade" id="addTableModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form action="{{ route('admin.tables.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Tambah Meja Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Meja <span class="text-danger">*</span></label>
                        <input type="text" name="table_number" class="form-control rounded-3" placeholder="Contoh: 09" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Label / Keterangan Lokasi <span class="text-danger">*</span></label>
                        <input type="text" name="label" class="form-control rounded-3" placeholder="Contoh: Meja 09 (Area Balkon Outdoor)" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Status Meja</label>
                        <select name="status" class="form-select rounded-3">
                            <option value="active">Aktif (Dapat Dipesan)</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4 fw-bold">Simpan & Generate QR</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Table -->
<div class="modal fade" id="editTableModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form id="editTableForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Edit Meja</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Meja <span class="text-danger">*</span></label>
                        <input type="text" name="table_number" id="editTableNum" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Label Lokasi <span class="text-danger">*</span></label>
                        <input type="text" name="label" id="editTableLabel" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Status Meja</label>
                        <select name="status" id="editTableStatus" class="form-select rounded-3">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4 fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openEditTableModal(id, num, label, status) {
        document.getElementById('editTableNum').value = num;
        document.getElementById('editTableLabel').value = label;
        document.getElementById('editTableStatus').value = status;
        document.getElementById('editTableForm').action = `/admin/tables/${id}`;

        const modal = new bootstrap.Modal(document.getElementById('editTableModal'));
        modal.show();
    }
</script>
@endpush
@endsection
