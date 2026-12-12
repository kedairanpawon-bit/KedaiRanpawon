@extends('layouts.staff')

@section('title', 'Manajemen Akun Staf — KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0 text-dark">
            <i class="bi bi-people me-1 text-primary"></i> Manajemen Akun Staf
        </h5>
        <p class="text-muted small mb-0" style="font-size: 0.76rem;">Kelola akun dan hak akses staf Admin, Kasir, dan Barista KopiKita.</p>
    </div>

    <button type="button" class="btn btn-sm btn-brand rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="bi bi-person-plus me-1"></i> Tambah Staf Baru
    </button>
</div>

<div class="card card-custom shadow-sm border-0 rounded-3 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-4">Nama Staf</th>
                    <th>Username</th>
                    <th>Peran (Role)</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td class="ps-4">
                            <strong class="d-block text-dark">{{ $user->name }}</strong>
                            <small class="text-muted">ID: #{{ $user->id }}</small>
                        </td>
                        <td>
                            <code class="text-dark bg-light px-2 py-1 rounded">{{ $user->username }}</code>
                        </td>
                        <td>
                            @if($user->role === 'admin')
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">ADMIN</span>
                            @elseif($user->role === 'cashier')
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">KASIR</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">BARISTA</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $user->email ?? '-' }}</td>
                        <td>
                            @if($user->is_active)
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Dinonaktifkan</span>
                            @endif
                        </td>
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3" onclick="openEditUserModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ addslashes($user->username) }}', '{{ addslashes($user->email ?? '') }}', '{{ $user->role }}', {{ $user->is_active ? 1 : 0 }})">
                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                </button>
                                @if($user->id !== Auth::id())
                                    <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus akun staf ini?')" class="m-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada akun staf.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add User -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Tambah Akun Staf Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3" placeholder="Contoh: Rian Barista" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control rounded-3" placeholder="Contoh: rian_barista" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email (Opsional)</label>
                        <input type="email" name="email" class="form-control rounded-3" placeholder="rian@kopikita.id">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control rounded-3" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Peran (Role) <span class="text-danger">*</span></label>
                        <select name="role" class="form-select rounded-3" required>
                            <option value="barista">Barista (Kelola Antrean Minuman)</option>
                            <option value="cashier">Kasir (Kelola Pesanan & Verifikasi Bayar)</option>
                            <option value="admin">Admin (Akses Penuh Seluruh Sistem)</option>
                        </select>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addActiveCheck" checked>
                        <label class="form-check-label small fw-semibold" for="addActiveCheck">Akun Langsung Aktif</label>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4 fw-bold">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form id="editUserForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Edit Akun Staf</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editUserName" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" id="editUserUsername" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="editUserEmail" class="form-control rounded-3">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password Baru (Kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" class="form-control rounded-3" placeholder="Minimal 6 karakter">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Peran (Role) <span class="text-danger">*</span></label>
                        <select name="role" id="editUserRole" class="form-select rounded-3" required>
                            <option value="barista">Barista</option>
                            <option value="cashier">Kasir</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editUserActive">
                        <label class="form-check-label small fw-semibold" for="editUserActive">Status Akun Aktif</label>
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
    function openEditUserModal(id, name, username, email, role, isActive) {
        document.getElementById('editUserName').value = name;
        document.getElementById('editUserUsername').value = username;
        document.getElementById('editUserEmail').value = email;
        document.getElementById('editUserRole').value = role;
        document.getElementById('editUserActive').checked = isActive === 1;
        document.getElementById('editUserForm').action = `/admin/users/${id}`;

        const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
        modal.show();
    }
</script>
@endpush
@endsection
