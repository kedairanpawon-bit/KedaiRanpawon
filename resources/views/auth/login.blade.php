@extends('layouts.app')

@section('title', 'Login Staf — KopiKita')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="p-4 text-center bg-white border-bottom">
                    <div class="d-inline-flex p-3 rounded-circle mb-3" style="background-color: #f5ebe6; color: var(--brand-primary);">
                        <i class="bi bi-shield-lock-fill fs-2"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Masuk Dashboard Staf</h4>
                    <p class="text-muted small mb-0">Akses khusus Admin, Kasir, dan Barista KopiKita</p>
                </div>

                <div class="card-body p-4 bg-white">
                    <form action="{{ route('login.post') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="username" class="form-label fw-semibold small">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                                <input type="text" 
                                       name="username" 
                                       id="username" 
                                       class="form-control bg-light border-start-0 @error('username') is-invalid @enderror" 
                                       placeholder="Masukkan username" 
                                       value="{{ old('username') }}" 
                                       required 
                                       autofocus>
                            </div>
                            @error('username')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold small">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                                <input type="password" 
                                       name="password" 
                                       id="password" 
                                       class="form-control bg-light border-start-0 @error('password') is-invalid @enderror" 
                                       placeholder="••••••••" 
                                       required>
                            </div>
                            @error('password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-brand w-100 py-2 rounded-3 shadow-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                        </button>
                    </form>

                    <!-- Quick Demo Credentials Helpers -->
                    <div class="mt-4 pt-3 border-top text-center">
                        <p class="small text-muted mb-2 fw-semibold">Klik untuk mengisi akun demo:</p>
                        <div class="d-flex flex-wrap gap-1 justify-content-center">
                            <button type="button" class="btn btn-sm btn-outline-dark rounded-pill py-1 px-2 small" onclick="fillCreds('admin', 'password')">
                                <i class="bi bi-person-gear"></i> Admin
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark rounded-pill py-1 px-2 small" onclick="fillCreds('kasir', 'password')">
                                <i class="bi bi-receipt"></i> Kasir
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark rounded-pill py-1 px-2 small" onclick="fillCreds('barista', 'password')">
                                <i class="bi bi-cup-hot"></i> Barista
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-3">
                <a href="{{ route('customer.menu') }}" class="text-decoration-none small text-muted">
                    <i class="bi bi-arrow-left"></i> Kembali ke Menu Pelanggan
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function fillCreds(u, p) {
        document.getElementById('username').value = u;
        document.getElementById('password').value = p;
    }
</script>
@endpush
@endsection
