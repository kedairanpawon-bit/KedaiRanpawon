<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KopiKita — Pemesanan Kopi')</title>
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --brand-primary: #5c3826;
            --brand-primary-dark: #3e2417;
            --brand-accent: #c48b5f;
            --brand-light: #fdfbf7;
            --brand-surface: #ffffff;
            --brand-border: #ede6df;
            --brand-text: #2c2523;
            --brand-muted: #7d726d;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--brand-light);
            color: var(--brand-text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            -webkit-tap-highlight-color: transparent;
        }

        .navbar-brand {
            font-weight: 800;
            color: var(--brand-primary) !important;
            letter-spacing: -0.5px;
        }

        .btn-brand {
            background-color: var(--brand-primary);
            color: #ffffff;
            border: none;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .btn-brand:hover, .btn-brand:focus {
            background-color: var(--brand-primary-dark);
            color: #ffffff;
        }

        .badge-available {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        .badge-sold-out {
            background-color: #ffebee;
            color: #c62828;
        }

        .card-menu {
            border: 1px solid var(--brand-border);
            border-radius: 16px;
            overflow: hidden;
            background: #ffffff;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .card-menu:hover {
            box-shadow: 0 10px 20px rgba(92, 56, 38, 0.08);
        }

        .sticky-cart-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #ffffff;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.08);
            z-index: 1040;
            border-top: 1px solid var(--brand-border);
        }

        .stepper-item.active .step-counter {
            background-color: var(--brand-primary);
            color: #fff;
        }
        .stepper-item.completed .step-counter {
            background-color: #2e7d32;
            color: #fff;
        }

        /* Pill Button Selector Style */
        .pill-group {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }
        .pill-item {
            display: inline-flex;
        }
        .pill-option-check {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }
        .btn-pill-option {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.32rem 0.8rem;
            font-size: 0.8rem;
            font-weight: 500;
            color: #3f332c;
            background-color: #f7f4f1;
            border: 1.5px solid #e3dbd4;
            border-radius: 50rem;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            user-select: none;
            line-height: 1.25;
            margin-bottom: 0;
        }
        .btn-pill-option:hover {
            background-color: #ece4dc;
            border-color: #cbbcb0;
            color: var(--brand-primary);
        }
        .pill-option-check:checked + .btn-pill-option {
            background-color: var(--brand-primary);
            border-color: var(--brand-primary);
            color: #ffffff !important;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(92, 56, 38, 0.22);
        }
        .pill-option-check:checked + .btn-pill-option .pill-extra {
            color: #f6dbcc !important;
        }
        .pill-option-check:checked + .btn-pill-option i {
            color: #ffffff !important;
        }
        .btn-pill-option .pill-extra {
            font-size: 0.72rem;
            color: #7b6f68;
            font-weight: normal;
        }
        .pill-section-title {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #7d726d;
            margin-bottom: 0.35rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        @media (max-width: 576px) {
            .container {
                padding-left: 16px;
                padding-right: 16px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <!-- Header / Navbar -->
    <nav class="navbar navbar-light bg-white border-bottom sticky-top py-1.5 py-md-2.5">
        <div class="container d-flex justify-content-between align-items-center">
            <a class="navbar-brand d-flex align-items-center gap-1.5 m-0" href="{{ route('customer.menu') }}" style="font-size: 1.05rem;">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 text-white" style="background-color: var(--brand-primary); width: 28px; height: 28px; font-size: 0.85rem;">
                    <i class="bi bi-cup-hot-fill"></i>
                </span>
                <span class="fw-bold tracking-tight">KopiKita</span>
            </a>

            <div class="d-flex align-items-center gap-1.5">
                @if(session('customer_table_token'))
                    <span class="badge bg-light text-dark border px-2 py-1 d-flex align-items-center gap-1" style="font-size: 0.72rem;">
                        <i class="bi bi-geo-alt-fill text-danger"></i> <span class="d-none d-sm-inline">Meja Aktif</span><span class="d-inline d-sm-none">Meja</span>
                    </span>
                @endif
                <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-0.5" style="font-size: 0.72rem;" title="Login Staf">
                    <i class="bi bi-person-fill me-0.5"></i> Staf
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="flex-grow-1">
        @if(session('success'))
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="container mt-3">
                <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-top py-4 mt-5 text-center text-muted" style="font-size: 0.85rem; padding-bottom: 90px;">
        <div class="container">
            <p class="mb-1 fw-bold text-dark">KopiKita — Satu Cita Rasa Kopi Pilihan</p>
            <p class="mb-0 text-secondary">Pesan mudah dari meja Anda tanpa antre. Cepat, nikmat, dan transparan.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
