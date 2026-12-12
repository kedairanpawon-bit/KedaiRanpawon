@extends('layouts.staff')

@section('title', 'Audit Log Staf — KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0 text-dark">
            <i class="bi bi-journal-text me-1 text-primary"></i> Audit Log Aktivitas Staf
        </h5>
        <p class="text-muted small mb-0" style="font-size: 0.76rem;">Catatan riwayat seluruh aktivitas penting: login, transaksi, verifikasi pembayaran, perubahan status, dan pelaporan kendala.</p>
    </div>
</div>

<!-- Filters Card -->
<div class="card card-custom p-2.5 px-3 shadow-sm border-0 rounded-3 mb-3">
    <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-12 col-md-3">
            <input type="text" name="search" class="form-control form-control-sm rounded-pill" placeholder="Cari no pesanan / ringkasan..." value="{{ request('search') }}">
        </div>
        <div class="col-6 col-md-3">
            <select name="action_type" class="form-select form-select-sm rounded-pill">
                <option value="">Semua Jenis Aksi</option>
                @foreach($actionTypes as $type)
                    <option value="{{ $type }}" {{ request('action_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="user_id" class="form-select form-select-sm rounded-pill">
                <option value="">Semua Staf</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <input type="date" name="date" class="form-control form-control-sm rounded-pill" value="{{ request('date') }}">
        </div>
        <div class="col-6 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-dark rounded-pill w-100">
                <i class="bi bi-funnel"></i> Filter
            </button>
            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">Reset</a>
        </div>
    </form>
</div>

<!-- Logs Table -->
<div class="card card-custom shadow-sm border-0 rounded-3 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th class="ps-4">Waktu</th>
                    <th>Staf Pelaksana</th>
                    <th>Jenis Aksi</th>
                    <th>No. Pesanan</th>
                    <th>Ringkasan Aktivitas</th>
                    <th class="text-end pe-4">IP Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="ps-4 small text-muted text-nowrap">
                            {{ $log->created_at->format('d/m/Y H:i:s') }}
                        </td>
                        <td>
                            @if($log->user)
                                <strong class="d-block text-dark">{{ $log->user->name }}</strong>
                                <span class="badge bg-secondary-subtle text-secondary small">{{ $log->user->role }}</span>
                            @else
                                <span class="badge bg-light text-muted border">Pelanggan / Sistem</span>
                            @endif
                        </td>
                        <td>
                            <code class="text-primary fw-semibold">{{ $log->action_type }}</code>
                        </td>
                        <td>
                            @if($log->order_number)
                                <span class="badge bg-light text-dark border">{{ $log->order_number }}</span>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="small">{{ $log->summary }}</td>
                        <td class="text-end pe-4 small text-muted">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Belum ada catatan log aktivitas yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="card-footer bg-white border-top p-3">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
