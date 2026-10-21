<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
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
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard Utama
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Khusus Role: Pemilik (RBAC Otorisasi Penuh)
    Route::middleware('role:pemilik')->group(function () {
        // Manajemen Pengguna (CRUD)
        Route::resource('pengguna', UserController::class)->except(['show']);
    });
});
