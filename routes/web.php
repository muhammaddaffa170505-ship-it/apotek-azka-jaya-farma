<?php

use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KategoriObatController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ObatController;
use App\Http\Controllers\PemasokController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Manajemen Apotek Azka Jaya Farma
|--------------------------------------------------------------------------
*/

// Rute Publik (Tamu / Guest)
Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });

    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Rute Terproteksi Autentikasi (Pemilik & Admin/Kasir)
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard Utama
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Modul Data Master Obat & Kategori
    Route::resource('kategori-obat', KategoriObatController::class)->except(['create', 'show', 'edit']);
    Route::resource('obat', ObatController::class);

    // Modul Manajemen Stok (Batch, Mutasi, & FEFO)
    Route::prefix('stok')->name('stok.')->group(function () {
        Route::get('/masuk', [StokController::class, 'masuk'])->name('masuk');
        Route::post('/masuk', [StokController::class, 'simpanMasuk'])->name('simpan-masuk');
        Route::get('/keluar', [StokController::class, 'keluar'])->name('keluar');
        Route::post('/keluar', [StokController::class, 'simpanKeluar'])->name('simpan-keluar');
        Route::get('/riwayat', [StokController::class, 'riwayat'])->name('riwayat');
        Route::get('/monitoring-expired', [StokController::class, 'monitoringExpired'])->name('expired');
    });

    // Modul Transaksi Pembelian & Pemasok (PBF)
    Route::resource('pemasok', PemasokController::class)->except(['create', 'show', 'edit']);
    Route::get('/pembelian/baru', [PembelianController::class, 'create'])->name('pembelian.create');
    Route::post('/pembelian', [PembelianController::class, 'store'])->name('pembelian.store');
    Route::get('/pembelian', [PembelianController::class, 'index'])->name('pembelian.index');
    Route::get('/pembelian/{pembelian}', [PembelianController::class, 'show'])->name('pembelian.show');
    Route::post('/pembelian/{pembelian}/pelunasan', [PembelianController::class, 'pelunasan'])->name('pembelian.pelunasan');
    Route::get('/pembelian/{pembelian}/cetak', [PembelianController::class, 'cetak'])->name('pembelian.cetak');

    // Modul Transaksi Penjualan (POS / Kasir Pintar)
    Route::get('/penjualan/baru', [PenjualanController::class, 'create'])->name('penjualan.create');
    Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
    Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
    Route::get('/penjualan/{penjualan}', [PenjualanController::class, 'show'])->name('penjualan.show');
    Route::get('/penjualan/{penjualan}/cetak', [PenjualanController::class, 'cetak'])->name('penjualan.cetak');

    // Modul Manajemen Keuangan & Arus Kas
    Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan.index');
    Route::post('/keuangan', [KeuanganController::class, 'store'])->name('keuangan.store');
    Route::get('/keuangan/cetak', [KeuanganController::class, 'cetak'])->name('keuangan.cetak');
    Route::put('/keuangan/{keuangan}', [KeuanganController::class, 'update'])->name('keuangan.update');
    Route::delete('/keuangan/{keuangan}', [KeuanganController::class, 'destroy'])->name('keuangan.destroy');

    // Modul Laporan Penjualan & Persediaan (Kasir & Pemilik)
    Route::get('/laporan/penjualan', [LaporanController::class, 'penjualan'])->name('laporan.penjualan');
    Route::get('/laporan/penjualan/cetak', [LaporanController::class, 'cetakPenjualan'])->name('laporan.penjualan.cetak');
    Route::get('/laporan/persediaan', [LaporanController::class, 'persediaan'])->name('laporan.persediaan');
    Route::get('/laporan/persediaan/cetak', [LaporanController::class, 'cetakPersediaan'])->name('laporan.persediaan.cetak');

    // Khusus Role: Pemilik (RBAC Otorisasi Penuh)
    Route::middleware('role:pemilik')->group(function () {
        // Laporan Keuangan & Laba Rugi Komprehensif
        Route::get('/laporan/keuangan', [LaporanController::class, 'keuangan'])->name('laporan.keuangan');
        Route::get('/laporan/keuangan/cetak', [LaporanController::class, 'cetakKeuangan'])->name('laporan.keuangan.cetak');

        // Manajemen Pengguna (CRUD)
        Route::resource('pengguna', UserController::class)->except(['show']);

        // Riwayat Aktivitas & Audit Trail Keamanan
        Route::get('/aktivitas', [AktivitasController::class, 'index'])->name('aktivitas.index');
    });
});
