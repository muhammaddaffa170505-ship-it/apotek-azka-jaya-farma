<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\DetailPembelian;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Pemasok;
use App\Models\Pembelian;
use App\Models\PenggantianObat;
use App\Models\TransaksiKeuangan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PembelianController extends Controller
{
    /**
     * Menampilkan daftar seluruh riwayat penerimaan obat dari pemasok.
     */
    public function index(Request $request): View
    {
        $query = Pembelian::with(['pemasok', 'user', 'details']);

        // Filter Pencarian Nomor Faktur
        if ($search = $request->input('search')) {
            $query->where('nomor_faktur', 'like', "%{$search}%");
        }

        // Filter Pemasok
        if ($pemasokId = $request->input('pemasok_id')) {
            $query->where('pemasok_id', $pemasokId);
        }

        // Filter Status Pembayaran
        if ($status = $request->input('status_pembayaran')) {
            if ($status === 'terlambat') {
                $query->where('status_pembayaran', 'belum_lunas')
                    ->whereDate('tanggal_jatuh_tempo', '<', Carbon::today()->toDateString());
            } elseif ($status === 'mendekati_tempo') {
                $query->where('status_pembayaran', 'belum_lunas')
                    ->whereDate('tanggal_jatuh_tempo', '>=', Carbon::today()->toDateString())
                    ->whereDate('tanggal_jatuh_tempo', '<=', Carbon::today()->addDays(Pembelian::dueReminderDays())->toDateString());
            } else {
                $query->where('status_pembayaran', $status);
            }
        }

        // Filter Rentang Tanggal
        if ($dari = $request->input('dari_tanggal')) {
            $query->whereDate('tanggal_pembelian', '>=', $dari);
        }
        if ($sampai = $request->input('sampai_tanggal')) {
            $query->whereDate('tanggal_pembelian', '<=', $sampai);
        }

        $pembelians = $query->latest('tanggal_pembelian')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $pemasoks = Pemasok::where('is_active', true)->orderBy('nama_pemasok', 'asc')->get();

        // Metrik Ringkasan Penerimaan Obat
        $totalFaktur = Pembelian::count();
        $totalBiayaBeli = (float) Pembelian::sum('total_biaya');
        $totalHutang = (float) Pembelian::where('status_pembayaran', 'belum_lunas')->sum('total_biaya');
        $countHutang = Pembelian::where('status_pembayaran', 'belum_lunas')->count();

        $dueReminderDays = Pembelian::dueReminderDays();
        $limitJatuhTempo = Carbon::today()->addDays($dueReminderDays)->toDateString();
        $hutangJatuhTempo = Pembelian::with('pemasok')
            ->where('status_pembayaran', 'belum_lunas')
            ->whereNotNull('tanggal_jatuh_tempo')
            ->whereDate('tanggal_jatuh_tempo', '<=', $limitJatuhTempo)
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->get();

        return view('pembelian.index', compact(
            'pembelians',
            'pemasoks',
            'totalFaktur',
            'totalBiayaBeli',
            'totalHutang',
            'countHutang',
            'dueReminderDays',
            'hutangJatuhTempo'
        ));
    }

    /**
     * Menampilkan formulir pencatatan penerimaan obat baru dari pemasok.
     */
    public function create(): View
    {
        $pemasoks = Pemasok::where('is_active', true)->orderBy('nama_pemasok', 'asc')->get();
        $obats = Obat::where('is_active', true)->with('batches')->orderBy('nama_obat', 'asc')->get();

        // Auto-generate kode pemasok berikutnya untuk modal quick-add pemasok
        $latestPemasok = Pemasok::latest('id')->first();
        $nextNumberPemasok = $latestPemasok ? ($latestPemasok->id + 1) : 1;
        $nextKodePemasok = 'PBF-' . str_pad((string) $nextNumberPemasok, 4, '0', STR_PAD_LEFT);

        // Auto-generate kode obat & daftar golongan untuk modal + Obat Baru
        $nextKodeObat = Obat::generateNextKode();
        $golongans = Obat::GOLONGAN_OPTIONS;
        $dueReminderDays = Pembelian::dueReminderDays();

        // Auto-generate nomor faktur unik: FB-YYYYMMDD-XXXX
        $todayStr = Carbon::today()->format('Ymd');
        $seq = Pembelian::whereDate('tanggal_pembelian', Carbon::today())->count() + 1;
        do {
            $nextFaktur = 'FB-' . $todayStr . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (Pembelian::where('nomor_faktur', $nextFaktur)->exists());

        return view('pembelian.create', compact(
            'pemasoks',
            'obats',
            'nextFaktur',
            'nextKodePemasok',
            'nextKodeObat',
            'golongans',
            'dueReminderDays'
        ));
    }

    /**
     * Menyimpan transaksi penerimaan obat, menambah stok batch, dan mencatat mutasi stok.
     */
    public function store(Request $request): RedirectResponse
    {
        $isLunas = $request->input('status_pembayaran') === 'lunas';
        $isBelumLunas = $request->input('status_pembayaran') === 'belum_lunas';

        $validated = $request->validate([
            'nomor_faktur' => ['required', 'string', 'max:100', 'unique:pembelian,nomor_faktur'],
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'tanggal_pembelian' => ['required', 'date'],
            'status_pembayaran' => ['required', Rule::in(['lunas', 'belum_lunas'])],
            'metode_pembayaran' => [
                'nullable',
                Rule::requiredIf($isLunas),
                Rule::in(['tunai', 'transfer']),
            ],
            'tanggal_jatuh_tempo' => [
                'nullable',
                Rule::requiredIf($isBelumLunas),
                'date',
                'after_or_equal:tanggal_pembelian',
            ],
            'catatan' => ['nullable', 'string', 'max:500'],

            // Validasi Array Item Obat
            'items' => ['required', 'array', 'min:1'],
            'items.*.obat_id' => ['required', 'exists:obat,id'],
            'items.*.nomor_batch' => ['required', 'string', 'max:100'],
            'items.*.tanggal_kedaluwarsa' => ['required', 'date'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli_satuan' => ['required', 'numeric', 'min:0'],
        ], [
            'nomor_faktur.required' => 'Nomor faktur wajib diisi.',
            'nomor_faktur.unique' => 'Nomor faktur ini sudah pernah digunakan.',
            'pemasok_id.required' => 'Pemasok wajib dipilih.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih untuk transaksi lunas.',
            'metode_pembayaran.in' => 'Metode pembayaran harus Tunai atau Transfer.',
            'tanggal_jatuh_tempo.required' => 'Tanggal jatuh tempo wajib diisi untuk transaksi belum lunas.',
            'tanggal_jatuh_tempo.date' => 'Format tanggal jatuh tempo tidak valid.',
            'tanggal_jatuh_tempo.after_or_equal' => 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal faktur.',
            'items.required' => 'Minimal harus ada 1 item obat dalam penerimaan obat.',
            'items.*.obat_id.required' => 'Obat wajib dipilih pada setiap baris.',
            'items.*.nomor_batch.required' => 'Nomor batch wajib diisi.',
            'items.*.tanggal_kedaluwarsa.required' => 'Tanggal kedaluwarsa wajib diisi.',
            'items.*.jumlah.min' => 'Jumlah penerimaan minimal 1 unit.',
        ]);

        $pembelian = DB::transaction(function () use ($validated, $isLunas) {
            $pemasok = Pemasok::findOrFail($validated['pemasok_id']);
            $totalBiaya = 0;

            // 1. Buat record transaksi Penerimaan Obat (tabel pembelian)
            $pembelian = Pembelian::create([
                'nomor_faktur' => $validated['nomor_faktur'],
                'pemasok_id' => $pemasok->id,
                'user_id' => Auth::id(),
                'tanggal_pembelian' => $validated['tanggal_pembelian'],
                'total_biaya' => 0,
                'status_pembayaran' => $validated['status_pembayaran'],
                'tanggal_jatuh_tempo' => $isLunas ? null : $validated['tanggal_jatuh_tempo'],
                'tanggal_pelunasan' => $isLunas ? Carbon::parse($validated['tanggal_pembelian'])->toDateString() : null,
                'metode_pembayaran' => $isLunas ? $validated['metode_pembayaran'] : null,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            // 2. Loop detail item obat yang diterima
            foreach ($validated['items'] as $index => $item) {
                $obat = Obat::lockForUpdate()->findOrFail($item['obat_id']);
                if (!$obat->is_active) {
                    throw ValidationException::withMessages([
                        "items.{$index}.obat_id" => 'Obat "' . $obat->nama_obat . '" berstatus Nonaktif dan tidak dapat dipilih untuk penerimaan baru.',
                    ]);
                }
                $nomorBatch = trim($item['nomor_batch']);
                $jumlah = (int) $item['jumlah'];
                $hargaBeliSatuan = (float) $item['harga_beli_satuan'];
                $subtotal = $jumlah * $hargaBeliSatuan;
                $totalBiaya += $subtotal;

                $batch = BatchObat::where('obat_id', $obat->id)
                    ->where('nomor_batch', $nomorBatch)
                    ->lockForUpdate()
                    ->first();

                if ($batch) {
                    $existingEd = Carbon::parse($batch->tanggal_kedaluwarsa)->toDateString();
                    $incomingEd = Carbon::parse($item['tanggal_kedaluwarsa'])->toDateString();
                    if ($existingEd !== $incomingEd) {
                        throw ValidationException::withMessages([
                            "items.{$index}.tanggal_kedaluwarsa" => "Batch {$nomorBatch} untuk {$obat->nama_obat} sudah terdaftar dengan tanggal kedaluwarsa {$existingEd}. Gunakan nomor batch yang berbeda jika tanggal kedaluwarsanya berbeda.",
                        ]);
                    }

                    $stokSebelum = (int) $batch->stok;
                    $batch->increment('stok', $jumlah);
                    $batch->harga_beli = $hargaBeliSatuan;
                    $batch->save();
                    $batch->refresh();
                    $stokSesudah = (int) $batch->stok;
                } else {
                    $stokSebelum = 0;
                    $batch = BatchObat::create([
                        'obat_id' => $obat->id,
                        'nomor_batch' => $nomorBatch,
                        'tanggal_kedaluwarsa' => $item['tanggal_kedaluwarsa'],
                        'stok' => $jumlah,
                        'harga_beli' => $hargaBeliSatuan,
                    ]);
                    $stokSesudah = $jumlah;
                }

                // Buat baris detail penerimaan
                DetailPembelian::create([
                    'pembelian_id' => $pembelian->id,
                    'obat_id' => $obat->id,
                    'batch_obat_id' => $batch->id,
                    'nomor_batch' => $nomorBatch,
                    'tanggal_kedaluwarsa' => $item['tanggal_kedaluwarsa'],
                    'jumlah' => $jumlah,
                    'harga_beli_satuan' => $hargaBeliSatuan,
                    'subtotal' => $subtotal,
                ]);

                // Sinkronisasi total stok dan harga beli acuan master obat
                $obat->harga_beli = $hargaBeliSatuan;
                $obat->save();
                $obat->recalculateTotalStok();

                // Catat mutasi stok masuk penerimaan
                MutasiStok::create([
                    'obat_id' => $obat->id,
                    'batch_obat_id' => $batch->id,
                    'user_id' => Auth::id(),
                    'jenis_mutasi' => 'pembelian',
                    'jumlah' => $jumlah,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'referensi_tipe' => 'pembelian',
                    'referensi_id' => $pembelian->id,
                    'keterangan' => 'Penerimaan Obat Faktur ' . $pembelian->nomor_faktur . ' dari ' . $pemasok->nama_pemasok,
                ]);
            }

            // 3. Update total biaya penerimaan
            $pembelian->update(['total_biaya' => $totalBiaya]);

            // 4. Catat pengeluaran kas hanya jika faktur langsung dibayar Lunas
            if ($isLunas) {
                $this->recordCashOutflowForPembelian($pembelian, $pemasok->nama_pemasok, $validated['tanggal_pembelian']);
            }

            // 5. Catat log aktivitas
            $statusLabel = $isLunas ? 'Lunas' : 'Belum Lunas (Jatuh Tempo: ' . Carbon::parse($validated['tanggal_jatuh_tempo'])->format('d/m/Y') . ')';
            ActivityLog::record(
                'Penerimaan Obat',
                'Penerimaan',
                'Mencatat penerimaan obat faktur #' . $pembelian->nomor_faktur . ' dari ' . $pemasok->nama_pemasok . ' senilai Rp ' . number_format($totalBiaya, 0, ',', '.') . ' (' . $statusLabel . ')'
            );

            return $pembelian;
        });

        return redirect()->route('penerimaan.show', $pembelian->id)->with(
            'success',
            'Penerimaan obat faktur "' . $pembelian->nomor_faktur . '" berhasil disimpan dan stok obat otomatis bertambah.'
        );
    }

    /**
     * Menampilkan rincian lengkap penerimaan obat.
     */
    public function show(Pembelian $pembelian): View
    {
        $pembelian->load(['pemasok', 'user', 'details.obat', 'details.batch']);

        return view('pembelian.show', compact('pembelian'));
    }

    /**
     * Memperbarui status pelunasan faktur penerimaan obat dan mencatat pengeluaran kas aktual.
     */
    public function pelunasan(Request $request, Pembelian $pembelian): RedirectResponse
    {
        if ($pembelian->status_pembayaran === 'lunas') {
            return back()->with('info', 'Faktur penerimaan #' . $pembelian->nomor_faktur . ' sudah lunas sebelumnya.');
        }

        $validated = $request->validate([
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer'])],
        ]);

        DB::transaction(function () use ($pembelian, $validated) {
            $tanggalLunas = Carbon::today()->toDateString();

            $pembelian->update([
                'status_pembayaran' => 'lunas',
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'tanggal_pelunasan' => $tanggalLunas,
            ]);

            $this->recordCashOutflowForPembelian(
                $pembelian->fresh(),
                $pembelian->pemasok->nama_pemasok ?? 'Pemasok',
                $tanggalLunas,
                'Pelunasan faktur '
            );

            ActivityLog::record(
                'Pelunasan Penerimaan',
                'Penerimaan',
                'Melunasi faktur penerimaan #' . $pembelian->nomor_faktur . ' senilai Rp ' . number_format($pembelian->total_biaya, 0, ',', '.') . ' (' . ucfirst($validated['metode_pembayaran']) . ')'
            );
        });

        return redirect()->route('penerimaan.show', $pembelian->id)->with(
            'success',
            'Faktur penerimaan #' . $pembelian->nomor_faktur . ' berhasil ditandai Lunas.'
        );
    }

    /**
     * Mencatat pengeluaran kas pada tabel transaksi_keuangan hanya ketika faktur benar-benar dibayar.
     */
    private function recordCashOutflowForPembelian(Pembelian $pembelian, string $namaPemasok, string $tanggal, string $prefix = 'Pembayaran lunas faktur '): void
    {
        $alreadyRecorded = TransaksiKeuangan::where('referensi_tipe', 'pembelian')
            ->where('referensi_id', $pembelian->id)
            ->exists();

        if ($alreadyRecorded || ! $pembelian->metode_pembayaran) {
            return;
        }

        $dateCode = Carbon::parse($tanggal)->format('Ymd');
        $seq = TransaksiKeuangan::whereDate('tanggal', $tanggal)->count() + 1;
        do {
            $kodeTransaksi = 'KAS-OUT-' . $dateCode . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (TransaksiKeuangan::where('kode_transaksi', $kodeTransaksi)->exists());

        TransaksiKeuangan::create([
            'kode_transaksi' => $kodeTransaksi,
            'user_id' => Auth::id(),
            'jenis' => 'pengeluaran',
            'kategori' => 'Pembelian Obat',
            'nominal' => $pembelian->total_biaya,
            'tanggal' => Carbon::parse($tanggal)->toDateString(),
            'metode_pembayaran' => $pembelian->metode_pembayaran,
            'referensi_tipe' => 'pembelian',
            'referensi_id' => $pembelian->id,
            'keterangan' => $prefix . $pembelian->nomor_faktur . ' ke ' . $namaPemasok,
        ]);
    }

    /**
     * Menampilkan bukti penerimaan obat dalam format ramah cetak (print view).
     */
    public function cetak(Pembelian $pembelian): View
    {
        $pembelian->load(['pemasok', 'user', 'details.obat', 'details.batch']);

        return view('pembelian.cetak', compact('pembelian'));
    }

    /**
     * Memproses Penggantian Barang Rusak dari Pemasok (Garansi / Retur Tanpa Faktur Pembelian).
     * - Mengurangi barang rusak (jika dipilih)
     * - Menambah barang pengganti tanpa membuat faktur pembelian baru
     * - Tidak mempengaruhi laporan keuangan
     */
    public function simpanPenggantian(Request $request): RedirectResponse
    {
        if (! $request->filled('alasan') && $request->filled('alasan_penggantian')) {
            $request->merge(['alasan' => $request->input('alasan_penggantian')]);
        }

        $validated = $request->validate([
            'obat_id' => ['required', 'exists:obat,id'],
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'nomor_faktur_asal' => ['nullable', 'string', 'max:100'],
            'batch_rusak_id' => ['nullable', 'exists:batch_obat,id'],
            'jumlah_rusak' => ['required', 'integer', 'min:0'],
            'kurangi_stok_rusak' => ['nullable'],
            'nomor_batch_pengganti' => ['required', 'string', 'max:100'],
            'tanggal_kedaluwarsa_pengganti' => ['required', 'date', 'after:today'],
            'jumlah_pengganti' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'obat_id.required' => 'Obat wajib dipilih.',
            'pemasok_id.required' => 'Pemasok wajib dipilih.',
            'nomor_batch_pengganti.required' => 'Nomor batch pengganti wajib diisi.',
            'tanggal_kedaluwarsa_pengganti.required' => 'Tanggal kedaluwarsa barang pengganti wajib diisi.',
            'tanggal_kedaluwarsa_pengganti.after' => 'Tanggal kedaluwarsa pengganti harus di masa mendatang.',
            'jumlah_pengganti.required' => 'Jumlah barang pengganti wajib diisi.',
            'jumlah_pengganti.min' => 'Jumlah barang pengganti minimal 1.',
            'alasan.required' => 'Alasan penggantian barang wajib diisi.',
        ]);

        $kurangiStokRusak = $request->boolean('kurangi_stok_rusak', true);
        $jumlahRusak = (int) $validated['jumlah_rusak'];
        $jumlahPengganti = (int) $validated['jumlah_pengganti'];

        if ($kurangiStokRusak && $jumlahRusak > 0 && empty($validated['batch_rusak_id'])) {
            throw ValidationException::withMessages([
                'batch_rusak_id' => 'Pilih batch asal barang yang rusak jika opsi kurangi stok fisik dicentang.',
            ]);
        }

        $obat = Obat::findOrFail($validated['obat_id']);
        $pemasok = Pemasok::findOrFail($validated['pemasok_id']);

        DB::transaction(function () use ($validated, $obat, $pemasok, $kurangiStokRusak, $jumlahRusak, $jumlahPengganti) {
            $lockedObat = Obat::where('id', $obat->id)->lockForUpdate()->firstOrFail();

            // 1. Generate nomor penggantian unik GNT-YYYYMMDD-XXXX
            $dateStr = Carbon::today()->format('Ymd');
            $count = PenggantianObat::whereDate('created_at', Carbon::today())->count();
            $nomorPenggantian = 'GNT-' . $dateStr . '-' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
            while (PenggantianObat::where('nomor_penggantian', $nomorPenggantian)->exists()) {
                $count++;
                $nomorPenggantian = 'GNT-' . $dateStr . '-' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
            }

            $mutasiRusakId = null;
            $batchRusak = null;

            // 2. Potong stok barang rusak jika ada dan opsi aktif
            if ($kurangiStokRusak && $jumlahRusak > 0) {
                $batchRusak = BatchObat::where('id', $validated['batch_rusak_id'])
                    ->where('obat_id', $lockedObat->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($batchRusak->stok < $jumlahRusak) {
                    throw ValidationException::withMessages([
                        'jumlah_rusak' => 'Stok pada batch terpilih hanya tersisa ' . $batchRusak->stok . ' ' . $lockedObat->satuan . ', tidak mencukupi untuk dikembalikan sejumlah ' . $jumlahRusak . '.',
                    ]);
                }

                $stokSebelumRusak = $batchRusak->stok;
                $batchRusak->decrement('stok', $jumlahRusak);
                $batchRusak->refresh();

                $mutasiRusak = MutasiStok::create([
                    'obat_id' => $lockedObat->id,
                    'batch_obat_id' => $batchRusak->id,
                    'user_id' => Auth::id(),
                    'jenis_mutasi' => 'rusak',
                    'jumlah' => -$jumlahRusak,
                    'stok_sebelum' => $stokSebelumRusak,
                    'stok_sesudah' => $batchRusak->stok,
                    'referensi_tipe' => 'penggantian_obat',
                    'referensi_id' => null,
                    'keterangan' => 'Pengembalian barang rusak ke pemasok ' . $pemasok->nama_pemasok . ': ' . $validated['alasan'],
                ]);
                $mutasiRusakId = $mutasiRusak->id;
            }

            // 3. Masukkan stok barang pengganti
            $nomorBatchPengganti = trim($validated['nomor_batch_pengganti']);
            $tglExpPengganti = Carbon::parse($validated['tanggal_kedaluwarsa_pengganti'])->toDateString();

            $batchPengganti = BatchObat::where('obat_id', $lockedObat->id)
                ->where('nomor_batch', $nomorBatchPengganti)
                ->lockForUpdate()
                ->first();

            if ($batchPengganti) {
                if ($batchPengganti->tanggal_kedaluwarsa->toDateString() !== $tglExpPengganti) {
                    throw ValidationException::withMessages([
                        'tanggal_kedaluwarsa_pengganti' => 'Nomor batch ' . $nomorBatchPengganti . ' sudah ada di sistem dengan tanggal kedaluwarsa ' . $batchPengganti->tanggal_kedaluwarsa->format('d/m/Y') . '. Sesuaikan tanggal kedaluwarsa atau gunakan nomor batch baru.',
                    ]);
                }
                $stokSebelumPengganti = $batchPengganti->stok;
                $batchPengganti->increment('stok', $jumlahPengganti);
                $batchPengganti->refresh();
                $stokSesudahPengganti = $batchPengganti->stok;
            } else {
                $stokSebelumPengganti = 0;
                $batchPengganti = BatchObat::create([
                    'obat_id' => $lockedObat->id,
                    'nomor_batch' => $nomorBatchPengganti,
                    'tanggal_kedaluwarsa' => $tglExpPengganti,
                    'stok' => $jumlahPengganti,
                    'harga_beli' => $lockedObat->harga_beli,
                    'is_active' => true,
                ]);
                $stokSesudahPengganti = $jumlahPengganti;
            }

            // 4. Update total stok master obat
            $lockedObat->recalculateTotalStok();

            // 5. Catat Mutasi Masuk
            $mutasiMasuk = MutasiStok::create([
                'obat_id' => $lockedObat->id,
                'batch_obat_id' => $batchPengganti->id,
                'user_id' => Auth::id(),
                'jenis_mutasi' => 'masuk',
                'jumlah' => $jumlahPengganti,
                'stok_sebelum' => $stokSebelumPengganti,
                'stok_sesudah' => $stokSesudahPengganti,
                'referensi_tipe' => 'penggantian_obat',
                'referensi_id' => null,
                'keterangan' => 'Penerimaan barang pengganti garansi dari pemasok ' . $pemasok->nama_pemasok . ' (Batch: ' . $nomorBatchPengganti . ')',
            ]);

            // 6. Simpan Record Penggantian Obat
            $penggantian = PenggantianObat::create([
                'nomor_penggantian' => $nomorPenggantian,
                'obat_id' => $lockedObat->id,
                'pemasok_id' => $pemasok->id,
                'user_id' => Auth::id(),
                'batch_rusak_id' => $batchRusak?->id,
                'tanggal_penggantian' => Carbon::today()->toDateString(),
                'jumlah_rusak' => $jumlahRusak,
                'kurangi_stok_rusak' => $kurangiStokRusak,
                'nomor_faktur_asal' => $validated['nomor_faktur_asal'] ?? null,
                'batch_pengganti_id' => $batchPengganti->id,
                'nomor_batch_pengganti' => $nomorBatchPengganti,
                'tanggal_kedaluwarsa_pengganti' => $tglExpPengganti,
                'jumlah_pengganti' => $jumlahPengganti,
                'alasan' => $validated['alasan'],
                'keterangan' => $validated['keterangan'] ?? null,
                'status' => 'selesai',
            ]);

            // Hubungkan referensi_id mutasi ke ID penggantian
            if ($mutasiRusakId) {
                MutasiStok::where('id', $mutasiRusakId)->update(['referensi_id' => $penggantian->id]);
            }
            $mutasiMasuk->update(['referensi_id' => $penggantian->id]);

            // 7. Catat Audit Trail
            ActivityLog::record(
                'Penggantian Barang',
                'Penerimaan',
                'Penggantian barang ' . $lockedObat->nama_obat . ' (' . $nomorPenggantian . ') dari pemasok ' . $pemasok->nama_pemasok . '. Rusak: ' . $jumlahRusak . ', Pengganti: ' . $jumlahPengganti . ' (Batch ' . $nomorBatchPengganti . ').'
            );
        });

        return redirect()->route('penerimaan.index')->with(
            'success',
            'Penggantian barang dari pemasok ' . $pemasok->nama_pemasok . ' untuk obat "' . $obat->nama_obat . '" berhasil dicatat dan stok pengganti otomatis ditambahkan.'
        );
    }
}
