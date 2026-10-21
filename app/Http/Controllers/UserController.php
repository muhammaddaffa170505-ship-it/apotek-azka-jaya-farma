<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Menampilkan daftar seluruh akun pengguna apotek.
     */
    public function index(Request $request): View
    {
        $query = User::query();

        // Filter Pencarian
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter Role
        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        // Filter Status Aktif
        if ($request->has('status') && $request->input('status') !== '') {
            $query->where('is_active', (bool) $request->input('status'));
        }

        $users = $query->orderBy('role', 'asc')
            ->orderBy('name', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('pengguna.index', compact('users'));
    }

    /**
     * Menampilkan formulir pendaftaran pengguna baru.
     */
    public function create(): View
    {
        return view('pengguna.create');
    }

    /**
     * Menyimpan data pengguna baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['pemilik', 'kasir'])],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'role.required' => 'Role pengguna wajib dipilih.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->has('is_active'),
        ]);

        ActivityLog::record(
            'Tambah Pengguna',
            'Pengguna',
            'Menambahkan pengguna baru: ' . $user->name . ' (' . $user->username . ', role: ' . $user->role . ')'
        );

        return redirect()->route('pengguna.index')->with('success', 'Pengguna ' . $user->name . ' berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah data pengguna.
     */
    public function edit(User $pengguna): View
    {
        $user = $pengguna;
        return view('pengguna.edit', compact('user'));
    }

    /**
     * Memperbarui informasi pengguna di database.
     */
    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $user = $pengguna;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(['pemilik', 'kasir'])],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar pada akun lain.',
            'password.min' => 'Kata sandi minimal 6 karakter jika ingin diubah.',
            'role.required' => 'Role wajib dipilih.',
        ]);

        // Proteksi: Pemilik tidak boleh menonaktifkan atau mengubah role dirinya sendiri
        if (Auth::id() === $user->id) {
            if ($validated['role'] !== 'pemilik') {
                return back()->withInput()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
            }
            if (!$request->has('is_active')) {
                return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang aktif digunakan.');
            }
        }

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->has('is_active'),
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        ActivityLog::record(
            'Perbarui Pengguna',
            'Pengguna',
            'Memperbarui data pengguna: ' . $user->name . ' (' . $user->username . ')'
        );

        return redirect()->route('pengguna.index')->with('success', 'Data pengguna ' . $user->name . ' berhasil diperbarui.');
    }

    /**
     * Menghapus atau menonaktifkan akun pengguna.
     */
    public function destroy(User $pengguna): RedirectResponse
    {
        $user = $pengguna;
        // Proteksi: Tidak boleh menghapus akun diri sendiri
        if (Auth::id() === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // Cek relasi transaksi (Penjualan / Pembelian / Mutasi)
        $hasPenjualan = $user->penjualans()->exists();
        $hasPembelian = $user->pembelians()->exists();
        $hasMutasi = $user->mutasiStoks()->exists();

        if ($hasPenjualan || $hasPembelian || $hasMutasi) {
            // Lindungi data historis, ubah status menjadi nonaktif
            $user->update(['is_active' => false]);

            ActivityLog::record(
                'Nonaktifkan Pengguna',
                'Pengguna',
                'Menonaktifkan pengguna ' . $user->name . ' karena telah memiliki data riwayat transaksi/mutasi.'
            );

            return redirect()->route('pengguna.index')->with(
                'info',
                'Pengguna ' . $user->name . ' memiliki riwayat transaksi/mutasi, status akun diubah menjadi Nonaktif untuk menjaga integritas data.'
            );
        }

        $userName = $user->name;
        $user->delete();

        ActivityLog::record(
            'Hapus Pengguna',
            'Pengguna',
            'Menghapus pengguna: ' . $userName
        );

        return redirect()->route('pengguna.index')->with('success', 'Pengguna ' . $userName . ' berhasil dihapus.');
    }
}
