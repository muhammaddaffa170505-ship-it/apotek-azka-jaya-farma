<?php

use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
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

    // Menu Utama: Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 1. Manajemen Apotek: Data Obat
    Route::resource('obat', ObatController::class);

    // 1. Manajemen Apotek: Penerimaan Obat & Penggantian Pemasok (dari Pemasok)
    Route::get('/penerimaan', [PembelianController::class, 'index'])->name('penerimaan.index');
    Route::get('/penerimaan/baru', [PembelianController::class, 'create'])->name('penerimaan.create');
    Route::post('/penerimaan', [PembelianController::class, 'store'])->name('penerimaan.store');
    Route::post('/penerimaan/penggantian', [PembelianController::class, 'simpanPenggantian'])->name('penerimaan.penggantian.store');
    Route::get('/penerimaan/{pembelian}', [PembelianController::class, 'show'])->name('penerimaan.show');
    Route::post('/penerimaan/{pembelian}/pelunasan', [PembelianController::class, 'pelunasan'])->name('penerimaan.pelunasan');
    Route::get('/penerimaan/{pembelian}/cetak', [PembelianController::class, 'cetak'])->name('penerimaan.cetak');

    // 1. Manajemen Apotek: Kasir Penjualan & Riwayat Penjualan
    Route::get('/penjualan/baru', [PenjualanController::class, 'create'])->name('penjualan.create');
    Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
    Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
    Route::get('/penjualan/{penjualan}', [PenjualanController::class, 'show'])->name('penjualan.show');
    Route::get('/penjualan/{penjualan}/cetak', [PenjualanController::class, 'cetak'])->name('penjualan.cetak');

    // 1. Manajemen Apotek: Data Pemasok
    Route::resource('pemasok', PemasokController::class)->except(['create', 'show', 'edit']);

    // 2. Manajemen Stok Obat: Monitoring Stok & FEFO + Penyesuaian Stok (Opname & Penggantian Pemasok)
    Route::prefix('stok')->name('stok.')->group(function () {
        Route::get('/monitoring', [StokController::class, 'monitoring'])->name('monitoring');
        Route::get('/opname', [StokController::class, 'opname'])->name('opname');
        Route::post('/opname', [StokController::class, 'simpanOpname'])->name('opname.store');
        Route::post('/penggantian', [StokController::class, 'simpanPenggantian'])->name('penggantian.store');
    });

    // Khusus Role: Pemilik (RBAC Otorisasi Penuh)
    Route::middleware('role:pemilik')->group(function () {
        // Pembatalan / Pembalikan Penjualan Terkontrol
        Route::post('/penjualan/{penjualan}/batal', [PenjualanController::class, 'batal'])->name('penjualan.batal');

        // Persetujuan / Penolakan Penyesuaian Stok (Opname)
        Route::post('/stok/opname/{opname}/setujui', [StokController::class, 'setujuiOpname'])->name('stok.opname.approve');
        Route::post('/stok/opname/{opname}/tolak', [StokController::class, 'tolakOpname'])->name('stok.opname.reject');

        // 3. Laporan Keuangan (Satu-satunya Menu Laporan)
        Route::get('/laporan/keuangan', [LaporanController::class, 'keuangan'])->name('laporan.keuangan');
        Route::get('/laporan/keuangan/cetak', [LaporanController::class, 'cetakKeuangan'])->name('laporan.keuangan.cetak');
        Route::get('/laporan/keuangan/export', [LaporanController::class, 'exportKeuangan'])->name('laporan.keuangan.export');

        // Pengaturan Sistem: Manajemen Pengguna & Riwayat Aktivitas
        Route::resource('pengguna', UserController::class)->except(['show']);
        Route::get('/aktivitas', [AktivitasController::class, 'index'])->name('aktivitas.index');
    });
});
