<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\DetailPembelian;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Pemasok;
use App\Models\PenggantianObat;
use App\Models\PenyesuaianStok;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StokController extends Controller
{
    /**
     * Halaman terpadu Monitoring Stok & FEFO (Ringkasan Stok Obat, Daftar Batch FEFO, dan Riwayat Mutasi).
     */
    public function monitoring(Request $request): View
    {
        $activeTab = $request->input('tab', 'stok');
        if (!in_array($activeTab, ['stok', 'batch', 'riwayat'], true)) {
            $activeTab = 'stok';
        }

        $today = Carbon::today();
        $date30 = $today->copy()->addDays(30)->toDateString();
        $date90 = $today->copy()->addDays(90)->toDateString();

        // Metrik Global Monitoring Stok & FEFO
        $totalJenisObat = Obat::where('is_active', true)->count();
        $totalStokFisik = (int) BatchObat::available()->sum('stok');
        $totalStokLayak = (int) BatchObat::available()->notExpired()->sum('stok');
        $totalStokKedaluwarsa = (int) BatchObat::available()->expired()->sum('stok');

        $totalStokMenipis = Obat::where('is_active', true)
            ->where('total_stok', '>', 0)
            ->whereColumn('total_stok', '<=', 'stok_minimum')
            ->count();
        $totalStokHabis = Obat::where('is_active', true)
            ->where('total_stok', '<=', 0)
            ->count();

        $countSudahEd = BatchObat::available()->expired()->count();
        $countKritis30 = BatchObat::available()->expiringSoon(30)->count();
        $countWaspada90 = BatchObat::available()
            ->whereDate('tanggal_kedaluwarsa', '>', $date30)
            ->whereDate('tanggal_kedaluwarsa', '<=', $date90)
            ->count();

        // Tab 1: Ringkasan Stok per Obat (tetap tampilkan obat Nonaktif jika masih memiliki stok/batch)
        $obatQuery = Obat::with([
            'activeBatches' => fn ($q) => $q->fefo(),
        ])->where(function ($q) {
            $q->where('is_active', true)
              ->orWhere('total_stok', '>', 0)
              ->orWhereHas('batches', fn ($b) => $b->where('stok', '>', 0));
        });

        if ($searchStok = $request->input('search_stok')) {
            $obatQuery->where(function ($q) use ($searchStok) {
                $q->where('nama_obat', 'like', "%{$searchStok}%")
                  ->orWhere('kode_obat', 'like', "%{$searchStok}%")
                  ->orWhere('lokasi_rak', 'like', "%{$searchStok}%");
            });
        }

        $statusStok = $request->input('status_stok');
        if ($statusStok === 'habis') {
            $obatQuery->where('total_stok', '<=', 0);
        } elseif ($statusStok === 'menipis') {
            $obatQuery->where('total_stok', '>', 0)->whereColumn('total_stok', '<=', 'stok_minimum');
        } elseif ($statusStok === 'aman') {
            $obatQuery->whereColumn('total_stok', '>', 'stok_minimum');
        } elseif ($statusStok === 'ada_ed') {
            $obatQuery->whereHas('batches', fn ($q) => $q->available()->expired());
        }

        $obats = $obatQuery->orderBy('nama_obat', 'asc')
            ->paginate(15, ['*'], 'stok_page')
            ->withQueryString();

        // Tab 2: Daftar Batch & Prioritas FEFO
        $batchQuery = BatchObat::with('obat');
        $statusBatch = $request->input('status_batch', 'semua_aktif');

        if ($statusBatch === 'sudah_ed') {
            $batchQuery->available()->expired();
        } elseif ($statusBatch === 'kritis_30') {
            $batchQuery->available()->expiringSoon(30);
        } elseif ($statusBatch === 'waspada_90') {
            $batchQuery->available()->whereDate('tanggal_kedaluwarsa', '<=', $date90);
        } elseif ($statusBatch === 'habis') {
            $batchQuery->where('stok', '<=', 0);
        } else {
            $statusBatch = 'semua_aktif';
            $batchQuery->available();
        }

        if ($searchBatch = $request->input('search_batch')) {
            $batchQuery->where(function ($q) use ($searchBatch) {
                $q->where('nomor_batch', 'like', "%{$searchBatch}%")
                  ->orWhereHas('obat', function ($sub) use ($searchBatch) {
                      $sub->where('nama_obat', 'like', "%{$searchBatch}%")
                          ->orWhere('kode_obat', 'like', "%{$searchBatch}%");
                  });
            });
        }

        $batches = $batchQuery->fefo()
            ->paginate(15, ['*'], 'batch_page')
            ->withQueryString();

        // Tab 3: Riwayat Mutasi Stok (Kartu Stok)
        $mutasiQuery = MutasiStok::with(['obat', 'batch', 'user']);

        if ($obatIdFilter = $request->input('obat_id')) {
            $mutasiQuery->where('obat_id', $obatIdFilter);
        }
        if ($jenisMutasi = $request->input('jenis_mutasi')) {
            $mutasiQuery->where('jenis_mutasi', $jenisMutasi);
        }
        if ($dari = $request->input('dari_tanggal')) {
            $mutasiQuery->whereDate('created_at', '>=', $dari);
        }
        if ($sampai = $request->input('sampai_tanggal')) {
            $mutasiQuery->whereDate('created_at', '<=', $sampai);
        }

        $mutasis = $mutasiQuery->latest('id')
            ->paginate(15, ['*'], 'riwayat_page')
            ->withQueryString();

        $allObats = Obat::orderBy('nama_obat', 'asc')->get();

        return view('stok.monitoring', compact(
            'activeTab',
            'totalJenisObat',
            'totalStokFisik',
            'totalStokLayak',
            'totalStokKedaluwarsa',
            'totalStokMenipis',
            'totalStokHabis',
            'countSudahEd',
            'countKritis30',
            'countWaspada90',
            'obats',
            'batches',
            'statusBatch',
            'mutasis',
            'allObats'
        ));
    }

    /**
     * Halaman Penyesuaian Stok (Opname): form input opname + riwayat & persetujuan.
     */
    public function opname(Request $request): View
    {
        $obats = Obat::where(function ($q) {
                $q->where('is_active', true)
                  ->orWhere('total_stok', '>', 0)
                  ->orWhereHas('batches', fn ($b) => $b->where('stok', '>', 0));
            })
            ->with(['batches' => fn ($q) => $q->fefo()])
            ->orderBy('nama_obat', 'asc')
            ->get();

        $pemasoks = Pemasok::where('is_active', true)->orderBy('nama_pemasok', 'asc')->get();

        $selectedObatId = $request->input('obat_id');
        $selectedBatchId = $request->input('batch_id');
        $activeTab = $request->input('tab', 'opname');

        $opnameQuery = PenyesuaianStok::with(['obat', 'batch', 'user', 'approver'])->latest('id');

        if ($status = $request->input('status')) {
            $opnameQuery->where('status', $status);
        }
        if ($filterObat = $request->input('filter_obat_id')) {
            $opnameQuery->where('obat_id', $filterObat);
        }
        if ($dari = $request->input('dari_tanggal')) {
            $opnameQuery->whereDate('tanggal_opname', '>=', $dari);
        }
        if ($sampai = $request->input('sampai_tanggal')) {
            $opnameQuery->whereDate('tanggal_opname', '<=', $sampai);
        }

        $opnames = $opnameQuery->paginate(15, ['*'], 'opname_page')->withQueryString();
        $pendingCount = PenyesuaianStok::where('status', 'menunggu')->count();

        // Riwayat Opname Rusak/Kurang yang belum lunas diganti pemasok (untuk dropdown Form 4)
        $rawOpnames = PenyesuaianStok::with(['obat', 'batch', 'penggantians'])
            ->where('status', 'disetujui')
            ->where(function ($q) {
                $q->where('selisih', '<', 0)
                  ->orWhere('jenis_penyesuaian', 'rusak');
            })
            ->latest('id')
            ->get();

        $opnameRusaks = $rawOpnames->filter(function ($op) {
            return $op->sisaBelumDiganti() > 0;
        })->map(function ($op) {
            $detail = DetailPembelian::with('pembelian.pemasok')
                ->where('batch_obat_id', $op->batch_obat_id)
                ->first();

            $pemasok = $detail?->pembelian?->pemasok;

            $op->pemasok_terkait_id = $pemasok?->id ?? null;
            $op->pemasok_terkait_nama = $pemasok?->nama_pemasok ?? null;
            $op->rusak_total = abs((int) $op->selisih);
            $op->sudah_diganti_total = $op->totalDiganti();
            $op->sisa_belum_diganti = $op->sisaBelumDiganti();

            return $op;
        })->values();

        // Riwayat Penggantian Barang dari Pemasok
        $penggantianQuery = PenggantianObat::with(['obat', 'pemasok', 'user', 'batchRusak', 'batchPengganti', 'penyesuaianStok'])->latest('id');
        if ($filterPemasok = $request->input('filter_pemasok_id')) {
            $penggantianQuery->where('pemasok_id', $filterPemasok);
        }
        if ($filterObat) {
            $penggantianQuery->where('obat_id', $filterObat);
        }
        $penggantians = $penggantianQuery->paginate(15, ['*'], 'penggantian_page')->withQueryString();

        return view('stok.opname', compact(
            'obats',
            'pemasoks',
            'opnameRusaks',
            'selectedObatId',
            'selectedBatchId',
            'activeTab',
            'opnames',
            'penggantians',
            'pendingCount'
        ));
    }

    /**
     * Menyimpan hasil penyesuaian stok (opname).
     * Pemilik -> otomatis disetujui & memperbarui stok; Admin/Kasir -> menunggu persetujuan Pemilik.
     */
    public function simpanOpname(Request $request): RedirectResponse
    {
        if (! $request->filled('alasan') && $request->filled('alasan_opname')) {
            $request->merge(['alasan' => $request->input('alasan_opname')]);
        }

        $validated = $request->validate([
            'obat_id' => ['required', 'exists:obat,id'],
            'batch_obat_id' => ['required', 'exists:batch_obat,id'],
            'tanggal_opname' => ['required', 'date'],
            'stok_fisik' => ['required', 'integer', 'min:0'],
            'jenis_penyesuaian' => ['required', Rule::in(['opname', 'rusak', 'kedaluwarsa', 'hilang', 'lainnya'])],
            'alasan' => ['required', 'string', 'max:500'],
        ], [
            'obat_id.required' => 'Obat wajib dipilih.',
            'batch_obat_id.required' => 'Batch obat wajib dipilih.',
            'tanggal_opname.required' => 'Tanggal opname wajib diisi.',
            'stok_fisik.required' => 'Jumlah stok fisik wajib diisi.',
            'stok_fisik.min' => 'Jumlah stok fisik tidak boleh negatif.',
            'jenis_penyesuaian.required' => 'Jenis penyesuaian wajib dipilih.',
            'alasan.required' => 'Alasan penyesuaian stok wajib diisi.',
        ]);

        $isPemilik = Auth::user()?->isPemilik() ?? false;

        $opname = DB::transaction(function () use ($validated, $isPemilik) {
            $obat = Obat::lockForUpdate()->findOrFail($validated['obat_id']);
            $batch = BatchObat::where('obat_id', $obat->id)
                ->lockForUpdate()
                ->findOrFail($validated['batch_obat_id']);

            $stokSistem = (int) $batch->stok;
            $stokFisik = (int) $validated['stok_fisik'];
            $selisih = $stokFisik - $stokSistem;

            if ($selisih === 0) {
                throw ValidationException::withMessages([
                    'stok_fisik' => 'Stok fisik (' . $stokFisik . ') sama dengan stok sistem (' . $stokSistem . '). Tidak ada selisih untuk disesuaikan.',
                ]);
            }

            $todayStr = Carbon::parse($validated['tanggal_opname'])->format('Ymd');
            $seq = PenyesuaianStok::whereDate('tanggal_opname', $validated['tanggal_opname'])->count() + 1;
            do {
                $kodeOpname = 'OPN-' . $todayStr . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PenyesuaianStok::where('kode_opname', $kodeOpname)->exists());

            $opname = PenyesuaianStok::create([
                'kode_opname' => $kodeOpname,
                'obat_id' => $obat->id,
                'batch_obat_id' => $batch->id,
                'user_id' => Auth::id(),
                'tanggal_opname' => $validated['tanggal_opname'],
                'stok_sistem' => $stokSistem,
                'stok_fisik' => $stokFisik,
                'selisih' => $selisih,
                'jenis_penyesuaian' => $validated['jenis_penyesuaian'],
                'alasan' => $validated['alasan'],
                'status' => $isPemilik ? 'disetujui' : 'menunggu',
                'disetujui_oleh' => $isPemilik ? Auth::id() : null,
                'disetujui_pada' => $isPemilik ? now() : null,
                'catatan_persetujuan' => $isPemilik ? 'Disetujui langsung oleh Pemilik saat pencatatan opname.' : null,
            ]);

            if ($isPemilik) {
                $this->applyApprovedOpname($opname, $obat, $batch);
            } else {
                ActivityLog::record(
                    'Pengajuan Opname Stok',
                    'Stok',
                    'Mengajukan opname #' . $kodeOpname . ' untuk ' . $obat->nama_obat . ' (Batch ' . $batch->nomor_batch . '): sistem ' . $stokSistem . ' -> fisik ' . $stokFisik . ' (selisih ' . ($selisih > 0 ? '+' . $selisih : $selisih) . '). Alasan: ' . $validated['alasan']
                );
            }

            return $opname;
        });

        $msg = $isPemilik
            ? 'Penyesuaian stok #' . $opname->kode_opname . ' berhasil disimpan, disetujui, dan stok telah diperbarui.'
            : 'Pengajuan penyesuaian stok #' . $opname->kode_opname . ' berhasil dikirim dan menunggu persetujuan Pemilik.';

        return redirect()->route('stok.opname')->with('success', $msg);
    }

    /**
     * Menyetujui pengajuan penyesuaian stok (Khusus Pemilik) dan memperbarui saldo stok batch.
     */
    public function setujuiOpname(Request $request, PenyesuaianStok $opname): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_persetujuan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($opname->status !== 'menunggu') {
            return back()->with('info', 'Pengajuan opname #' . $opname->kode_opname . ' sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($opname, $validated) {
            $lockedOpname = PenyesuaianStok::lockForUpdate()->findOrFail($opname->id);
            if ($lockedOpname->status !== 'menunggu') {
                return;
            }

            $obat = Obat::lockForUpdate()->findOrFail($lockedOpname->obat_id);
            $batch = BatchObat::lockForUpdate()->findOrFail($lockedOpname->batch_obat_id);

            $stokSistemSekarang = (int) $batch->stok;
            $selisihAktual = $lockedOpname->stok_fisik - $stokSistemSekarang;

            $lockedOpname->update([
                'stok_sistem' => $stokSistemSekarang,
                'selisih' => $selisihAktual,
                'status' => 'disetujui',
                'disetujui_oleh' => Auth::id(),
                'disetujui_pada' => now(),
                'catatan_persetujuan' => $validated['catatan_persetujuan'] ?? 'Disetujui oleh Pemilik.',
            ]);

            $this->applyApprovedOpname($lockedOpname, $obat, $batch);
        });

        return redirect()->route('stok.opname')->with(
            'success',
            'Penyesuaian stok #' . $opname->kode_opname . ' telah disetujui dan persediaan obat telah diperbarui.'
        );
    }

    /**
     * Menolak pengajuan penyesuaian stok (Khusus Pemilik).
     */
    public function tolakOpname(Request $request, PenyesuaianStok $opname): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_persetujuan' => ['required', 'string', 'max:255'],
        ], [
            'catatan_persetujuan.required' => 'Alasan penolakan opname wajib diisi.',
        ]);

        if ($opname->status !== 'menunggu') {
            return back()->with('info', 'Pengajuan opname #' . $opname->kode_opname . ' sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($opname, $validated) {
            $lockedOpname = PenyesuaianStok::with(['obat', 'batch'])->lockForUpdate()->findOrFail($opname->id);
            if ($lockedOpname->status !== 'menunggu') {
                return;
            }

            $lockedOpname->update([
                'status' => 'ditolak',
                'disetujui_oleh' => Auth::id(),
                'disetujui_pada' => now(),
                'catatan_persetujuan' => $validated['catatan_persetujuan'],
            ]);

            ActivityLog::record(
                'Penolakan Opname Stok',
                'Stok',
                'Menolak opname #' . $lockedOpname->kode_opname . ' (' . ($lockedOpname->obat->nama_obat ?? '-') . '). Alasan: ' . $validated['catatan_persetujuan']
            );
        });

        return redirect()->route('stok.opname')->with(
            'success',
            'Pengajuan penyesuaian stok #' . $opname->kode_opname . ' telah ditolak.'
        );
    }

    /**
     * Menerapkan perubahan stok batch & kartu mutasi untuk opname yang disetujui.
     */
    private function applyApprovedOpname(PenyesuaianStok $opname, Obat $obat, BatchObat $batch): void
    {
        $stokSebelum = (int) $batch->stok;
        $stokSesudah = (int) $opname->stok_fisik;
        $selisih = $stokSesudah - $stokSebelum;

        $batch->update(['stok' => $stokSesudah]);
        $obat->recalculateTotalStok();

        $jenisMutasi = match ($opname->jenis_penyesuaian) {
            'kedaluwarsa' => 'kedaluwarsa',
            'rusak' => 'rusak',
            default => 'penyesuaian',
        };

        MutasiStok::create([
            'obat_id' => $obat->id,
            'batch_obat_id' => $batch->id,
            'user_id' => $opname->user_id,
            'jenis_mutasi' => $jenisMutasi,
            'jumlah' => $selisih,
            'stok_sebelum' => $stokSebelum,
            'stok_sesudah' => $stokSesudah,
            'referensi_tipe' => 'opname',
            'referensi_id' => $opname->id,
            'keterangan' => '[' . $opname->kode_opname . '] ' . $opname->alasan,
        ]);

        ActivityLog::record(
            'Persetujuan Opname Stok',
            'Stok',
            'Opname #' . $opname->kode_opname . ' disetujui untuk ' . $obat->nama_obat . ' (Batch ' . $batch->nomor_batch . '): ' . $stokSebelum . ' -> ' . $stokSesudah . ' (selisih ' . ($selisih > 0 ? '+' . $selisih : $selisih) . '). Alasan: ' . $opname->alasan
        );
    }

    /**
     * Memproses Penggantian Barang dari Pemasok melalui Halaman Penyesuaian Stok (Opname).
     * - Berdasarkan riwayat Opname barang rusak yang sudah disetujui.
     * - Memasukkan barang pengganti sebagai batch baru tanpa mengurangi stok rusak dua kali.
     * - Menghitung ulang total stok master obat secara konsisten.
     * - Tanpa membuat faktur pembelian baru & tanpa membebani laporan keuangan.
     */
    public function simpanPenggantian(Request $request): RedirectResponse
    {
        $keterangan = $request->input('keterangan') ?: ($request->input('alasan') ?: $request->input('alasan_penggantian'));
        if ($keterangan) {
            $request->merge(['keterangan' => $keterangan]);
        }

        $validated = $request->validate([
            'penyesuaian_stok_id' => ['required', 'exists:penyesuaian_stok,id'],
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'jumlah_pengganti' => ['required', 'integer', 'min:1'],
            'nomor_batch_pengganti' => ['required', 'string', 'max:100'],
            'tanggal_kedaluwarsa_pengganti' => ['required', 'date', 'after:today'],
            'tanggal_penggantian' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'penyesuaian_stok_id.required' => 'Pilih riwayat opname barang rusak terlebih dahulu.',
            'penyesuaian_stok_id.exists' => 'Data riwayat opname barang rusak tidak valid.',
            'pemasok_id.required' => 'Pemasok wajib dipilih.',
            'jumlah_pengganti.required' => 'Jumlah barang pengganti yang diterima wajib diisi.',
            'jumlah_pengganti.min' => 'Jumlah barang pengganti minimal 1 unit.',
            'nomor_batch_pengganti.required' => 'Nomor batch barang pengganti wajib diisi.',
            'tanggal_kedaluwarsa_pengganti.required' => 'Tanggal kedaluwarsa barang pengganti wajib diisi.',
            'tanggal_kedaluwarsa_pengganti.after' => 'Tanggal kedaluwarsa barang pengganti harus di masa mendatang.',
            'tanggal_penggantian.required' => 'Tanggal penerimaan barang pengganti wajib diisi.',
        ]);

        $jumlahPengganti = (int) $validated['jumlah_pengganti'];
        $pemasok = Pemasok::findOrFail($validated['pemasok_id']);

        $penggantian = DB::transaction(function () use ($validated, $jumlahPengganti, $pemasok) {
            // 1. Kunci dan validasi riwayat opname sumber
            $opname = PenyesuaianStok::with(['obat', 'batch'])
                ->lockForUpdate()
                ->findOrFail($validated['penyesuaian_stok_id']);

            if ($opname->status !== 'disetujui') {
                throw ValidationException::withMessages([
                    'penyesuaian_stok_id' => 'Riwayat opname #' . $opname->kode_opname . ' belum disetujui oleh Pemilik.',
                ]);
            }

            $rusakTotal = abs((int) $opname->selisih);
            $sudahDiganti = (int) PenggantianObat::where('penyesuaian_stok_id', $opname->id)->sum('jumlah_pengganti');
            $sisaBolehDiganti = $rusakTotal - $sudahDiganti;

            if ($sisaBolehDiganti <= 0) {
                throw ValidationException::withMessages([
                    'penyesuaian_stok_id' => 'Seluruh barang rusak pada riwayat opname #' . $opname->kode_opname . ' (' . $rusakTotal . ' ' . $opname->obat->satuan . ') sudah diterima penggantiannya secara penuh.',
                ]);
            }

            if ($jumlahPengganti > $sisaBolehDiganti) {
                throw ValidationException::withMessages([
                    'jumlah_pengganti' => 'Jumlah barang pengganti (' . $jumlahPengganti . ' ' . $opname->obat->satuan . ') melebihi sisa penggantian yang belum diterima (' . $sisaBolehDiganti . ' ' . $opname->obat->satuan . ').',
                ]);
            }

            // 2. Kunci data master obat
            $lockedObat = Obat::lockForUpdate()->findOrFail($opname->obat_id);

            // 3. Generate nomor transaksi unik: GNT-YYYYMMDD-XXXX
            $dateStr = Carbon::parse($validated['tanggal_penggantian'])->format('Ymd');
            $count = PenggantianObat::whereDate('tanggal_penggantian', $validated['tanggal_penggantian'])->count() + 1;
            do {
                $nomorPenggantian = 'GNT-' . $dateStr . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
                $count++;
            } while (PenggantianObat::where('nomor_penggantian', $nomorPenggantian)->exists());

            // 4. Masukkan barang pengganti sebagai batch baru persediaan (stok rusak TIDAK dikurangi lagi karena sudah dipotong saat opname disetujui)
            $nomorBatchPengganti = trim($validated['nomor_batch_pengganti']);
            $tglExpPengganti = Carbon::parse($validated['tanggal_kedaluwarsa_pengganti'])->toDateString();

            $batchPengganti = BatchObat::where('obat_id', $lockedObat->id)
                ->where('nomor_batch', $nomorBatchPengganti)
                ->lockForUpdate()
                ->first();

            if ($batchPengganti) {
                if ($batchPengganti->tanggal_kedaluwarsa->toDateString() !== $tglExpPengganti) {
                    throw ValidationException::withMessages([
                        'tanggal_kedaluwarsa_pengganti' => 'Nomor batch ' . $nomorBatchPengganti . ' sudah terdaftar dengan tanggal kedaluwarsa berbeda (' . $batchPengganti->tanggal_kedaluwarsa->format('d/m/Y') . '). Sesuaikan tanggal kedaluwarsa atau gunakan nomor batch baru.',
                    ]);
                }
                $stokSebelumPengganti = (int) $batchPengganti->stok;
                $batchPengganti->increment('stok', $jumlahPengganti);
                $batchPengganti->refresh();
                $stokSesudahPengganti = (int) $batchPengganti->stok;
            } else {
                $stokSebelumPengganti = 0;
                $batchPengganti = BatchObat::create([
                    'obat_id' => $lockedObat->id,
                    'nomor_batch' => $nomorBatchPengganti,
                    'tanggal_kedaluwarsa' => $tglExpPengganti,
                    'stok' => $jumlahPengganti,
                    'harga_beli' => $opname->batch?->harga_beli ?? $lockedObat->harga_beli ?? 0,
                    'is_active' => true,
                ]);
                $stokSesudahPengganti = $jumlahPengganti;
            }

            // 5. Hitung ulang total stok master obat
            $lockedObat->recalculateTotalStok();

            // 6. Simpan record PenggantianObat
            $catatanText = $validated['keterangan'] ?? 'Penerimaan barang pengganti dari pemasok ' . $pemasok->nama_pemasok;
            $recordPenggantian = PenggantianObat::create([
                'nomor_penggantian' => $nomorPenggantian,
                'penyesuaian_stok_id' => $opname->id,
                'obat_id' => $lockedObat->id,
                'pemasok_id' => $pemasok->id,
                'user_id' => Auth::id(),
                'batch_rusak_id' => $opname->batch_obat_id,
                'tanggal_penggantian' => $validated['tanggal_penggantian'],
                'jumlah_rusak' => $rusakTotal,
                'kurangi_stok_rusak' => false, // Stok rusak sudah dipotong saat Opname disetujui!
                'nomor_faktur_asal' => $opname->kode_opname,
                'batch_pengganti_id' => $batchPengganti->id,
                'nomor_batch_pengganti' => $nomorBatchPengganti,
                'tanggal_kedaluwarsa_pengganti' => $tglExpPengganti,
                'jumlah_pengganti' => $jumlahPengganti,
                'alasan' => $catatanText,
                'keterangan' => $validated['keterangan'] ?? null,
                'status' => 'selesai',
            ]);

            // 7. Catat mutasi stok penambahan barang pengganti (masuk)
            MutasiStok::create([
                'obat_id' => $lockedObat->id,
                'batch_obat_id' => $batchPengganti->id,
                'user_id' => Auth::id(),
                'jenis_mutasi' => 'masuk',
                'jumlah' => $jumlahPengganti,
                'stok_sebelum' => $stokSebelumPengganti,
                'stok_sesudah' => $stokSesudahPengganti,
                'referensi_tipe' => 'penggantian_obat',
                'referensi_id' => $recordPenggantian->id,
                'keterangan' => '[' . $nomorPenggantian . '] Barang pengganti dari pemasok ' . $pemasok->nama_pemasok . ' (Ref Opname #' . $opname->kode_opname . '): ' . $catatanText,
            ]);

            // 8. Catat Activity Log
            ActivityLog::record(
                'Penggantian Barang Pemasok',
                'Stok',
                'Penerimaan penggantian #' . $nomorPenggantian . ' untuk ' . $lockedObat->nama_obat . ' dari pemasok ' . $pemasok->nama_pemasok . ': ' . $jumlahPengganti . ' ' . $lockedObat->satuan . ' (Batch Baru ' . $nomorBatchPengganti . ', Ref Opname #' . $opname->kode_opname . ').'
            );

            return [
                'record' => $recordPenggantian,
                'opname' => $opname,
                'obat' => $lockedObat,
                'sisa' => $sisaBolehDiganti - $jumlahPengganti,
            ];
        });

        $record = $penggantian['record'];
        $obat = $penggantian['obat'];
        $opname = $penggantian['opname'];
        $sisa = $penggantian['sisa'];

        $infoSisa = $sisa > 0
            ? ' (Sisa barang rusak yang belum diganti: ' . $sisa . ' ' . $obat->satuan . ').'
            : ' (Penggantian untuk opname #' . $opname->kode_opname . ' telah lunas penuh).';

        return redirect()->route('stok.opname', ['tab' => 'penggantian'])->with(
            'success',
            'Penerimaan barang pengganti #' . $record->nomor_penggantian . ' berhasil dicatat. Stok ' . $obat->nama_obat . ' bertambah ' . $jumlahPengganti . ' ' . $obat->satuan . '.' . $infoSisa
        );
    }
}
