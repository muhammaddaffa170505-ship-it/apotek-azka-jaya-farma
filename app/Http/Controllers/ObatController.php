<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Pemasok;
use App\Models\PenggantianObat;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ObatController extends Controller
{
    /**
     * Menampilkan katalog master obat dengan filter pencarian terpadu.
     */
    public function index(Request $request): View
    {
        $query = Obat::query()
            ->withExists([
                'detailPenjualans',
                'detailPembelians',
                'mutasiStoks',
                'penyesuaianStoks',
                'penggantianObats',
                'batches',
            ])
            ->withSum('batches as batches_stok_sum', 'stok');

        // Filter Pencarian (Nama, Kode, Lokasi Rak)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_obat', 'like', "%{$search}%")
                  ->orWhere('kode_obat', 'like', "%{$search}%")
                  ->orWhere('lokasi_rak', 'like', "%{$search}%");
            });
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

        // Filter Status Aktif (Default: hanya obat Aktif)
        $statusAktif = (string) $request->input('is_active', '1');
        if (!in_array($statusAktif, ['1', '0', 'all'], true)) {
            $statusAktif = '1';
        }

        if ($statusAktif === '1') {
            $query->where('is_active', true);
        } elseif ($statusAktif === '0') {
            $query->where('is_active', false);
        }

        $obats = $query->orderBy('nama_obat', 'asc')
            ->paginate(10)
            ->withQueryString();

        $golongans = Obat::GOLONGAN_OPTIONS;

        // Ringkasan Cepat Katalog (hanya obat aktif agar konsisten dengan Dashboard)
        $totalObat = Obat::where('is_active', true)->count();
        $totalMenipis = Obat::where('is_active', true)
            ->whereColumn('total_stok', '<=', 'stok_minimum')
            ->where('total_stok', '>', 0)
            ->count();
        $totalHabis = Obat::where('is_active', true)
            ->where('total_stok', '<=', 0)
            ->count();

        return view('obat.index', compact(
            'obats',
            'golongans',
            'statusAktif',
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
        $golongans = Obat::GOLONGAN_OPTIONS;
        $nextKode = Obat::generateNextKode();

        return view('obat.create', compact('golongans', 'nextKode'));
    }

    /**
     * Menyimpan data master obat baru (stok awal 0, perubahan stok hanya lewat Penerimaan / Opname).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'kode_obat' => ['required', 'string', 'max:50', 'unique:obat,kode_obat'],
            'nama_obat' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:50'],
            'golongan_obat' => ['required', Rule::in(Obat::GOLONGAN_OPTIONS)],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'lokasi_rak' => ['nullable', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string'],
        ], [
            'kode_obat.required' => 'Kode obat wajib diisi.',
            'kode_obat.unique' => 'Kode obat ini sudah terdaftar.',
            'nama_obat.required' => 'Nama obat wajib diisi.',
            'satuan.required' => 'Satuan obat wajib diisi.',
            'golongan_obat.required' => 'Golongan obat wajib dipilih.',
            'golongan_obat.in' => 'Pilihan golongan obat tidak valid.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'stok_minimum.required' => 'Batas stok minimum wajib diisi.',
        ]);

        $obat = Obat::create([
            'kode_obat' => $validated['kode_obat'],
            'nama_obat' => $validated['nama_obat'],
            'satuan' => $validated['satuan'],
            'golongan_obat' => $validated['golongan_obat'],
            'harga_beli' => $validated['harga_beli'],
            'harga_jual' => $validated['harga_jual'],
            'stok_minimum' => $validated['stok_minimum'],
            'total_stok' => 0,
            'lokasi_rak' => $validated['lokasi_rak'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record(
            'Tambah Obat',
            'Obat',
            'Menambahkan master obat baru: ' . $obat->nama_obat . ' (' . $obat->kode_obat . ')'
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Obat baru "' . $obat->nama_obat . '" berhasil ditambahkan ke master data.',
                'obat' => [
                    'id' => $obat->id,
                    'kode_obat' => $obat->kode_obat,
                    'nama_obat' => $obat->nama_obat,
                    'satuan' => $obat->satuan,
                    'golongan_obat' => $obat->golongan_obat,
                    'harga_beli' => (float) $obat->harga_beli,
                    'harga_jual' => (float) $obat->harga_jual,
                    'total_stok' => (int) $obat->total_stok,
                ],
                'next_kode_obat' => Obat::generateNextKode(),
            ], 201);
        }

        return redirect()->route('obat.index')->with(
            'success',
            'Obat "' . $obat->nama_obat . '" berhasil didaftarkan.'
        );
    }

    /**
     * Menampilkan informasi detail obat, rincian batch FEFO, dan kartu stok mutasi.
     */
    public function show(Obat $obat): View
    {
        $obat->load(['batches' => function ($q) {
            $q->orderBy('tanggal_kedaluwarsa', 'asc');
        }]);

        $mutasis = $obat->mutasiStoks()
            ->with(['user', 'batch'])
            ->latest()
            ->take(20)
            ->get();

        $penggantians = $obat->penggantianObats()
            ->with(['pemasok', 'user', 'batchRusak', 'batchPengganti'])
            ->latest('id')
            ->take(10)
            ->get();

        return view('obat.show', compact('obat', 'mutasis', 'penggantians'));
    }

    /**
     * Menampilkan formulir ubah data obat.
     */
    public function edit(Obat $obat): View
    {
        $golongans = Obat::GOLONGAN_OPTIONS;
        $selectedGolongan = Obat::normalizeGolongan($obat->golongan_obat);

        return view('obat.edit', compact('obat', 'golongans', 'selectedGolongan'));
    }

    /**
     * Memperbarui informasi data master obat.
     */
    public function update(Request $request, Obat $obat): RedirectResponse
    {
        $validated = $request->validate([
            'kode_obat' => ['required', 'string', 'max:50', Rule::unique('obat')->ignore($obat->id)],
            'nama_obat' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:50'],
            'golongan_obat' => ['required', Rule::in(Obat::GOLONGAN_OPTIONS)],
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
            'golongan_obat.required' => 'Golongan obat wajib dipilih.',
            'golongan_obat.in' => 'Pilihan golongan obat tidak valid.',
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
     * Menghapus obat secara permanen jika aman, atau menonaktifkannya tanpa mengubah stok/riwayat.
     */
    public function destroy(Request $request, Obat $obat): RedirectResponse
    {
        $redirectParams = array_filter(
            $request->only(['search', 'golongan_obat', 'status_stok', 'is_active', 'page']),
            static fn ($v) => $v !== null && $v !== ''
        );

        $intent = (string) $request->input('intent', '');

        try {
            $result = DB::transaction(function () use ($obat, $intent) {
                $lockedObat = Obat::lockForUpdate()->find($obat->id);

                if (!$lockedObat) {
                    return [
                        'type' => 'warning',
                        'message' => 'Data obat tidak ditemukan atau sudah dihapus sebelumnya.',
                    ];
                }

                $nama = $lockedObat->nama_obat;
                $kode = $lockedObat->kode_obat;
                $satuan = $lockedObat->satuan;
                $analysis = $lockedObat->analyzeDeletionDependencies();

                // Kondisi A: Aman dihapus permanen (stok kosong & belum memiliki riwayat/ketergantungan)
                if ($analysis['can_force_delete'] && $intent !== 'deactivate') {
                    $lockedObat->delete();

                    ActivityLog::record(
                        'Hapus Obat',
                        'Obat',
                        'Menghapus master obat secara permanen: ' . $nama . ' (' . $kode . ')'
                    );

                    return [
                        'type' => 'success',
                        'message' => 'Obat "' . $nama . '" berhasil dihapus.',
                    ];
                }

                // Kondisi B: Memiliki stok atau riwayat transaksi/operasional -> tidak boleh hapus permanen
                $blockers = $analysis['reasons'];
                if ($analysis['has_stock']) {
                    array_unshift($blockers, 'masih memiliki stok sebanyak ' . $analysis['stok_tersedia'] . ' ' . $satuan);
                }
                $reasonsText = implode(', ', $blockers);

                // Jika request memaksa intent=delete pada obat yang tidak memenuhi syarat, tolak tanpa ubah data
                if ($intent === 'delete' && !$analysis['can_force_delete']) {
                    return [
                        'type' => 'warning',
                        'message' => 'Obat "' . $nama . '" tidak dapat dihapus permanen karena ' . $reasonsText . '.',
                    ];
                }

                // Jika obat sudah Nonaktif, pertahankan seluruh data dan beri informasi jelas
                if (!$lockedObat->is_active) {
                    return [
                        'type' => 'info',
                        'message' => 'Obat "' . $nama . '" sudah berstatus Nonaktif dan tidak dapat dihapus permanen karena ' . $reasonsText . '.',
                    ];
                }

                // Nonaktifkan obat aktif tanpa mengubah stok, batch, maupun riwayat transaksi
                $lockedObat->update(['is_active' => false]);

                ActivityLog::record(
                    'Nonaktifkan Obat',
                    'Obat',
                    'Menonaktifkan obat ' . $nama . ' (' . $kode . ') karena ' . $reasonsText . '.'
                );

                return [
                    'type' => 'success',
                    'message' => 'Obat berhasil dinonaktifkan dan tidak lagi ditampilkan dalam katalog aktif. (' . $nama . ')',
                ];
            });

            return redirect()->route('obat.index', $redirectParams)->with($result['type'], $result['message']);
        } catch (\Throwable $e) {
            Log::error('Gagal memproses penghapusan/penonaktifan obat ID ' . $obat->id . ': ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return redirect()->route('obat.index', $redirectParams)->with(
                'error',
                'Obat "' . $obat->nama_obat . '" gagal diproses karena masih terhubung dengan data transaksi atau riwayat sistem.'
            );
        }
    }
}
