@extends('layouts.auth')

@section('title', 'Masuk ke Sistem')

@section('content')
<div class="azka-split-screen">
    <!-- PANEL KIRI: Branding Apotek (54%) -->
    <div class="azka-panel-left">
        <!-- Dekorasi Geometris Halus -->
        <div class="azka-geom-circle-1"></div>
        <div class="azka-geom-circle-2"></div>
        <div class="azka-geom-glow"></div>

        <!-- Pojok Kiri Atas: Identitas Brand -->
        <div class="azka-left-top">
            <div class="azka-brand-badge">
                <i class="bi bi-capsule-pill"></i>
            </div>
            <h2 class="azka-brand-title-left">Azka Jaya Farma</h2>
        </div>

        <!-- Bagian Tengah: Ilustrasi Medis & Narasi Utama -->
        <div class="azka-left-middle">
            <!-- Ilustrasi Botol Obat & Elemen Kesehatan Elegan -->
            <div class="azka-illustration-box">
                <svg width="340" height="230" viewBox="0 0 340 230" fill="none" xmlns="http://www.w3.org/2000/svg" class="azka-medicine-illustration">
                    <defs>
                        <linearGradient id="bottleGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.95" />
                            <stop offset="100%" stop-color="#F1FDF8" stop-opacity="0.88" />
                        </linearGradient>
                        <linearGradient id="capGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                            <stop offset="0%" stop-color="#FFFFFF" />
                            <stop offset="100%" stop-color="#E2E8F0" />
                        </linearGradient>
                        <linearGradient id="labelGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#A8E6CF" />
                            <stop offset="100%" stop-color="#69C9A5" />
                        </linearGradient>
                        <linearGradient id="capsuleMint" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#A8E6CF" />
                            <stop offset="100%" stop-color="#69C9A5" />
                        </linearGradient>
                        <linearGradient id="capsuleTeal" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#07866F" />
                            <stop offset="100%" stop-color="#075E54" />
                        </linearGradient>
                        <filter id="softGlow" x="-20%" y="-20%" width="140%" height="140%">
                            <feGaussianBlur stdDeviation="10" result="blur" />
                            <feComposite in="SourceGraphic" in2="blur" operator="over" />
                        </filter>
                        <filter id="shadowFilter" x="-10%" y="-10%" width="130%" height="130%">
                            <feDropShadow dx="0" dy="10" stdDeviation="14" flood-color="#075E54" flood-opacity="0.32" />
                        </filter>
                    </defs>

                    <!-- Lingkaran Cahaya Lembut di Belakang Botol -->
                    <circle cx="160" cy="115" r="90" fill="#A8E6CF" fill-opacity="0.18" filter="url(#softGlow)" />
                    
                    <!-- Garis Orbit Geometris -->
                    <ellipse cx="160" cy="125" rx="130" ry="42" stroke="#FFFFFF" stroke-opacity="0.22" stroke-width="1.5" stroke-dasharray="4 6" transform="rotate(-15 160 125)" />

                    <!-- Ikon Plus Kesehatan (Kanan Atas) -->
                    <g transform="translate(265, 30)">
                        <circle cx="15" cy="15" r="15" fill="rgba(255,255,255,0.18)" />
                        <path d="M15 9V21M9 15H21" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" />
                    </g>

                    <!-- Ikon Plus Kesehatan (Kiri Bawah) -->
                    <g transform="translate(35, 165)">
                        <circle cx="12" cy="12" r="12" fill="rgba(168,230,207,0.22)" />
                        <path d="M12 7V17M7 12H17" stroke="#A8E6CF" stroke-width="2" stroke-linecap="round" />
                    </g>

                    <!-- Kilau Bintang Lembut -->
                    <path d="M288 135 Q288 143 293 143 Q288 143 288 151 Q288 143 283 143 Q288 143 288 135Z" fill="#A8E6CF" />
                    <path d="M55 65 Q55 71 60 71 Q55 71 55 77 Q55 71 50 71 Q55 71 55 65Z" fill="#FFFFFF" fill-opacity="0.75" />

                    <!-- Bayangan Dasar Botol -->
                    <ellipse cx="145" cy="200" rx="55" ry="10" fill="#043832" fill-opacity="0.28" />

                    <!-- Botol Obat Putih Elegan -->
                    <g filter="url(#shadowFilter)">
                        <!-- Tutup Botol Putih Bergaris -->
                        <rect x="123" y="32" width="44" height="18" rx="4" fill="url(#capGrad)" />
                        <line x1="129" y1="36" x2="129" y2="46" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" />
                        <line x1="137" y1="36" x2="137" y2="46" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" />
                        <line x1="145" y1="36" x2="145" y2="46" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" />
                        <line x1="153" y1="36" x2="153" y2="46" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" />
                        <line x1="161" y1="36" x2="161" y2="46" stroke="#CBD5E1" stroke-width="1.5" stroke-linecap="round" />

                        <!-- Leher Botol -->
                        <rect x="129" y="48" width="32" height="11" fill="#E2E8F0" />

                        <!-- Badan Botol -->
                        <rect x="102" y="57" width="86" height="132" rx="16" fill="url(#bottleGrad)" stroke="#FFFFFF" stroke-width="1.5" />
                        
                        <!-- Pantulan Kilau Kaca Halus -->
                        <path d="M108 70 C108 65 112 61 117 61 L120 61 C115 61 113 65 113 70 L113 172 C113 177 115 179 120 179 L117 179 C112 179 108 175 108 170 Z" fill="#FFFFFF" fill-opacity="0.65" />

                        <!-- Label Botol Obat -->
                        <rect x="110" y="88" width="70" height="74" rx="8" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1" />
                        <rect x="110" y="88" width="70" height="15" rx="8" fill="url(#labelGrad)" />
                        <!-- Lambang Medis Pada Label -->
                        <circle cx="145" cy="122" r="13" fill="#F0FAF5" />
                        <path d="M145 114V130M137 122H153" stroke="#07866F" stroke-width="3" stroke-linecap="round" />
                        <!-- Garis Keterangan Label -->
                        <rect x="121" y="143" width="48" height="4" rx="2" fill="#CBD5E1" />
                        <rect x="127" y="150" width="36" height="3" rx="1.5" fill="#E2E8F0" />
                    </g>

                    <!-- Kapsul Melayang (Kombinasi Hijau Mint & Hijau Teal) -->
                    <g transform="translate(195, 110) rotate(36)" filter="url(#shadowFilter)">
                        <!-- Separuh Hijau Teal -->
                        <path d="M0 13 C0 5.82 5.82 0 13 0 L24 0 L24 26 L13 26 C5.82 26 0 20.18 0 13 Z" fill="url(#capsuleTeal)" />
                        <!-- Separuh Hijau Mint -->
                        <path d="M24 0 L35 0 C42.18 0 48 5.82 48 13 C48 20.18 42.18 26 35 26 L24 26 Z" fill="url(#capsuleMint)" />
                        <!-- Kilauan Kapsul -->
                        <rect x="8" y="5" width="32" height="3.5" rx="1.75" fill="#FFFFFF" fill-opacity="0.45" />
                    </g>

                    <!-- Tablet Bulat Melayang -->
                    <g transform="translate(68, 112)" filter="url(#shadowFilter)">
                        <circle cx="16" cy="16" r="16" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1" />
                        <line x1="7" y1="16" x2="25" y2="16" stroke="#A8E6CF" stroke-width="2" stroke-linecap="round" />
                        <circle cx="16" cy="16" r="12" fill="none" stroke="#F1F5F9" stroke-width="1.5" />
                    </g>

                    <!-- Indikator Detak EKG Mini -->
                    <g transform="translate(202, 50)">
                        <rect width="60" height="28" rx="8" fill="rgba(255, 255, 255, 0.2)" backdrop-filter="blur(8px)" stroke="rgba(255, 255, 255, 0.35)" stroke-width="1" />
                        <path d="M8 14 L17 14 L21 8 L26 21 L31 10 L35 17 L39 14 L52 14" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </g>
                </svg>
            </div>

            <!-- Kolom Teks & Fitur (Sejajar Garis Awal) -->
            <div class="azka-left-content-column">
                <div class="azka-system-tag">
                    SISTEM MANAJEMEN APOTEK
                </div>
                <h1 class="azka-left-headline">
                    Rawat Lebih Baik.<br>Kelola Lebih Cerdas.
                </h1>
                <p class="azka-left-desc">
                    Satu sistem terpadu untuk mengelola penjualan, persediaan obat, dan keuangan apotek.
                </p>

                <!-- Pojok Bawah Konten: Garis Pemisah & Fitur Mengikuti Garis Awal Blok Teks -->
                <div class="azka-left-bottom">
                    <span class="azka-feature-pill">
                        <i class="bi bi-shield-check"></i> Audit Mutasi Stok Otomatis
                    </span>
                    <span class="azka-feature-pill">
                        <i class="bi bi-lightning-charge-fill"></i> Kasir Berkecepatan Tinggi
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- PANEL KANAN: Formulir Login (46%) -->
    <div class="azka-panel-right">
        <div class="azka-form-wrapper">
            <!-- Header Formulir -->
            <span class="azka-welcome-eyebrow">SELAMAT DATANG KEMBALI</span>
            <h2 class="azka-form-heading">Masuk ke Akun Anda</h2>
            <p class="azka-form-subheading">Masukkan informasi akun Anda untuk mengakses sistem apotek.</p>

            <!-- Notifikasi / Pesan Kesalahan -->
            @include('partials.alerts')

            <!-- Formulir Autentikasi -->
            <form method="POST" action="{{ route('login') }}" id="loginForm" class="azka-form" novalidate>
                @csrf

                <!-- Kolom Pertama: Nama Pengguna atau Email -->
                <div class="azka-field-wrap">
                    <label for="login" class="azka-form-label">Nama Pengguna atau Email</label>
                    <div class="azka-input-box @error('login') is-invalid @enderror">
                        <span class="azka-input-prefix">
                            <i class="bi bi-person"></i>
                        </span>
                        <input 
                            type="text" 
                            id="login" 
                            name="login" 
                            value="{{ old('login') }}" 
                            class="azka-form-input" 
                            placeholder="Masukkan nama pengguna atau email" 
                            required 
                            autofocus
                            autocomplete="username"
                        >
                    </div>
                    @error('login')
                        <div class="azka-error-text">
                            <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <!-- Kolom Kedua: Kata Sandi -->
                <div class="azka-field-wrap">
                    <label for="password" class="azka-form-label">Kata Sandi</label>
                    <div class="azka-input-box @error('password') is-invalid @enderror">
                        <span class="azka-input-prefix">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="azka-form-input" 
                            placeholder="Masukkan kata sandi" 
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="azka-pwd-toggle" id="togglePasswordBtn" aria-label="Tampilkan atau sembunyikan kata sandi">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="azka-error-text">
                            <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <!-- Baris Opsi: Ingat Saya & Lupa Kata Sandi? -->
                <div class="azka-options-bar">
                    <label class="azka-check-container" for="remember">
                        <input type="checkbox" name="remember" id="remember" class="azka-check-input" {{ old('remember', true) ? 'checked' : '' }}>
                        <span>Ingat Saya</span>
                    </label>
                    <a href="javascript:void(0)" class="azka-forgot-anchor" id="forgotPasswordBtn">Lupa Kata Sandi?</a>
                </div>

                <!-- Tombol Utama Masuk -->
                <button type="submit" class="azka-btn-submit" id="loginSubmitBtn">
                    <span id="loginBtnText">Masuk</span>
                </button>

                <!-- Keterangan Keamanan di Bawah Tombol -->
                <div class="azka-security-footnote">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span>Akses dilindungi dengan sistem autentikasi yang aman.</span>
                </div>
            </form>

            <!-- Hak Cipta & Tautan Menuju Bagian About -->
            <div class="azka-copyright-row">
                <div>&copy; 2026 Apotek Azka Jaya Farma. Hak cipta dilindungi.</div>
                <a href="#tentang-aplikasi" class="azka-scroll-about-link">
                    <span>Tentang Aplikasi &amp; Tim Pengembang</span>
                    <i class="bi bi-arrow-down-circle"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- BAGIAN ABOUT / TENTANG KAMI (DI BAWAH AREA LOGIN) -->
