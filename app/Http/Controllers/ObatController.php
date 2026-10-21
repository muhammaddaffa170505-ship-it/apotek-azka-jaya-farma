<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\KategoriObat;
use App\Models\MutasiStok;
use App\Models\Obat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ObatController extends Controller
{
    /**
     * Menampilkan katalog master obat dengan filter pencarian terpadu.
     */
    public function index(Request $request): View
    {
        $query = Obat::with('kategori');

        // Filter Pencarian (Nama, Kode, Lokasi Rak)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_obat', 'like', "%{$search}%")
                  ->orWhere('kode_obat', 'like', "%{$search}%")
                  ->orWhere('lokasi_rak', 'like', "%{$search}%");
            });
        }

        // Filter Kategori
        if ($kategoriId = $request->input('kategori_id')) {
            $query->where('kategori_id', $kategoriId);
        }

        // Filter Golongan Obat
        if ($golongan = $request->input('golongan_obat')) {
            $query->where('golongan_obat', $golongan);
        }

        // Filter Status Stok
        if ($statusStok = $request->input('status_stok')) {
            if ($statusStok === 'habis') {
                $query->where('total_stok', '<=', 0);
            } elseif ($statusStok === 'menipis') {
                $query->where('total_stok', '>', 0)
                      ->whereColumn('total_stok', '<=', 'stok_minimum');
            } elseif ($statusStok === 'aman') {
                $query->whereColumn('total_stok', '>', 'stok_minimum');
            }
        }

        // Filter Status Aktif
        if ($request->has('is_active') && $request->input('is_active') !== '') {
            $query->where('is_active', (bool) $request->input('is_active'));
        }

        $obats = $query->orderBy('nama_obat', 'asc')
            ->paginate(10)
            ->withQueryString();

        $kategoris = KategoriObat::orderBy('nama_kategori', 'asc')->get();

        // Ringkasan Cepat Katalog
        $totalObat = Obat::count();
        $totalMenipis = Obat::whereColumn('total_stok', '<=', 'stok_minimum')->where('total_stok', '>', 0)->count();
        $totalHabis = Obat::where('total_stok', '<=', 0)->count();

        return view('obat.index', compact(
            'obats',
            'kategoris',
            'totalObat',
            'totalMenipis',
            'totalHabis'
        ));
    }

    /**
     * Menampilkan formulir pendaftaran obat baru.
     */
    public function create(): View
    {
        $kategoris = KategoriObat::orderBy('nama_kategori', 'asc')->get();

        // Auto-generate kode obat berikutnya (misal: OBT-0006)
        $latest = Obat::latest('id')->first();
        $nextNumber = $latest ? ($latest->id + 1) : 1;
        $nextKode = 'OBT-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);

        return view('obat.create', compact('kategoris', 'nextKode'));
    }

    /**
     * Menyimpan data obat baru dan opsi batch saldo awal ke database via DB Transaction.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_obat' => ['required', 'string', 'max:50', 'unique:obat,kode_obat'],
            'kategori_id' => ['required', 'exists:kategori_obat,id'],
            'nama_obat' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:50'],
            'golongan_obat' => ['required', Rule::in(['Bebas', 'Bebas Terbatas', 'Keras', 'Herbal', 'Alkes'])],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'lokasi_rak' => ['nullable', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string'],

            // Batch Saldo Awal (Opsional)
            'nomor_batch' => ['nullable', 'string', 'max:100'],
            'tanggal_kedaluwarsa' => ['required_with:nomor_batch', 'nullable', 'date'],
            'stok_awal' => ['required_with:nomor_batch', 'nullable', 'integer', 'min:0'],
        ], [
            'kode_obat.required' => 'Kode obat wajib diisi.',
            'kode_obat.unique' => 'Kode obat ini sudah terdaftar.',
            'nama_obat.required' => 'Nama obat wajib diisi.',
            'kategori_id.required' => 'Kategori obat wajib dipilih.',
            'satuan.required' => 'Satuan obat wajib diisi.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'stok_minimum.required' => 'Batas stok minimum wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $stokAwal = (int) ($validated['stok_awal'] ?? 0);

            $obat = Obat::create([
                'kode_obat' => $validated['kode_obat'],
                'kategori_id' => $validated['kategori_id'],
                'nama_obat' => $validated['nama_obat'],
                'satuan' => $validated['satuan'],
                'golongan_obat' => $validated['golongan_obat'],
                'harga_beli' => $validated['harga_beli'],
                'harga_jual' => $validated['harga_jual'],
                'stok_minimum' => $validated['stok_minimum'],
                'total_stok' => $stokAwal,
                'lokasi_rak' => $validated['lokasi_rak'] ?? null,
                'deskripsi' => $validated['deskripsi'] ?? null,
                'is_active' => true,
            ]);

            // Jika batch saldo awal diisi
            if (!empty($validated['nomor_batch']) && $stokAwal > 0) {
                $batch = BatchObat::create([
                    'obat_id' => $obat->id,
                    'nomor_batch' => $validated['nomor_batch'],
                    'tanggal_kedaluwarsa' => $validated['tanggal_kedaluwarsa'],
                    'stok' => $stokAwal,
                    'harga_beli' => $validated['harga_beli'],
                ]);

                // Catat mutasi stok saldo awal
                MutasiStok::create([
                    'obat_id' => $obat->id,
                    'batch_obat_id' => $batch->id,
                    'user_id' => Auth::id(),
                    'jenis_mutasi' => 'masuk',
                    'jumlah' => $stokAwal,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $stokAwal,
                    'referensi_tipe' => 'manual',
                    'referensi_id' => null,
                    'keterangan' => 'Saldo awal batch saat registrasi obat baru',
                ]);
            }

            ActivityLog::record(
                'Tambah Obat',
                'Obat',
                'Menambahkan obat baru: ' . $obat->nama_obat . ' (' . $obat->kode_obat . ') dengan stok awal: ' . $stokAwal
            );
        });

        return redirect()->route('obat.index')->with(
            'success',
            'Obat "' . $validated['nama_obat'] . '" berhasil didaftarkan.'
        );
    }

    /**
     * Menampilkan informasi detail obat, rincian batch FEFO, dan kartu stok mutasi.
     */
    public function show(Obat $obat): View
    {
        $obat->load(['kategori', 'batches' => function ($q) {
            $q->orderBy('tanggal_kedaluwarsa', 'asc');
        }]);

        $mutasis = $obat->mutasiStoks()
            ->with(['user', 'batch'])
            ->latest()
            ->take(20)
            ->get();

        return view('obat.show', compact('obat', 'mutasis'));
    }

    /**
     * Menampilkan formulir ubah data obat.
     */
    public function edit(Obat $obat): View
    {
        $kategoris = KategoriObat::orderBy('nama_kategori', 'asc')->get();

        return view('obat.edit', compact('obat', 'kategoris'));
    }

    /**
     * Memperbarui informasi data master obat.
     */
    public function update(Request $request, Obat $obat): RedirectResponse
    {
        $validated = $request->validate([
            'kode_obat' => ['required', 'string', 'max:50', Rule::unique('obat')->ignore($obat->id)],
            'kategori_id' => ['required', 'exists:kategori_obat,id'],
            'nama_obat' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:50'],
            'golongan_obat' => ['required', Rule::in(['Bebas', 'Bebas Terbatas', 'Keras', 'Herbal', 'Alkes'])],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'lokasi_rak' => ['nullable', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'kode_obat.required' => 'Kode obat wajib diisi.',
            'kode_obat.unique' => 'Kode obat sudah digunakan oleh obat lain.',
            'nama_obat.required' => 'Nama obat wajib diisi.',
            'kategori_id.required' => 'Kategori obat wajib dipilih.',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $obat->update($validated);

        ActivityLog::record(
            'Perbarui Obat',
            'Obat',
            'Memperbarui data master obat: ' . $obat->nama_obat . ' (' . $obat->kode_obat . ')'
        );

        return redirect()->route('obat.index')->with(
            'success',
            'Data obat "' . $obat->nama_obat . '" berhasil diperbarui.'
        );
    }

    /**
     * Menghapus obat atau menonaktifkannya jika memiliki transaksi.
     */
    public function destroy(Obat $obat): RedirectResponse
    {
        $hasPenjualan = $obat->detailPenjualans()->exists();
        $hasPembelian = $obat->detailPembelians()->exists();

        if ($hasPenjualan || $hasPembelian) {
            $obat->update(['is_active' => false]);

            ActivityLog::record(
                'Nonaktifkan Obat',
                'Obat',
                'Menonaktifkan obat ' . $obat->nama_obat . ' karena memiliki data transaksi penjualan/pembelian.'
            );

            return redirect()->route('obat.index')->with(
                'info',
                'Obat "' . $obat->nama_obat . '" memiliki riwayat transaksi, status diubah menjadi Nonaktif untuk menjaga audit historis.'
            );
        }

        $nama = $obat->nama_obat;

        DB::transaction(function () use ($obat, $nama) {
            $obat->mutasiStoks()->delete();
            $obat->batches()->delete();
            $obat->delete();

            ActivityLog::record('Hapus Obat', 'Obat', 'Menghapus obat: ' . $nama);
        });

        return redirect()->route('obat.index')->with(
            'success',
            'Obat "' . $nama . '" beserta seluruh batch awal berhasil dihapus.'
        );
    }
}
