<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Pemasok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PemasokController extends Controller
{
    /**
     * Menampilkan daftar master pemasok (PBF / Distributor Farmasi).
     */
    public function index(Request $request): View
    {
        $query = Pemasok::withCount('pembelians');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pemasok', 'like', "%{$search}%")
                  ->orWhere('kode_pemasok', 'like', "%{$search}%")
                  ->orWhere('nama_kontak', 'like', "%{$search}%")
                  ->orWhere('telepon', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active') && $request->input('is_active') !== '') {
            $query->where('is_active', (bool) $request->input('is_active'));
        }

        $pemasoks = $query->orderBy('nama_pemasok', 'asc')
            ->paginate(10)
            ->withQueryString();

        $totalPemasok = Pemasok::count();
        $totalAktif = Pemasok::where('is_active', true)->count();

        // Auto-generate kode pemasok berikutnya
        $latest = Pemasok::latest('id')->first();
        $nextNumber = $latest ? ($latest->id + 1) : 1;
        $nextKode = 'PBF-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        return view('pemasok.index', compact('pemasoks', 'totalPemasok', 'totalAktif', 'nextKode'));
    }

    /**
     * Menyimpan data pemasok baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_pemasok' => ['required', 'string', 'max:50', 'unique:pemasok,kode_pemasok'],
            'nama_pemasok' => ['required', 'string', 'max:255'],
            'nama_kontak' => ['nullable', 'string', 'max:100'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'kode_pemasok.required' => 'Kode pemasok wajib diisi.',
            'kode_pemasok.unique' => 'Kode pemasok ini sudah terdaftar.',
            'nama_pemasok.required' => 'Nama pemasok / PBF wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $pemasok = Pemasok::create($validated);

        ActivityLog::record(
            'Tambah Pemasok',
            'Pemasok',
            'Menambahkan pemasok / PBF baru: ' . $pemasok->nama_pemasok . ' (' . $pemasok->kode_pemasok . ')'
        );

        if ($request->input('redirect_to') === 'penerimaan.create') {
            return redirect()->route('penerimaan.create', ['pemasok_id' => $pemasok->id])->with(
                'success',
                'Pemasok baru "' . $pemasok->nama_pemasok . '" berhasil ditambahkan dan otomatis dipilih.'
            );
        }

        return redirect()->route('pemasok.index')->with(
            'success',
            'Pemasok "' . $pemasok->nama_pemasok . '" berhasil ditambahkan.'
        );
    }

    /**
     * Memperbarui informasi profil pemasok.
     */
    public function update(Request $request, Pemasok $pemasok): RedirectResponse
    {
        $validated = $request->validate([
            'kode_pemasok' => ['required', 'string', 'max:50', Rule::unique('pemasok')->ignore($pemasok->id)],
            'nama_pemasok' => ['required', 'string', 'max:255'],
            'nama_kontak' => ['nullable', 'string', 'max:100'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'kode_pemasok.required' => 'Kode pemasok wajib diisi.',
            'kode_pemasok.unique' => 'Kode pemasok sudah digunakan.',
            'nama_pemasok.required' => 'Nama pemasok / PBF wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $pemasok->update($validated);

        ActivityLog::record(
            'Perbarui Pemasok',
            'Pemasok',
            'Memperbarui data pemasok: ' . $pemasok->nama_pemasok . ' (' . $pemasok->kode_pemasok . ')'
        );

        return redirect()->route('pemasok.index')->with(
            'success',
            'Data pemasok "' . $pemasok->nama_pemasok . '" berhasil diperbarui.'
        );
    }

    /**
     * Menghapus pemasok atau menonaktifkan jika memiliki transaksi pembelian.
     */
    public function destroy(Pemasok $pemasok): RedirectResponse
    {
        if ($pemasok->pembelians()->exists()) {
            $pemasok->update(['is_active' => false]);

            ActivityLog::record(
                'Nonaktifkan Pemasok',
                'Pemasok',
                'Menonaktifkan pemasok ' . $pemasok->nama_pemasok . ' karena memiliki data riwayat pembelian.'
            );

            return redirect()->route('pemasok.index')->with(
                'info',
                'Pemasok "' . $pemasok->nama_pemasok . '" memiliki riwayat transaksi pembelian. Status diubah menjadi Nonaktif untuk menjaga audit historis faktur.'
            );
        }

        $nama = $pemasok->nama_pemasok;
        $pemasok->delete();

        ActivityLog::record('Hapus Pemasok', 'Pemasok', 'Menghapus pemasok: ' . $nama);

        return redirect()->route('pemasok.index')->with(
            'success',
            'Pemasok "' . $nama . '" berhasil dihapus.'
        );
    }
}