<section id="tentang-aplikasi" class="azka-about-section" aria-labelledby="aboutSectionHeading">
    <!-- Elemen Dekoratif Kesehatan Minimalis -->
    <div class="azka-about-decor azka-about-decor-left" aria-hidden="true">
        <i class="bi bi-capsule-pill"></i>
    </div>
    <div class="azka-about-decor azka-about-decor-right" aria-hidden="true">
        <i class="bi bi-heart-pulse"></i>
    </div>

    <div class="azka-about-container">
        <!-- A. Judul Bagian & Deskripsi -->
        <div class="azka-about-header azka-reveal">
            <span class="azka-about-eyebrow">
                <i class="bi bi-hospital"></i> Profil Sistem Apotek
            </span>
            <h2 class="azka-about-title" id="aboutSectionHeading">Tentang Apotek Azka Jaya Farma</h2>
            <div class="azka-about-accent-bar" aria-hidden="true"></div>
            <p class="azka-about-desc">
                Apotek Azka Jaya Farma merupakan sistem informasi manajemen apotek yang dirancang untuk membantu pengelolaan penjualan, persediaan obat, penerimaan obat, dan laporan keuangan secara terintegrasi.
            </p>
        </div>

        <div class="azka-about-grid">
            <!-- B. Informasi Aplikasi -->
            <div class="azka-about-card azka-reveal">
                <div class="azka-about-card-header">
                    <h3 class="azka-about-card-title">
                        <span class="azka-about-card-icon">
                            <i class="bi bi-grid-1x2-fill"></i>
                        </span>
                        <span>Informasi Aplikasi</span>
                    </h3>
                    <span class="azka-about-card-badge">
                        <i class="bi bi-check-circle-fill"></i> Terintegrasi
                    </span>
                </div>
                <div class="azka-app-info-list">
                    <div class="azka-app-info-item">
                        <span class="azka-info-item-icon">
                            <i class="bi bi-building-check"></i>
                        </span>
                        <div class="azka-info-item-body">
                            <div class="azka-app-info-label">Nama Aplikasi</div>
                            <div class="azka-app-info-value">Sistem Manajemen Apotek Azka Jaya Farma</div>
                        </div>
                    </div>
                    <div class="azka-app-info-item">
                        <span class="azka-info-item-icon">
                            <i class="bi bi-layers-fill"></i>
                        </span>
                        <div class="azka-info-item-body">
                            <div class="azka-app-info-label">Jenis Aplikasi</div>
                            <div class="azka-app-info-value">Sistem Informasi Manajemen Apotek</div>
                        </div>
                    </div>
                    <div class="azka-app-info-item">
                        <span class="azka-info-item-icon">
                            <i class="bi bi-bullseye"></i>
                        </span>
                        <div class="azka-info-item-body">
                            <div class="azka-app-info-label">Tujuan</div>
                            <div class="azka-app-info-value">Membantu pengelolaan operasional apotek secara terintegrasi.</div>
                        </div>
                    </div>
                    <div class="azka-app-info-item">
                        <span class="azka-info-item-icon">
                            <i class="bi bi-clipboard2-pulse-fill"></i>
                        </span>
                        <div class="azka-info-item-body">
                            <div class="azka-app-info-label">Fitur Utama</div>
                            <div class="azka-app-info-value">Manajemen obat, penerimaan obat, penjualan, persediaan, dan laporan keuangan.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- C. Tim Pengembang -->
            @php
                $configuredPhoto = config('apotek.tim_pengembang.foto', 'images/tim-pengembang.jpg');
                $candidatePaths = array_values(array_unique([
                    $configuredPhoto,
                    'images/tim-pengembang.jpg',
                    'images/tim-pengembang.jpeg',
                    'images/tim-pengembang.png',
                    'images/tim-pengembang.webp',
                    'images/tim-pengembang-2.jpg',
                    'images/tim-pengembang-2.jpeg',
                    'images/tim-pengembang-2.png',
                    'images/tim-pengembang-2.webp',
                ]));
                $resolvedTeamPhotos = [];
                foreach ($candidatePaths as $candidate) {
                    if ($candidate && is_file(public_path($candidate))) {
                        $resolvedTeamPhotos[] = $candidate;
                    }
                }
                $teamMembers = config('apotek.tim_pengembang.anggota', []);
                $teamCaption = config('apotek.tim_pengembang.caption', 'Tim Pengembang Sistem Informasi Manajemen Apotek Azka Jaya Farma');
            @endphp

            <div class="azka-about-card azka-team-card azka-reveal">
                <div class="azka-about-card-header">
                    <h3 class="azka-about-card-title">
                        <span class="azka-about-card-icon">
                            <i class="bi bi-people-fill"></i>
                        </span>
                        <span>Tim Pengembang</span>
                    </h3>
                    <span class="azka-about-card-badge">
                        <i class="bi bi-camera-fill"></i> Dokumentasi Resmi
                    </span>
                </div>

                <!-- Area Utama Foto Tim Pengembang -->
                <div class="azka-team-showcase">
                    <div class="azka-team-photo-frame">
                        @if(count($resolvedTeamPhotos) > 1)
                            <div id="teamPhotoCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
                                <div class="carousel-indicators">
                                    @foreach($resolvedTeamPhotos as $idx => $photoPath)
                                        <button type="button" data-bs-target="#teamPhotoCarousel" data-bs-slide-to="{{ $idx }}" class="{{ $idx === 0 ? 'active' : '' }}" aria-current="{{ $idx === 0 ? 'true' : 'false' }}" aria-label="Foto Tim {{ $idx + 1 }}"></button>
                                    @endforeach
                                </div>
                                <div class="carousel-inner">
                                    @foreach($resolvedTeamPhotos as $idx => $photoPath)
                                        <div class="carousel-item {{ $idx === 0 ? 'active' : '' }}">
                                            <img
                                                src="{{ asset($photoPath) }}"
                                                alt="{{ $teamCaption }} ({{ $idx + 1 }})"
                                                class="azka-team-photo"
                                            >
                                        </div>
                                    @endforeach
                                </div>
                                <button class="carousel-control-prev" type="button" data-bs-target="#teamPhotoCarousel" data-bs-slide="prev" aria-label="Foto sebelumnya">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                </button>
                                <button class="carousel-control-next" type="button" data-bs-target="#teamPhotoCarousel" data-bs-slide="next" aria-label="Foto berikutnya">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                </button>
                            </div>
                        @elseif(count($resolvedTeamPhotos) === 1)
                            <img
                                src="{{ asset($resolvedTeamPhotos[0]) }}"
                                alt="{{ $teamCaption }}"
                                class="azka-team-photo"
                            >
                        @else
                            <div class="azka-team-placeholder">
                                <div class="azka-team-placeholder-icon">
                                    <i class="bi bi-people"></i>
                                </div>
                                <div class="azka-team-placeholder-title">Area Foto Tim Pengembang</div>
                                <div class="azka-team-placeholder-hint">
                                    Siap menampilkan foto tim asli. Simpan file foto di <code>public/images/tim-pengembang.jpg</code> (atau <code>.png</code> / <code>.webp</code>).
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="azka-team-caption-box">
                        <i class="bi bi-patch-check-fill"></i>
                        <p class="azka-team-caption">{{ $teamCaption }}</p>
                    </div>
                </div>
            </div>
        </div>

        @if(is_array($teamMembers) && count($teamMembers) > 0)
            <!-- Anggota Tim Pengembang (Di Bawah Dokumentasi Foto Tim) -->
            <div class="azka-about-card azka-team-members-section azka-reveal">
                <div class="azka-about-card-header">
                    <h3 class="azka-about-card-title">
                        <span class="azka-about-card-icon">
                            <i class="bi bi-person-vcard-fill"></i>
                        </span>
                        <span>Anggota Tim Pengembang</span>
                    </h3>
                    <span class="azka-about-card-badge">
                        <i class="bi bi-people-fill"></i> {{ count($teamMembers) }} Anggota
                    </span>
                </div>
                <div class="azka-team-members-grid">
                    @foreach($teamMembers as $member)
                        <div class="azka-team-member-card">
                            <div class="azka-team-member-name">{{ $member['nama'] ?? '-' }}</div>
                            @if(!empty($member['peran']))
                                <div class="azka-team-member-role">{{ $member['peran'] }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

<!-- D. BAGIAN HAK CIPTA (PALING BAWAH HALAMAN) -->
<footer class="azka-bottom-footer">
    <p class="azka-bottom-footer-copy">&copy; 2026 Apotek Azka Jaya Farma. Hak Cipta Dilindungi.</p>
    <p class="azka-bottom-footer-note">Dikembangkan sebagai bagian dari pengembangan Sistem Informasi Manajemen Apotek Azka Jaya Farma.</p>
</footer>

<!-- Modal Lupa Kata Sandi (Bahasa Indonesia) -->
<div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content azka-modal-content shadow">
            <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="azka-modal-icon-wrap">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="forgotPasswordModalLabel">Lupa Kata Sandi?</h5>
                        <p class="small text-muted mb-0">Kebijakan Keamanan Akun</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <p class="text-secondary small mb-3">
                    Untuk melindungi keamanan data transaksi dan persediaan obat, pembaruan kata sandi dilakukan secara terpusat oleh Pemilik Apotek.
                </p>
                <div class="azka-info-alert">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <div class="small">
                        <strong>Petunjuk Pemulihan:</strong>
                        <p class="mb-0 mt-1 text-secondary">Silakan hubungi <strong>Pemilik Apotek (Owner)</strong> melalui menu Pengaturan Pengguna untuk memperbarui kata sandi akun Anda.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4">
                <button type="button" class="btn btn-light px-4 py-2 rounded-3 text-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Alihkan visibilitas kata sandi
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const passInput = document.getElementById('password');
        const passIcon = document.getElementById('togglePasswordIcon');

        if (toggleBtn && passInput && passIcon) {
            toggleBtn.addEventListener('click', function () {
                if (passInput.type === 'password') {
                    passInput.type = 'text';
                    passIcon.classList.replace('bi-eye', 'bi-eye-slash');
                } else {
                    passInput.type = 'password';
                    passIcon.classList.replace('bi-eye-slash', 'bi-eye');
                }
            });
        }

        // Buka modal lupa kata sandi
        const forgotBtn = document.getElementById('forgotPasswordBtn');
        if (forgotBtn) {
            forgotBtn.addEventListener('click', function (e) {
                e.preventDefault();
                const modalEl = document.getElementById('forgotPasswordModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                }
            });
        }

        // Indikator memproses saat form dikirim
        const form = document.getElementById('loginForm');
        const submitBtn = document.getElementById('loginSubmitBtn');
        const btnText = document.getElementById('loginBtnText');

        if (form && submitBtn) {
            form.addEventListener('submit', function () {
                submitBtn.disabled = true;
                if (btnText) {
                    btnText.textContent = 'Memproses...';
                }
            });
        }

        // Animasi fade-in ringan saat bagian About masuk ke viewport
        const revealEls = document.querySelectorAll('.azka-reveal');
        if (revealEls.length > 0 && 'IntersectionObserver' in window) {
            revealEls.forEach(el => el.classList.add('is-waiting'));
            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.remove('is-waiting');
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });

            revealEls.forEach(el => observer.observe(el));
        }
    });
</script>
@endpush
