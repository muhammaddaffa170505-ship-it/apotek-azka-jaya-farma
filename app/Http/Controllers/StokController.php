<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\MutasiStok;
use App\Models\Obat;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StokController extends Controller
{
    /**
     * Menampilkan formulir penambahan stok masuk manual / penyesuaian opname.
     */
    public function masuk(Request $request): View
    {
        $obats = Obat::where('is_active', true)->orderBy('nama_obat', 'asc')->get();
        $selectedObatId = $request->input('obat_id');
        $selectedObat = $selectedObatId ? Obat::with('batches')->find($selectedObatId) : null;

        return view('stok.masuk', compact('obats', 'selectedObatId', 'selectedObat'));
    }

    /**
     * Menyimpan mutasi stok masuk manual dan memperbarui saldo persediaan.
     */
    public function simpanMasuk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'obat_id' => ['required', 'exists:obat,id'],
            'batch_tipe' => ['required', Rule::in(['existing', 'new'])],
            'batch_obat_id' => ['required_if:batch_tipe,existing', 'nullable', 'exists:batch_obat,id'],
            'nomor_batch' => ['required_if:batch_tipe,new', 'nullable', 'string', 'max:100'],
            'tanggal_kedaluwarsa' => ['required_if:batch_tipe,new', 'nullable', 'date'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'obat_id.required' => 'Obat wajib dipilih.',
            'batch_tipe.required' => 'Pilihan jenis batch wajib ditentukan.',
            'batch_obat_id.required_if' => 'Nomor batch yang ada wajib dipilih.',
            'nomor_batch.required_if' => 'Nomor batch baru wajib diisi.',
            'tanggal_kedaluwarsa.required_if' => 'Tanggal kedaluwarsa batch baru wajib diisi.',
            'jumlah.required' => 'Jumlah penambahan stok wajib diisi.',
            'jumlah.min' => 'Jumlah penambahan minimal 1 unit.',
            'keterangan.required' => 'Alasan / keterangan stok masuk wajib diisi.',
        ]);

        $obat = Obat::findOrFail($validated['obat_id']);
        $jumlah = (int) $validated['jumlah'];

        DB::transaction(function () use ($validated, $obat, $jumlah) {
            if ($validated['batch_tipe'] === 'new') {
                // Buat batch baru
                $batch = BatchObat::create([
                    'obat_id' => $obat->id,
                    'nomor_batch' => $validated['nomor_batch'],
                    'tanggal_kedaluwarsa' => $validated['tanggal_kedaluwarsa'],
                    'stok' => 0,
                    'harga_beli' => $obat->harga_beli,
                ]);
            } else {
                $batch = BatchObat::where('obat_id', $obat->id)->findOrFail($validated['batch_obat_id']);
            }

            $stokSebelum = $batch->stok;
            $batch->increment('stok', $jumlah);
            $stokSesudah = $batch->stok;

            // Sinkronisasi total stok master obat
            $obat->recalculateTotalStok();

            // Catat buku kartu stok mutasi
            MutasiStok::create([
                'obat_id' => $obat->id,
                'batch_obat_id' => $batch->id,
                'user_id' => Auth::id(),
                'jenis_mutasi' => 'masuk',
                'jumlah' => $jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'referensi_tipe' => 'manual',
                'referensi_id' => null,
                'keterangan' => $validated['keterangan'],
            ]);

            ActivityLog::record(
                'Stok Masuk',
                'Stok',
                'Penambahan stok masuk untuk ' . $obat->nama_obat . ' (Batch: ' . $batch->nomor_batch . ') sejumlah +' . $jumlah . '. Ket: ' . $validated['keterangan']
            );
        });

        return redirect()->route('stok.riwayat', ['obat_id' => $obat->id])->with(
            'success',
            'Penambahan stok obat "' . $obat->nama_obat . '" sejumlah +' . $jumlah . ' berhasil dicatat.'
        );
    }

    /**
     * Menampilkan formulir pengeluaran stok manual (rusak / kedaluwarsa / opname selisih kurang).
     */
    public function keluar(Request $request): View
    {
        $obats = Obat::where('is_active', true)
            ->where('total_stok', '>', 0)
            ->orderBy('nama_obat', 'asc')
            ->get();

        $selectedObatId = $request->input('obat_id');
        $selectedObat = $selectedObatId ? Obat::with(['batches' => function ($q) {
            $q->where('stok', '>', 0)->orderBy('tanggal_kedaluwarsa', 'asc');
        }])->find($selectedObatId) : null;

        return view('stok.keluar', compact('obats', 'selectedObatId', 'selectedObat'));
    }

    /**
     * Menyimpan mutasi stok keluar dengan validasi ketat anti-stok negatif.
     */
    public function simpanKeluar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'obat_id' => ['required', 'exists:obat,id'],
            'batch_obat_id' => ['required', 'exists:batch_obat,id'],
            'jenis_mutasi' => ['required', Rule::in(['keluar', 'rusak', 'kedaluwarsa', 'penyesuaian'])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'obat_id.required' => 'Obat wajib dipilih.',
            'batch_obat_id.required' => 'Batch obat wajib dipilih.',
            'jenis_mutasi.required' => 'Alasan mutasi keluar wajib dipilih.',
            'jumlah.required' => 'Jumlah stok keluar wajib diisi.',
            'jumlah.min' => 'Jumlah keluar minimal 1 unit.',
            'keterangan.required' => 'Keterangan pengeluaran stok wajib diisi.',
        ]);

        $obat = Obat::findOrFail($validated['obat_id']);
        $batch = BatchObat::where('obat_id', $obat->id)->findOrFail($validated['batch_obat_id']);
        $jumlah = (int) $validated['jumlah'];

        // CEGAH STOK MENJADI NEGATIF
        if ($batch->stok < $jumlah) {
            return back()->withInput()->with(
                'error',
                'Stok tidak mencukupi! Sisa stok untuk Batch ' . $batch->nomor_batch . ' hanya ' . $batch->stok . ' ' . $obat->satuan . ', pengeluaran sejumlah ' . $jumlah . ' ditolak.'
            );
        }

        DB::transaction(function () use ($validated, $obat, $batch, $jumlah) {
            $stokSebelum = $batch->stok;
            $batch->decrement('stok', $jumlah);
            $stokSesudah = $batch->stok;

            // Sinkronisasi total stok master obat
            $obat->recalculateTotalStok();

            // Catat buku kartu stok mutasi
            MutasiStok::create([
                'obat_id' => $obat->id,
                'batch_obat_id' => $batch->id,
                'user_id' => Auth::id(),
                'jenis_mutasi' => $validated['jenis_mutasi'],
                'jumlah' => -$jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'referensi_tipe' => 'manual',
                'referensi_id' => null,
                'keterangan' => $validated['keterangan'],
            ]);

            ActivityLog::record(
                'Stok Keluar',
                'Stok',
                'Pengurangan stok (' . $validated['jenis_mutasi'] . ') untuk ' . $obat->nama_obat . ' (Batch: ' . $batch->nomor_batch . ') sejumlah -' . $jumlah . '. Ket: ' . $validated['keterangan']
            );
        });

        return redirect()->route('stok.riwayat', ['obat_id' => $obat->id])->with(
            'success',
            'Pengeluaran stok obat "' . $obat->nama_obat . '" sejumlah -' . $jumlah . ' (' . ucfirst($validated['jenis_mutasi']) . ') berhasil dicatat.'
        );
    }

    /**
     * Menampilkan riwayat pergerakan buku kartu stok (Audit Trail Persediaan).
     */
    public function riwayat(Request $request): View
    {
        $query = MutasiStok::with(['obat', 'batch', 'user']);

        // Filter Obat
        if ($obatId = $request->input('obat_id')) {
            $query->where('obat_id', $obatId);
        }

        // Filter Jenis Mutasi
        if ($jenis = $request->input('jenis_mutasi')) {
            $query->where('jenis_mutasi', $jenis);
        }

        // Filter Rentang Tanggal
        if ($dari = $request->input('dari_tanggal')) {
            $query->whereDate('created_at', '>=', $dari);
        }
        if ($sampai = $request->input('sampai_tanggal')) {
            $query->whereDate('created_at', '<=', $sampai);
        }

        $mutasis = $query->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $obats = Obat::orderBy('nama_obat', 'asc')->get();

        return view('stok.riwayat', compact('mutasis', 'obats'));
    }

    /**
     * Menampilkan dashboard monitoring tanggal kedaluwarsa seluruh batch obat (FEFO).
     */
    public function monitoringExpired(Request $request): View
    {
        $query = BatchObat::with('obat');

        $statusFilter = $request->input('status', 'waspada_90');

        $today = Carbon::today();
        $date30 = Carbon::today()->addDays(30);
        $date90 = Carbon::today()->addDays(90);

        if ($statusFilter === 'sudah_ed') {
            $query->where('tanggal_kedaluwarsa', '<=', $today)->where('stok', '>', 0);
        } elseif ($statusFilter === 'kritis_30') {
            $query->whereBetween('tanggal_kedaluwarsa', [$today->copy()->addDay(), $date30])->where('stok', '>', 0);
        } elseif ($statusFilter === 'waspada_90') {
            $query->where('tanggal_kedaluwarsa', '<=', $date90)->where('stok', '>', 0);
        } elseif ($statusFilter === 'semua_aktif') {
            $query->where('stok', '>', 0);
        } elseif ($statusFilter === 'habis') {
            $query->where('stok', '<=', 0);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_batch', 'like', "%{$search}%")
                  ->orWhereHas('obat', function ($sub) use ($search) {
                      $sub->where('nama_obat', 'like', "%{$search}%")
                          ->orWhere('kode_obat', 'like', "%{$search}%");
                  });
            });
        }

        // Urutkan FEFO: tanggal kedaluwarsa paling dekat di atas
        $batches = $query->orderBy('tanggal_kedaluwarsa', 'asc')
            ->paginate(15)
            ->withQueryString();

        // Metrik Statistik Kedaluwarsa
        $countSudahEd = BatchObat::where('tanggal_kedaluwarsa', '<=', $today)->where('stok', '>', 0)->count();
        $countKritis30 = BatchObat::whereBetween('tanggal_kedaluwarsa', [$today->copy()->addDay(), $date30])->where('stok', '>', 0)->count();
        $countWaspada90 = BatchObat::whereBetween('tanggal_kedaluwarsa', [$date30->copy()->addDay(), $date90])->where('stok', '>', 0)->count();

        // Estimasi nilai aset obat yang berisiko kedaluwarsa (<= 90 hari)
        $nilaiAsetBerisiko = BatchObat::where('tanggal_kedaluwarsa', '<=', $date90)
            ->where('stok', '>', 0)
            ->sum(DB::raw('stok * harga_beli'));

        return view('stok.expired', compact(
            'batches',
            'countSudahEd',
            'countKritis30',
            'countWaspada90',
            'nilaiAsetBerisiko',
            'statusFilter'
        ));
    }
}
