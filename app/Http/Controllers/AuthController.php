<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman formulir login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Memproses autentikasi pengguna dengan proteksi rate limit dan pencegahan brute force.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = Str::lower($request->input('login')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withInput($request->only('login', 'remember'))->withErrors([
                'login' => "Terlalu banyak percobaan masuk yang gagal. Silakan coba kembali dalam {$seconds} detik.",
            ]);
        }

        $loginInput = $request->input('login');
        $fieldType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Cek apakah akun terdaftar dan aktif
        $user = User::where($fieldType, $loginInput)->first();

        if ($user && !$user->is_active) {
            RateLimiter::hit($throttleKey, 60);
            return back()->withInput($request->only('login', 'remember'))->withErrors([
                'login' => 'Akun Anda berstatus nonaktif. Silakan hubungi pemilik apotek untuk aktivasi kembali.',
            ]);
        }

        $credentials = [
            $fieldType => $loginInput,
            'password' => $request->input('password'),
            'is_active' => true,
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            // Catat log aktivitas masuk
            ActivityLog::record(
                'Login Berhasil',
                'Auth',
                'Pengguna ' . Auth::user()->name . ' (' . Auth::user()->role . ') berhasil masuk ke sistem.'
            );

            return redirect()->intended(route('dashboard'))->with(
                'success',
                'Selamat datang kembali, ' . Auth::user()->name . '!'
            );
        }

        RateLimiter::hit($throttleKey, 60);

        // Catat log percobaan gagal
        ActivityLog::record(
            'Percobaan Login Gagal',
            'Auth',
            'Percobaan masuk tidak valid untuk identitas: ' . $loginInput
        );

        return back()->withInput($request->only('login', 'remember'))->withErrors([
            'login' => 'Kredensial yang diberikan tidak cocok dengan data pengguna kami.',
        ]);
    }

    /**
     * Memproses keluar dari sistem (logout) dengan aman.
     */
    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            ActivityLog::record(
                'Logout',
                'Auth',
                'Pengguna ' . Auth::user()->name . ' telah keluar dari sistem.'
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem Apotek Azka Jaya Farma.');
    }
}
