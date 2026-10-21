<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\KategoriObat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriObatController extends Controller
{
    /**
     * Menampilkan daftar seluruh kategori obat.
     */
    public function index(Request $request): View
    {
        $query = KategoriObat::withCount('obats');

        if ($search = $request->input('search')) {
            $query->where('nama_kategori', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
        }

        $kategoris = $query->orderBy('nama_kategori', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('kategori.index', compact('kategoris'));
    }

    /**
     * Menyimpan kategori obat baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori_obat,nama_kategori'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_kategori.required' => 'Nama kategori obat wajib diisi.',
            'nama_kategori.unique' => 'Nama kategori obat ini sudah ada.',
        ]);

        $kategori = KategoriObat::create($validated);

        ActivityLog::record(
            'Tambah Kategori',
            'Obat',
            'Menambahkan kategori obat baru: ' . $kategori->nama_kategori
        );

        return redirect()->route('kategori-obat.index')->with(
            'success',
            'Kategori obat "' . $kategori->nama_kategori . '" berhasil ditambahkan.'
        );
    }

    /**
     * Memperbarui informasi kategori obat.
     */
    public function update(Request $request, KategoriObat $kategori_obat): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100', 'unique:kategori_obat,nama_kategori,' . $kategori_obat->id],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_kategori.required' => 'Nama kategori obat wajib diisi.',
            'nama_kategori.unique' => 'Nama kategori obat sudah digunakan.',
        ]);

        $oldName = $kategori_obat->nama_kategori;
        $kategori_obat->update($validated);

        ActivityLog::record(
            'Perbarui Kategori',
            'Obat',
            'Memperbarui kategori obat dari "' . $oldName . '" menjadi "' . $kategori_obat->nama_kategori . '"'
        );

        return redirect()->route('kategori-obat.index')->with(
            'success',
            'Kategori obat "' . $kategori_obat->nama_kategori . '" berhasil diperbarui.'
        );
    }

    /**
     * Menghapus kategori obat jika belum memiliki obat terkait.
     */
    public function destroy(KategoriObat $kategori_obat): RedirectResponse
    {
        if ($kategori_obat->obats()->exists()) {
            return back()->with(
                'error',
                'Kategori "' . $kategori_obat->nama_kategori . '" tidak dapat dihapus karena masih digunakan oleh ' . $kategori_obat->obats()->count() . ' obat.'
            );
        }

        $nama = $kategori_obat->nama_kategori;
        $kategori_obat->delete();

        ActivityLog::record(
            'Hapus Kategori',
            'Obat',
            'Menghapus kategori obat: ' . $nama
        );

        return redirect()->route('kategori-obat.index')->with(
            'success',
            'Kategori obat "' . $nama . '" berhasil dihapus.'
        );
    }
}
