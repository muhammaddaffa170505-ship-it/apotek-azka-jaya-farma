<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Manajemen Apotek') — {{ config('app.name', 'Apotek Azka Jaya Farma') }}</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    
    <!-- Bootstrap Icons 1.11.3 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Azka Jaya Farma Custom Theme -->
    <link rel="stylesheet" href="{{ asset('css/azka-theme.css') }}">

    @stack('styles')
</head>
<body>

    <!-- Overlay untuk Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- SIDEBAR NAVIGASI KIRI -->
    <aside class="azka-sidebar" id="azkaSidebar">
        <!-- Brand Header -->
        <div class="azka-sidebar-brand">
            <div class="azka-brand-icon">
                <i class="bi bi-capsule-pill"></i>
            </div>
            <div>
                <div class="azka-brand-title">Apotek Azka</div>
                <div class="azka-brand-subtitle">Jaya Farma</div>
            </div>
        </div>

        <!-- Profil Ringkas di Sidebar -->
        <div class="p-3 border-bottom border-white-10" style="border-bottom: 1px solid rgba(255,255,255,0.08);">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-white text-success d-flex align-items-center justify-content-center fw-bold me-2" style="width: 36px; height: 36px;">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <div class="text-white text-truncate fw-semibold small" style="max-width: 160px;">
                        {{ auth()->user()->name ?? 'Pengguna' }}
                    </div>
                    <div>
                        @if((auth()->user()->role ?? '') === 'pemilik')
                            <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Pemilik</span>
                        @else
                            <span class="badge bg-info text-white" style="font-size: 0.65rem;">Admin / Kasir</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Menu -->
        <nav class="nav flex-column py-2">
            <!-- Menu Utama -->
            <div class="azka-nav-section">Menu Utama</div>
            <a href="{{ url('/dashboard') }}" class="nav-link {{ request()->is('dashboard*') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>

            <!-- Data Obat -->
            <div class="azka-nav-section">Data Obat</div>
            <a href="{{ url('/obat') }}" class="nav-link {{ request()->is('obat*') && !request()->is('obat/kategori*') ? 'active' : '' }}">
                <i class="bi bi-prescription2"></i>
                <span>Daftar Obat</span>
            </a>
            <a href="{{ url('/kategori-obat') }}" class="nav-link {{ request()->is('kategori-obat*') ? 'active' : '' }}">
                <i class="bi bi-tags-fill"></i>
                <span>Kategori Obat</span>
            </a>

            <!-- Manajemen Stok -->
            <div class="azka-nav-section">Manajemen Stok</div>
            <a href="{{ url('/stok/masuk') }}" class="nav-link {{ request()->is('stok/masuk*') ? 'active' : '' }}">
                <i class="bi bi-box-arrow-in-down"></i>
                <span>Stok Masuk</span>
            </a>
            <a href="{{ url('/stok/keluar') }}" class="nav-link {{ request()->is('stok/keluar*') ? 'active' : '' }}">
                <i class="bi bi-box-arrow-up"></i>
                <span>Stok Keluar</span>
            </a>
            <a href="{{ url('/stok/riwayat') }}" class="nav-link {{ request()->is('stok/riwayat*') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i>
                <span>Riwayat Stok</span>
            </a>
            <a href="{{ url('/stok/monitoring-expired') }}" class="nav-link {{ request()->is('stok/monitoring-expired*') ? 'active' : '' }}">
                <i class="bi bi-calendar-x-fill"></i>
                <span>Monitoring Kedaluwarsa</span>
            </a>

            <!-- Transaksi Penjualan -->
            <div class="azka-nav-section">Transaksi Penjualan</div>
            <a href="{{ url('/penjualan/baru') }}" class="nav-link {{ request()->is('penjualan/baru*') ? 'active' : '' }}">
                <i class="bi bi-cart-plus-fill"></i>
                <span>Kasir Penjualan Baru</span>
            </a>
            <a href="{{ url('/penjualan') }}" class="nav-link {{ request()->is('penjualan') || (request()->is('penjualan/*') && !request()->is('penjualan/baru*')) ? 'active' : '' }}">
                <i class="bi bi-receipt-cutoff"></i>
                <span>Riwayat Penjualan</span>
            </a>

            <!-- Transaksi Pembelian -->
            <div class="azka-nav-section">Transaksi Pembelian</div>
            <a href="{{ url('/pembelian/baru') }}" class="nav-link {{ request()->is('pembelian/baru*') ? 'active' : '' }}">
                <i class="bi bi-bag-plus-fill"></i>
                <span>Pembelian Baru</span>
            </a>
            <a href="{{ url('/pembelian') }}" class="nav-link {{ request()->is('pembelian') || (request()->is('pembelian/*') && !request()->is('pembelian/baru*')) ? 'active' : '' }}">
                <i class="bi bi-bag-check-fill"></i>
                <span>Riwayat Pembelian</span>
            </a>
            <a href="{{ url('/pemasok') }}" class="nav-link {{ request()->is('pemasok*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i>
                <span>Data Pemasok</span>
            </a>

            <!-- Keuangan -->
            <div class="azka-nav-section">Keuangan</div>
            <a href="{{ url('/keuangan') }}" class="nav-link {{ request()->is('keuangan*') ? 'active' : '' }}">
                <i class="bi bi-wallet2"></i>
                <span>Arus Kas & Keuangan</span>
            </a>

            <!-- Laporan -->
            <div class="azka-nav-section">Laporan</div>
            <a href="{{ url('/laporan/penjualan') }}" class="nav-link {{ request()->is('laporan/penjualan*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph-fill"></i>
                <span>Laporan Penjualan</span>
            </a>
            <a href="{{ url('/laporan/persediaan') }}" class="nav-link {{ request()->is('laporan/persediaan*') ? 'active' : '' }}">
                <i class="bi bi-clipboard2-data-fill"></i>
                <span>Laporan Persediaan</span>
            </a>
            @if((auth()->user()->role ?? '') === 'pemilik')
                <a href="{{ url('/laporan/keuangan') }}" class="nav-link {{ request()->is('laporan/keuangan*') ? 'active' : '' }}">
                    <i class="bi bi-cash-stack"></i>
                    <span>Laporan Keuangan</span>
                </a>
            @endif

            <!-- Pengaturan Sistem (Khusus Pemilik) -->
            @if((auth()->user()->role ?? '') === 'pemilik')
                <div class="azka-nav-section">Pengaturan Sistem</div>
                <a href="{{ url('/pengguna') }}" class="nav-link {{ request()->is('pengguna*') ? 'active' : '' }}">
                    <i class="bi bi-people-fill"></i>
                    <span>Manajemen Pengguna</span>
                </a>
                <a href="{{ url('/aktivitas') }}" class="nav-link {{ request()->is('aktivitas*') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i>
                    <span>Riwayat Aktivitas</span>
                </a>
            @endif

            <div class="p-3 mt-3"></div>
        </nav>
    </aside>

    <!-- WRAPPER UTAMA -->
    <div class="azka-main-wrapper">
        <!-- TOP NAVBAR -->
        <header class="azka-navbar">
            <div class="d-flex align-items-center">
                <!-- Hamburger Button -->
                <button class="btn btn-light me-3 border shadow-sm d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold text-dark">@yield('page_title', 'Dashboard')</h5>
                    <small class="text-muted d-none d-sm-inline">Sistem Manajemen Apotek Azka Jaya Farma</small>
                </div>
            </div>

            <!-- Navbar Right: Quick Indicators & Profile Dropdown -->
            <div class="d-flex align-items-center gap-2">
                <!-- Notifikasi Cepat Kedaluwarsa & Stok -->
                <a href="{{ url('/stok/monitoring-expired') }}" class="btn btn-light btn-sm position-relative border" title="Monitoring Kedaluwarsa">
                    <i class="bi bi-bell text-secondary"></i>
                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle">
                        <span class="visually-hidden">Peringatan</span>
                    </span>
                </a>

                <!-- Profil Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light border d-flex align-items-center py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold me-2" style="width: 32px; height: 32px; font-size: 0.85rem;">
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="text-start d-none d-md-block me-2">
                            <div class="fw-semibold small text-dark" style="line-height: 1.1;">{{ auth()->user()->name ?? 'Pengguna' }}</div>
                            <span class="badge {{ (auth()->user()->role ?? '') === 'pemilik' ? 'badge-role-pemilik' : 'badge-role-kasir' }}" style="font-size: 0.65rem;">
                                {{ ucfirst(auth()->user()->role ?? 'Kasir') }}
                            </span>
                        </div>
                        <i class="bi bi-chevron-down text-muted small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-2" style="min-width: 200px;">
                        <li class="px-3 py-2 border-bottom">
                            <p class="mb-0 fw-bold text-dark">{{ auth()->user()->name ?? 'User' }}</p>
                            <small class="text-muted">{{ auth()->user()->email ?? '' }}</small>
                        </li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger py-2 d-flex align-items-center">
                                    <i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- KONTEN HALAMAN -->
        <main class="azka-page-content">
            <!-- Flash Message Alerts -->
            @include('partials.alerts')

            <!-- Slot Konten Utama -->
            @yield('content')
        </main>

        <!-- FOOTER -->
        <footer class="azka-footer text-center text-md-start d-md-flex justify-content-between align-items-center">
            <div>
                &copy; {{ date('Y') }} <strong>Apotek Azka Jaya Farma</strong>. Seluruh hak cipta dilindungi.
            </div>
            <div class="mt-1 mt-md-0 small text-muted">
                <span>Versi 1.0 (Laravel 13 & Bootstrap 5)</span>
            </div>
        </footer>
    </div>

    <!-- Modal Konfirmasi Universal -->
    @include('partials.confirm-modal')

    <!-- Bootstrap 5.3.3 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    <!-- Sidebar Responsive Toggle Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('azkaSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleBtn = document.getElementById('sidebarToggle');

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
        });
    </script>

    @stack('scripts')
</body>
</html>
