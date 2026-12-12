<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Staf — KopiKita')</title>
    
    <!-- Instant sidebar state restoration to prevent layout jump -->
    <script>
        (function() {
            if (localStorage.getItem('kopikita_sidebar_collapsed') === 'true') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        })();
    </script>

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
            --brand-bg: #f8f9fa;
            --sidebar-dark: #1b1614;
            --sidebar-border: #2a221f;
            --sidebar-width: 240px;
            --sidebar-collapsed-width: 70px;
            --navbar-height: 56px;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--brand-bg);
            color: #2c2523;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            font-size: 0.825rem;
            line-height: 1.4;
        }

        /* Headings proportional scaling */
        h1, .h1 { font-size: 1.35rem; }
        h2, .h2 { font-size: 1.2rem; }
        h3, .h3 { font-size: 1.05rem; }
        h4, .h4 { font-size: 0.95rem; }
        h5, .h5 { font-size: 0.88rem; }
        h6, .h6 { font-size: 0.82rem; }

        /* Buttons compact & proportional */
        .btn {
            font-size: 0.78rem;
            padding: 0.28rem 0.68rem;
            border-radius: 7px;
            font-weight: 500;
        }
        .btn-sm {
            font-size: 0.72rem;
            padding: 0.18rem 0.5rem;
            border-radius: 6px;
        }
        .btn-lg {
            font-size: 0.85rem;
            padding: 0.4rem 0.9rem;
            border-radius: 8px;
        }

        /* Form Controls */
        .form-control, .form-select {
            font-size: 0.78rem;
            padding: 0.28rem 0.6rem;
            border-radius: 7px;
        }
        .form-control-sm, .form-select-sm {
            font-size: 0.72rem;
            padding: 0.18rem 0.45rem;
            border-radius: 5px;
        }
        .form-label {
            font-size: 0.74rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
        }

        /* Tables compact */
        .table {
            font-size: 0.78rem;
        }
        .table th {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.4px;
            padding: 0.45rem 0.6rem;
        }
        .table td {
            padding: 0.45rem 0.6rem;
        }

        /* Badges compact */
        .badge {
            font-size: 0.68rem;
            font-weight: 600;
            padding: 0.25em 0.5em;
            border-radius: 5px;
        }

        /* Compact Top Navbar */
        .navbar-staff {
            height: var(--navbar-height);
            background-color: #211c1a;
            border-bottom: 1px solid var(--sidebar-border);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
            padding: 0 1rem;
        }

        .btn-brand {
            background-color: var(--brand-primary);
            color: #ffffff;
            border: none;
            font-weight: 600;
        }
        .btn-brand:hover {
            background-color: var(--brand-primary-dark);
            color: #ffffff;
        }

        .badge-role {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
        }

        .card-custom {
            border: 1px solid #e9ecef;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.03);
            background: #ffffff;
        }
        .card-header {
            padding: 0.6rem 0.85rem;
        }
        .card-body {
            padding: 0.85rem;
        }
        .card-footer {
            padding: 0.6rem 0.85rem;
        }

        /* Pill Button Selector Style for Staff & POS */
        .pill-group {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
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
            gap: 0.3rem;
            padding: 0.28rem 0.7rem;
            font-size: 0.76rem;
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
            font-size: 0.68rem;
            color: #7b6f68;
            font-weight: normal;
        }
        .pill-section-title {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #7d726d;
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        /* Collapsible Left Sidebar */
        #sidebar {
            position: fixed;
            top: var(--navbar-height);
            bottom: 0;
            left: 0;
            width: var(--sidebar-width);
            background-color: var(--sidebar-dark);
            border-right: 1px solid var(--sidebar-border);
            z-index: 1025;
            overflow-y: auto;
            overflow-x: hidden;
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Collapsed Sidebar Mode */
        html.sidebar-collapsed #sidebar {
            width: var(--sidebar-collapsed-width);
        }

        /* Main Content Transition */
        main.main-content {
            margin-top: var(--navbar-height);
            margin-left: var(--sidebar-width);
            min-height: calc(100vh - var(--navbar-height));
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 1.5rem 1.25rem;
        }

        html.sidebar-collapsed main.main-content {
            margin-left: var(--sidebar-collapsed-width);
        }

        /* Sidebar Links & Elements */
        .sidebar-heading {
            font-size: 0.62rem;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #8c7c73;
            padding: 13px 16px 4px 16px;
            font-weight: 700;
            white-space: nowrap;
            transition: opacity 0.2s;
        }

        html.sidebar-collapsed .sidebar-heading {
            display: none;
        }

        .sidebar-nav {
            list-style: none;
            padding: 6px 0;
            margin: 0;
        }

        .sidebar-nav-item {
            margin: 2px 8px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 7px 11px;
            color: #b8aba2;
            text-decoration: none;
            border-radius: 9px;
            font-size: 0.81rem;
            font-weight: 500;
            transition: all 0.15s ease;
            position: relative;
            border: 1px solid transparent;
        }

        .sidebar-link:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.06);
            border-color: rgba(255, 255, 255, 0.04);
        }

        .sidebar-link:hover .sidebar-icon {
            color: #f5b98a;
        }

        /* Sleek Modern Active Link */
        .sidebar-link.active {
            color: #ffffff !important;
            background: linear-gradient(90deg, rgba(196, 139, 95, 0.24) 0%, rgba(196, 139, 95, 0.08) 100%);
            border: 1px solid rgba(210, 145, 95, 0.38);
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .sidebar-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 15%;
            bottom: 15%;
            width: 3.5px;
            background: #e09f67;
            border-radius: 0 4px 4px 0;
            box-shadow: 0 0 10px rgba(224, 159, 103, 0.8);
        }

        .sidebar-link.active .sidebar-icon {
            color: #f5b98a !important;
        }

        .sidebar-icon {
            width: 28px;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: #9c8c83;
            transition: color 0.15s ease;
        }

        .sidebar-text {
            margin-left: 9px;
            white-space: nowrap;
            opacity: 1;
            transition: opacity 0.2s ease;
        }

        /* Collapsed specific alignments */
        html.sidebar-collapsed .sidebar-text {
            display: none;
        }

        html.sidebar-collapsed .sidebar-nav-item {
            display: flex;
            justify-content: center;
            margin: 4px 0;
        }

        html.sidebar-collapsed .sidebar-link {
            justify-content: center;
            padding: 0;
            width: 42px;
            height: 42px;
            border-radius: 10px;
        }

        html.sidebar-collapsed .sidebar-link.active {
            background: rgba(196, 139, 95, 0.25);
            border: 1px solid rgba(220, 160, 110, 0.45);
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        html.sidebar-collapsed .sidebar-link.active::before {
            display: none;
        }

        html.sidebar-collapsed .sidebar-icon {
            width: auto;
            font-size: 1.18rem;
        }

        /* Hamburger Toggle Button */
        .sidebar-toggle-btn {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 1.35rem;
            padding: 4px 8px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.15s;
        }

        .sidebar-toggle-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        /* Responsive on mobile */
        @media (max-width: 768px) {
            #sidebar {
                width: var(--sidebar-collapsed-width);
            }
            main.main-content {
                margin-left: var(--sidebar-collapsed-width);
                padding: 1rem 0.75rem;
            }
            .sidebar-text, .sidebar-heading {
                display: none !important;
            }
            .sidebar-link {
                justify-content: center !important;
                padding: 10px 0 !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <!-- Compact Top Navbar -->
    <header class="navbar navbar-staff d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 gap-md-3">
            <!-- Sidebar Hamburger Toggle -->
            <button type="button" class="sidebar-toggle-btn" id="sidebarToggle" title="Buka/Tutup Navigasi Sidebar">
                <i class="bi bi-list"></i>
            </button>

            <!-- Brand Logo -->
            <a class="navbar-brand d-flex align-items-center gap-2 m-0 p-0 text-white text-decoration-none" href="{{ route('home') }}">
                <span class="badge bg-warning text-dark p-1 px-2 rounded-3">
                    <i class="bi bi-cup-hot-fill"></i>
                </span>
                <span class="fw-bold fs-5 tracking-tight">KopiKita</span>
                <span class="badge bg-secondary badge-role d-none d-sm-inline-block">
                    {{ strtoupper(Auth::user()->role) }}
                </span>
            </a>
        </div>

        <div class="d-flex align-items-center gap-2 gap-md-3">
            <!-- Current User Info -->
            <div class="text-light d-none d-md-block text-end" style="font-size: 0.8rem; line-height: 1.2;">
                <span class="d-block fw-semibold">{{ Auth::user()->name }}</span>
                <span class="text-white-50">{{ '@' . Auth::user()->username }}</span>
            </div>

            <!-- Customer Menu Preview Link -->
            <a href="{{ route('customer.menu') }}" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3 py-1" style="font-size: 0.8rem;" title="Buka Tampilan Menu Pelanggan">
                <i class="bi bi-box-arrow-up-right me-1"></i> <span class="d-none d-md-inline">Menu Pelanggan</span>
            </a>

            <!-- Logout Form -->
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3 py-1" style="font-size: 0.8rem;" title="Keluar">
                    <i class="bi bi-box-arrow-right me-1"></i> <span class="d-none d-md-inline">Keluar</span>
                </button>
            </form>
        </div>
    </header>

    <!-- Collapsible Sidebar -->
    <aside id="sidebar" aria-label="Navigasi Menu Staf">
        <ul class="sidebar-nav">
            @if(Auth::user()->role === 'admin')
                <li class="sidebar-heading">Menu Utama</li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" title="Dashboard Admin">
                        <span class="sidebar-icon"><i class="bi bi-speedometer2"></i></span>
                        <span class="sidebar-text">Dashboard</span>
                    </a>
                </li>

                <li class="sidebar-heading">Operasional Kedai</li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('cashier.dashboard') || request()->routeIs('cashier.show') ? 'active' : '' }}" href="{{ route('cashier.dashboard') }}" title="Kasir & Pesanan">
                        <span class="sidebar-icon"><i class="bi bi-receipt"></i></span>
                        <span class="sidebar-text">Kasir & Pesanan</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('cashier.create') ? 'active' : '' }}" href="{{ route('cashier.create') }}" title="POS / Buat Pesanan Baru">
                        <span class="sidebar-icon"><i class="bi bi-cart-plus"></i></span>
                        <span class="sidebar-text">POS Kasir</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('barista.queue') ? 'active' : '' }}" href="{{ route('barista.queue') }}" title="Antrean Barista (KDS)">
                        <span class="sidebar-icon"><i class="bi bi-display"></i></span>
                        <span class="sidebar-text">Antrean Barista</span>
                    </a>
                </li>

                <li class="sidebar-heading">Manajemen Menu</li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}" title="Kelola Produk">
                        <span class="sidebar-icon"><i class="bi bi-box-seam"></i></span>
                        <span class="sidebar-text">Produk</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}" title="Kelola Kategori">
                        <span class="sidebar-icon"><i class="bi bi-tags"></i></span>
                        <span class="sidebar-text">Kategori</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('cashier.menu') ? 'active' : '' }}" href="{{ route('cashier.menu') }}" title="Ketersediaan Menu & Topping">
                        <span class="sidebar-icon"><i class="bi bi-cup-hot"></i></span>
                        <span class="sidebar-text">Ketersediaan Menu</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('admin.tables.*') ? 'active' : '' }}" href="{{ route('admin.tables.index') }}" title="Meja & QR Code">
                        <span class="sidebar-icon"><i class="bi bi-qr-code-scan"></i></span>
                        <span class="sidebar-text">Meja & QR</span>
                    </a>
                </li>

                <li class="sidebar-heading">Laporan & Pengaturan</li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}" title="Laporan Penjualan">
                        <span class="sidebar-icon"><i class="bi bi-file-earmark-bar-graph"></i></span>
                        <span class="sidebar-text">Laporan Penjualan</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" title="Akun Staf">
                        <span class="sidebar-icon"><i class="bi bi-people"></i></span>
                        <span class="sidebar-text">Akun Staf</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}" title="Audit Log">
                        <span class="sidebar-icon"><i class="bi bi-journal-text"></i></span>
                        <span class="sidebar-text">Audit Log</span>
                    </a>
                </li>
            @elseif(Auth::user()->role === 'cashier')
                <li class="sidebar-heading">Operasional Kasir</li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('cashier.dashboard') || request()->routeIs('cashier.show') ? 'active' : '' }}" href="{{ route('cashier.dashboard') }}" title="Daftar Pesanan Kasir">
                        <span class="sidebar-icon"><i class="bi bi-receipt"></i></span>
                        <span class="sidebar-text">Daftar Pesanan</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('cashier.create') ? 'active' : '' }}" href="{{ route('cashier.create') }}" title="POS / Buat Pesanan Baru">
                        <span class="sidebar-icon"><i class="bi bi-cart-plus"></i></span>
                        <span class="sidebar-text">POS / Pesanan Baru</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('cashier.menu') ? 'active' : '' }}" href="{{ route('cashier.menu') }}" title="Ketersediaan Menu (Ubah Status Habis / Tersedia)">
                        <span class="sidebar-icon"><i class="bi bi-cup-hot"></i></span>
                        <span class="sidebar-text">Ketersediaan Menu</span>
                    </a>
                </li>
            @elseif(Auth::user()->role === 'barista')
                <li class="sidebar-heading">Operasional Barista</li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('barista.queue') ? 'active' : '' }}" href="{{ route('barista.queue') }}" title="Antrean Barista (KDS)">
                        <span class="sidebar-icon"><i class="bi bi-display"></i></span>
                        <span class="sidebar-text">Antrean KDS</span>
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a class="sidebar-link {{ request()->routeIs('cashier.menu') ? 'active' : '' }}" href="{{ route('cashier.menu') }}" title="Ketersediaan Menu">
                        <span class="sidebar-icon"><i class="bi bi-cup-hot"></i></span>
                        <span class="sidebar-text">Ketersediaan Menu</span>
                    </a>
                </li>
            @endif
        </ul>
    </aside>

    <!-- Main Content Area -->
    <main class="main-content">
        <div class="container-fluid px-2 px-md-3">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                    <i class="bi bi-x-circle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Sidebar Toggle Script
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.documentElement.classList.toggle('sidebar-collapsed');
            const isCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
            localStorage.setItem('kopikita_sidebar_collapsed', isCollapsed ? 'true' : 'false');
        });
    </script>
    @stack('scripts')
</body>
</html>
