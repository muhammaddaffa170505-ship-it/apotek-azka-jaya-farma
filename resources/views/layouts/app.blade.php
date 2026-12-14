<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Apotek Azka Jaya Farma') }}</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons 1.11.3 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Azka Jaya Farma Clean Enterprise Theme -->
    <link rel="stylesheet" href="{{ asset('css/azka-theme.css') }}">

    @stack('styles')
</head>
<body>
    <script>
        (function () {
            try {
                if (window.innerWidth >= 992 && localStorage.getItem('azka_sidebar_collapsed') === '1') {
                    document.body.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    <!-- Overlay untuk Layar Mobile / Tablet -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- SIDEBAR NAVIGASI HIJAU MINT -->
    <aside class="azka-sidebar" id="azkaSidebar" aria-label="Navigasi Utama">
        <!-- Brand Header Apotek -->
        <div class="azka-sidebar-brand">
            <a href="{{ route('dashboard') }}" class="azka-brand-link" title="Apotek Azka Jaya Farma">
                <div class="azka-brand-icon">
                    <i class="bi bi-capsule-pill"></i>
                </div>
                <div class="azka-brand-text">
                    <div class="azka-brand-title">Apotek Azka</div>
                    <div class="azka-brand-subtitle">Jaya Farma</div>
                </div>
            </a>
        </div>

        <!-- Daftar Menu Navigasi -->
        <div class="azka-sidebar-scroll">
            <nav class="nav flex-column">
                <!-- MENU UTAMA -->
                <div class="azka-nav-section">Menu Utama</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="Dashboard">
                    <i class="bi bi-grid"></i>
                    <span>Dashboard</span>
                </a>

                <!-- 1. MANAJEMEN APOTEK -->
                <div class="azka-nav-section">Operasional Apotek</div>
                <a href="{{ route('obat.index') }}" class="nav-link {{ request()->routeIs('obat.*') ? 'active' : '' }}" title="Data Obat">
                    <i class="bi bi-capsule"></i>
                    <span>Data Obat</span>
                </a>
                <a href="{{ route('penerimaan.index') }}" class="nav-link {{ request()->routeIs('penerimaan.*', 'pemasok.*') ? 'active' : '' }}" title="Penerimaan Obat">
                    <i class="bi bi-box-arrow-in-down"></i>
                    <span>Penerimaan Obat</span>
                </a>
                <a href="{{ route('penjualan.create') }}" class="nav-link {{ request()->routeIs('penjualan.create') ? 'active' : '' }}" title="Kasir Penjualan">
                    <i class="bi bi-cart-plus"></i>
                    <span>Kasir Penjualan</span>
                </a>
                <a href="{{ route('penjualan.index') }}" class="nav-link {{ request()->routeIs('penjualan.index', 'penjualan.show') ? 'active' : '' }}" title="Riwayat Penjualan">
                    <i class="bi bi-receipt"></i>
                    <span>Riwayat Penjualan</span>
                </a>

                <!-- 2. MANAJEMEN STOK OBAT -->
                <div class="azka-nav-section">Manajemen Stok</div>
                <a href="{{ route('stok.monitoring') }}" class="nav-link {{ request()->routeIs('stok.monitoring') ? 'active' : '' }}" title="Monitoring Stok & FEFO">
                    <i class="bi bi-layers"></i>
                    <span>Monitoring Stok &amp; FEFO</span>
                </a>
                <a href="{{ route('stok.opname') }}" class="nav-link {{ request()->routeIs('stok.opname*') ? 'active' : '' }}" title="Penyesuaian Stok (Opname)">
                    <i class="bi bi-clipboard2-check"></i>
                    <span>Penyesuaian Stok</span>
                </a>

                <!-- 3. LAPORAN & PENGATURAN (Khusus Pemilik) -->
                @if((auth()->user()->role ?? '') === 'pemilik')
                    <div class="azka-nav-section">Laporan Keuangan</div>
                    <a href="{{ route('laporan.keuangan') }}" class="nav-link {{ request()->routeIs('laporan.keuangan*') ? 'active' : '' }}" title="Laporan Keuangan">
                        <i class="bi bi-cash-stack"></i>
                        <span>Laporan Keuangan</span>
                    </a>

                    <div class="azka-nav-section">Pengaturan Sistem</div>
                    <a href="{{ route('pengguna.index') }}" class="nav-link {{ request()->routeIs('pengguna.*') ? 'active' : '' }}" title="Manajemen Pengguna">
                        <i class="bi bi-people"></i>
                        <span>Manajemen Pengguna</span>
                    </a>
                    <a href="{{ route('aktivitas.index') }}" class="nav-link {{ request()->routeIs('aktivitas.*') ? 'active' : '' }}" title="Riwayat Aktivitas">
                        <i class="bi bi-shield-check"></i>
                        <span>Riwayat Aktivitas</span>
                    </a>
                @endif
            </nav>
        </div>

        <!-- Footer Sidebar: Indikator Role -->
        <div class="azka-sidebar-footer" title="Role Aktif: {{ (auth()->user()->role ?? '') === 'pemilik' ? 'Pemilik Apotek' : 'Admin / Kasir' }}">
            <div class="azka-sidebar-role-pill">
                <span class="azka-sidebar-role-dot"></span>
                <div class="azka-brand-text azka-sidebar-footer-text text-truncate">
                    <div class="fw-bold" style="font-size: 0.74rem; line-height: 1.2;">
                        {{ (auth()->user()->role ?? '') === 'pemilik' ? 'Akses Pemilik' : 'Akses Kasir' }}
                    </div>
                    <div style="font-size: 0.68rem; color: var(--sidebar-text-sec);">
                        {{ auth()->user()->name ?? 'Pengguna' }}
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <!-- WRAPPER UTAMA -->
    <div class="azka-main-wrapper">
        <!-- TOP NAVBAR -->
        <header class="azka-navbar">
            <div class="d-flex align-items-center gap-2 gap-sm-3 min-w-0">
                <!-- Collapse Sidebar Button (Desktop) -->
                <button class="azka-nav-toggle-btn d-none d-lg-inline-flex" type="button" id="sidebarCollapseBtn" aria-label="Ciutkan atau Luaskan Menu" title="Ciutkan / Luaskan Sidebar">
                    <i class="bi bi-layout-sidebar-inset"></i>
                </button>

                <!-- Hamburger Drawer Button (Mobile / Tablet) -->
                <button class="azka-nav-toggle-btn d-lg-none" type="button" id="sidebarToggle" aria-label="Buka Menu Navigasi">
                    <i class="bi bi-list fs-5"></i>
                </button>

                <div class="min-w-0">
                    <h1 class="azka-page-title text-truncate">@yield('page_title', 'Dashboard')</h1>
                    <p class="azka-page-sub d-none d-sm-block text-truncate">@yield('page_subtitle', 'Sistem Manajemen Apotek Azka Jaya Farma')</p>
                </div>
            </div>

            <!-- Navbar Sisi Kanan: Notifikasi Stok & Profil Pengguna -->
            <div class="d-flex align-items-center gap-2 gap-sm-3 flex-shrink-0">
                <!-- Shortcut Monitoring Stok & FEFO -->
                <a href="{{ route('stok.monitoring') }}" class="azka-nav-icon-btn" title="Monitoring Stok & FEFO" aria-label="Monitoring Stok dan FEFO">
                    <i class="bi bi-bell"></i>
                </a>

                <!-- Dropdown Profil Pengguna -->
                <div class="dropdown">
                    <button class="azka-user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="azka-avatar-circle">
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="text-start d-none d-md-block">
                            <div class="fw-semibold text-dark" style="font-size: 0.8rem; line-height: 1.15;">{{ auth()->user()->name ?? 'Pengguna' }}</div>
                            <span class="badge {{ (auth()->user()->role ?? '') === 'pemilik' ? 'badge-role-pemilik' : 'badge-role-kasir' }}" style="font-size: 0.64rem; padding: 0.12rem 0.42rem;">
                                {{ (auth()->user()->role ?? '') === 'pemilik' ? 'Pemilik' : 'Admin / Kasir' }}
                            </span>
                        </div>
                        <i class="bi bi-chevron-down text-muted ms-1" style="font-size: 0.7rem;"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end azka-dropdown-menu">
                        <li class="px-3 py-2 border-bottom mb-1">
                            <div class="fw-bold text-dark small">{{ auth()->user()->name ?? 'User' }}</div>
                            <div class="text-muted text-truncate" style="font-size: 0.74rem;">{{ auth()->user()->email ?? '' }}</div>
                            <div class="mt-1">
                                <span class="badge {{ (auth()->user()->role ?? '') === 'pemilik' ? 'badge-role-pemilik' : 'badge-role-kasir' }}" style="font-size: 0.64rem; padding: 0.14rem 0.45rem;">
                                    {{ (auth()->user()->role ?? '') === 'pemilik' ? 'Pemilik' : 'Admin / Kasir' }}
                                </span>
                            </div>
                        </li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2 fw-semibold">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Keluar (Logout)</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- KONTEN UTAMA HALAMAN -->
        <main class="azka-page-content">
            @include('partials.alerts')
            @yield('content')
        </main>

        <!-- FOOTER HALAMAN -->
        <footer class="azka-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-1 text-center text-md-start">
            <div>
                &copy; {{ date('Y') }} <strong class="text-dark">Apotek Azka Jaya Farma</strong>. Seluruh hak cipta dilindungi.
            </div>
            <div class="small text-muted">
                Sistem Manajemen Keuangan &amp; Persediaan Obat
            </div>
        </footer>
    </div>

    <!-- Modal Konfirmasi Universal -->
    @include('partials.confirm-modal')

    <!-- Bootstrap 5.3.3 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    <!-- Sidebar Toggle & Collapse Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('azkaSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleBtn = document.getElementById('sidebarToggle');
            const collapseBtn = document.getElementById('sidebarCollapseBtn');

            if (toggleBtn && sidebar && overlay) {
                toggleBtn.addEventListener('click', function () {
                    sidebar.classList.toggle('show');
                    overlay.classList.toggle('show');
                });

                overlay.addEventListener('click', function () {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                });
            }

            if (collapseBtn) {
                collapseBtn.addEventListener('click', function () {
                    document.body.classList.toggle('sidebar-collapsed');
                    try {
                        const isCollapsed = document.body.classList.contains('sidebar-collapsed');
                        localStorage.setItem('azka_sidebar_collapsed', isCollapsed ? '1' : '0');
                    } catch (e) {}
                });
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
