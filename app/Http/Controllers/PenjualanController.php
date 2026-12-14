<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\DetailPenjualan;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Penjualan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenjualanController extends Controller
{
    /**
     * Menampilkan riwayat transaksi penjualan kasir (read-only).
     */
    public function index(Request $request): View
    {
        $query = Penjualan::with(['user', 'details.obat']);

        // Filter Pencarian Invoice atau Nama Pelanggan
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_invoice', 'like', "%{$search}%")
                  ->orWhere('nama_pelanggan', 'like', "%{$search}%");
            });
        }

        // Filter Metode Pembayaran
        if ($metode = $request->input('metode_pembayaran')) {
            $query->where('metode_pembayaran', $metode);
        }

        // Filter Status Transaksi
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Filter Kasir / Petugas
        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        // Filter Rentang Tanggal
        if ($dari = $request->input('dari_tanggal')) {
            $query->whereDate('tanggal_penjualan', '>=', $dari);
        }
        if ($sampai = $request->input('sampai_tanggal')) {
            $query->whereDate('tanggal_penjualan', '<=', $sampai);
        }

        $penjualans = $query->latest('tanggal_penjualan')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $kasirs = User::orderBy('name', 'asc')->get();

        // Metrik Statistik Ringkas Penjualan (Hanya transaksi selesai)
        $today = Carbon::today()->toDateString();
        $transaksiHariIni = Penjualan::whereDate('tanggal_penjualan', $today)
            ->where('status', 'selesai')
            ->count();
        $omsetHariIni = (float) Penjualan::whereDate('tanggal_penjualan', $today)
            ->where('status', 'selesai')
            ->sum('total_bayar');
        $totalOmset = (float) Penjualan::where('status', 'selesai')->sum('total_bayar');
        $totalTransaksi = Penjualan::where('status', 'selesai')->count();

        return view('penjualan.index', compact(
            'penjualans',
            'kasirs',
            'transaksiHariIni',
            'omsetHariIni',
            'totalOmset',
            'totalTransaksi'
        ));
    }

    /**
     * Menampilkan antarmuka kasir penjualan baru (POS) dengan stok layak jual (anti-ED).
     */
    public function create(): View
    {
        // Hanya obat aktif yang memiliki stok layak jual (belum kedaluwarsa) > 0
        $obats = Obat::where('is_active', true)
            ->whereHas('usableBatches')
            ->with(['usableBatches'])
            ->orderBy('nama_obat', 'asc')
            ->get()
            ->map(function (Obat $obat) {
                $obat->setAttribute('stok_layak_jual', (int) $obat->usableBatches->sum('stok'));
                return $obat;
            });

        $golongans = Obat::GOLONGAN_OPTIONS;

        // Auto-generate nomor invoice unik: TRX-YYYYMMDD-XXXX
        $todayStr = Carbon::today()->format('Ymd');
        $seq = Penjualan::whereDate('tanggal_penjualan', Carbon::today())->count() + 1;
        do {
            $nextInvoice = 'TRX-' . $todayStr . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (Penjualan::where('nomor_invoice', $nextInvoice)->exists());

        return view('penjualan.create', compact('obats', 'golongans', 'nextInvoice'));
    }

    /**
     * Menyimpan transaksi penjualan kasir dengan alokasi batch FEFO anti-kedaluwarsa & validasi server-side ketat.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_invoice' => ['required', 'string', 'max:100', 'unique:penjualan,nomor_invoice'],
            'nama_pelanggan' => ['nullable', 'string', 'max:255'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer', 'qris'])],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'jumlah_diterima' => ['required_if:metode_pembayaran,tunai', 'nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],

            // Validasi keranjang item obat
            'items' => ['required', 'array', 'min:1'],
            'items.*.obat_id' => ['required', 'exists:obat,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'nomor_invoice.required' => 'Nomor invoice wajib diisi.',
            'nomor_invoice.unique' => 'Nomor invoice ini sudah pernah digunakan.',
            'items.required' => 'Keranjang penjualan tidak boleh kosong. Pilih minimal 1 obat.',
            'items.*.obat_id.required' => 'Obat wajib dipilih.',
            'items.*.jumlah.min' => 'Jumlah pembelian obat minimal 1 unit.',
            'jumlah_diterima.required_if' => 'Nominal uang yang diterima wajib diisi untuk pembayaran tunai.',
        ]);

        // Gabungkan kuantitas jika obat_id yang sama dikirim lebih dari 1 baris
        $aggregatedItems = [];
        foreach ($validated['items'] as $item) {
            $obatId = (int) $item['obat_id'];
            $aggregatedItems[$obatId] = ($aggregatedItems[$obatId] ?? 0) + (int) $item['jumlah'];
        }

        $diskon = (float) ($validated['diskon'] ?? 0);
        $namaPelanggan = !empty(trim($validated['nama_pelanggan'] ?? ''))
            ? trim($validated['nama_pelanggan'])
            : 'Pelanggan Umum';

        $penjualan = DB::transaction(function () use ($validated, $aggregatedItems, $diskon, $namaPelanggan) {
            $totalHarga = 0;

            // 1. Buat record transaksi penjualan master
            $penjualan = Penjualan::create([
                'nomor_invoice' => $validated['nomor_invoice'],
                'user_id' => Auth::id(),
                'tanggal_penjualan' => Carbon::now(),
                'nama_pelanggan' => $namaPelanggan,
                'total_harga' => 0,
                'diskon' => $diskon,
                'total_bayar' => 0,
                'jumlah_diterima' => 0,
                'kembalian' => 0,
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'status' => 'selesai',
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $todayDate = Carbon::today()->toDateString();

            // 2. Proses tiap item dengan penguncian baris & alokasi FEFO (mengecualikan batch kedaluwarsa)
            foreach ($aggregatedItems as $obatId => $qtyNeeded) {
                $obat = Obat::lockForUpdate()->findOrFail($obatId);

                if (!$obat->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Obat "' . $obat->nama_obat . '" berstatus nonaktif dan tidak dapat dijual.',
                    ]);
                }

                $batchesToUse = BatchObat::where('obat_id', $obat->id)
                    ->where('stok', '>', 0)
                    ->whereDate('tanggal_kedaluwarsa', '>', $todayDate)
                    ->orderBy('tanggal_kedaluwarsa', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $stokLayakJual = (int) $batchesToUse->sum('stok');
                if ($stokLayakJual < $qtyNeeded) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok layak jual (belum kedaluwarsa) untuk "' . $obat->nama_obat . '" tidak mencukupi! Tersedia ' . $stokLayakJual . ' ' . $obat->satuan . ', permintaan kasir: ' . $qtyNeeded . ' ' . $obat->satuan . '.',
                    ]);
                }

                // Selalu gunakan harga jual resmi dari master obat di server
                $hargaSatuan = (float) $obat->harga_jual;
                $totalHarga += $qtyNeeded * $hargaSatuan;

                $qtyRemaining = $qtyNeeded;
                foreach ($batchesToUse as $batch) {
                    if ($qtyRemaining <= 0) {
                        break;
                    }

                    $qtyFromThisBatch = min($qtyRemaining, (int) $batch->stok);
                    $stokSebelum = (int) $batch->stok;
                    $batch->decrement('stok', $qtyFromThisBatch);
                    $batch->refresh();
                    $stokSesudah = (int) $batch->stok;

                    DetailPenjualan::create([
                        'penjualan_id' => $penjualan->id,
                        'obat_id' => $obat->id,
                        'batch_obat_id' => $batch->id,
                        'nomor_batch' => $batch->nomor_batch,
                        'tanggal_kedaluwarsa' => $batch->tanggal_kedaluwarsa,
                        'jumlah' => $qtyFromThisBatch,
                        'harga_satuan' => $hargaSatuan,
                        'harga_beli_satuan' => $batch->harga_beli,
                        'subtotal' => $qtyFromThisBatch * $hargaSatuan,
                    ]);

                    MutasiStok::create([
                        'obat_id' => $obat->id,
                        'batch_obat_id' => $batch->id,
                        'user_id' => Auth::id(),
                        'jenis_mutasi' => 'penjualan',
                        'jumlah' => -$qtyFromThisBatch,
                        'stok_sebelum' => $stokSebelum,
                        'stok_sesudah' => $stokSesudah,
                        'referensi_tipe' => 'penjualan',
                        'referensi_id' => $penjualan->id,
                        'keterangan' => 'Penjualan kasir struk #' . $penjualan->nomor_invoice . ' kepada ' . $namaPelanggan . ' (Batch: ' . $batch->nomor_batch . ')',
                    ]);

                    $qtyRemaining -= $qtyFromThisBatch;
                }

                if ($qtyRemaining !== 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Alokasi stok FEFO gagal diselesaikan untuk "' . $obat->nama_obat . '".',
                    ]);
                }

                $obat->recalculateTotalStok();
            }

            // 3. Validasi diskon & pembayaran
            if ($diskon > $totalHarga) {
                throw ValidationException::withMessages([
                    'diskon' => 'Potongan diskon tidak boleh melebihi total belanja (Rp ' . number_format($totalHarga, 0, ',', '.') . ').',
                ]);
            }

            $totalBayar = max(0, $totalHarga - $diskon);

            if (in_array($validated['metode_pembayaran'], ['transfer', 'qris'], true)) {
                $jumlahDiterima = $totalBayar;
                $kembalian = 0;
            } else {
                $jumlahDiterima = (float) ($validated['jumlah_diterima'] ?? 0);
                if ($jumlahDiterima < $totalBayar) {
                    throw ValidationException::withMessages([
                        'jumlah_diterima' => 'Nominal uang diterima (Rp ' . number_format($jumlahDiterima, 0, ',', '.') . ') kurang dari total tagihan (Rp ' . number_format($totalBayar, 0, ',', '.') . ').',
                    ]);
                }
                $kembalian = $jumlahDiterima - $totalBayar;
            }

            $penjualan->update([
                'total_harga' => $totalHarga,
                'total_bayar' => $totalBayar,
                'jumlah_diterima' => $jumlahDiterima,
                'kembalian' => $kembalian,
            ]);

            // 4. Catat log audit aktivitas
            ActivityLog::record(
                'Transaksi Penjualan',
                'Penjualan',
                'Kasir mencatat penjualan #' . $penjualan->nomor_invoice . ' kepada ' . $namaPelanggan . ' senilai Rp ' . number_format($totalBayar, 0, ',', '.') . ' (' . ucfirst($validated['metode_pembayaran']) . ')'
            );

            return $penjualan;
        });

        return redirect()->route('penjualan.show', $penjualan->id)->with(
            'success',
            'Transaksi penjualan #' . $penjualan->nomor_invoice . ' berhasil diselesaikan.'
        );
    }

    /**
     * Menampilkan rincian lengkap transaksi penjualan (read-only).
     */
    public function show(Penjualan $penjualan): View
    {
        $penjualan->load(['user', 'details.obat', 'details.batch']);

        return view('penjualan.show', compact('penjualan'));
    }

    /**
     * Membatalkan transaksi penjualan secara terkontrol (khusus Pemilik) dengan mengembalikan stok batch.
     */
    public function batal(Request $request, Penjualan $penjualan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_batal' => ['required', 'string', 'max:255'],
        ], [
            'alasan_batal.required' => 'Alasan pembatalan transaksi wajib diisi.',
        ]);

        if ($penjualan->status === 'dibatalkan') {
            return back()->with('info', 'Transaksi #' . $penjualan->nomor_invoice . ' sudah berstatus dibatalkan.');
        }

        DB::transaction(function () use ($penjualan, $validated) {
            $lockedPenjualan = Penjualan::with('details')->lockForUpdate()->findOrFail($penjualan->id);
            if ($lockedPenjualan->status === 'dibatalkan') {
                return;
            }

            foreach ($lockedPenjualan->details as $detail) {
                $batch = BatchObat::lockForUpdate()->findOrFail($detail->batch_obat_id);
                $obat = Obat::lockForUpdate()->findOrFail($detail->obat_id);

                $stokSebelum = (int) $batch->stok;
                $batch->increment('stok', $detail->jumlah);
                $batch->refresh();
                $stokSesudah = (int) $batch->stok;

                MutasiStok::create([
                    'obat_id' => $obat->id,
                    'batch_obat_id' => $batch->id,
                    'user_id' => Auth::id(),
                    'jenis_mutasi' => 'penyesuaian',
                    'jumlah' => $detail->jumlah,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'referensi_tipe' => 'pembatalan_penjualan',
                    'referensi_id' => $lockedPenjualan->id,
                    'keterangan' => 'Pembalikan stok pembatalan penjualan #' . $lockedPenjualan->nomor_invoice . ' (' . $validated['alasan_batal'] . ')',
                ]);

                $obat->recalculateTotalStok();
            }

            $catatanLama = trim((string) ($lockedPenjualan->catatan ?? ''));
            $catatanBaru = ($catatanLama ? $catatanLama . ' | ' : '') . 'DIBATALKAN: ' . $validated['alasan_batal'];

            $lockedPenjualan->update([
                'status' => 'dibatalkan',
                'catatan' => $catatanBaru,
            ]);

            ActivityLog::record(
                'Pembatalan Penjualan',
                'Penjualan',
                'Pemilik membatalkan penjualan #' . $lockedPenjualan->nomor_invoice . ' dan mengembalikan stok. Alasan: ' . $validated['alasan_batal']
            );
        });

        return redirect()->route('penjualan.show', $penjualan->id)->with(
            'success',
            'Transaksi #' . $penjualan->nomor_invoice . ' berhasil dibatalkan dan stok batch terkait telah dikembalikan.'
        );
    }

    /**
     * Menampilkan struk thermal ramah cetak (print view struk kasir).
     */
    public function cetak(Penjualan $penjualan): View
    {
        $penjualan->load(['user', 'details.obat', 'details.batch']);

        return view('penjualan.cetak', compact('penjualan'));
    }
}
