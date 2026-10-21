<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\DetailPenjualan;
use App\Models\KategoriObat;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Penjualan;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenjualanController extends Controller
{
    /**
     * Menampilkan riwayat transaksi penjualan kasir (POS).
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

        // Metrik Statistik Ringkas Penjualan
        $today = Carbon::today();
        $transaksiHariIni = Penjualan::whereDate('tanggal_penjualan', $today)->count();
        $omsetHariIni = Penjualan::whereDate('tanggal_penjualan', $today)->sum('total_bayar');
        $totalOmset = Penjualan::sum('total_bayar');
        $totalTransaksi = Penjualan::count();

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
     * Menampilkan antarmuka kasir penjualan baru (POS).
     */
    public function create(): View
    {
        // Hanya obat aktif yang memiliki persediaan stok > 0
        $obats = Obat::where('is_active', true)
            ->where('total_stok', '>', 0)
            ->with(['kategori', 'batches' => function ($q) {
                $q->where('stok', '>', 0)->orderBy('tanggal_kedaluwarsa', 'asc');
            }])
            ->orderBy('nama_obat', 'asc')
            ->get();

        $kategoris = KategoriObat::orderBy('nama_kategori', 'asc')->get();

        // Auto-generate nomor invoice: TRX-YYYYMMDD-XXXX
        $todayStr = Carbon::today()->format('Ymd');
        $countToday = Penjualan::whereDate('tanggal_penjualan', Carbon::today())->count();
        $nextInvoice = 'TRX-' . $todayStr . '-' . str_pad((string) ($countToday + 1), 4, '0', STR_PAD_LEFT);

        return view('penjualan.create', compact('obats', 'kategoris', 'nextInvoice'));
    }

    /**
     * Menyimpan transaksi penjualan kasir dengan alokasi batch FEFO dan mutasi kas.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_invoice' => ['required', 'string', 'max:100', 'unique:penjualan,nomor_invoice'],
            'nama_pelanggan' => ['nullable', 'string', 'max:255'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer', 'qris'])],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'jumlah_diterima' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],

            // Validasi keranjang item obat
            'items' => ['required', 'array', 'min:1'],
            'items.*.obat_id' => ['required', 'exists:obat,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0'],
            'items.*.batch_obat_id' => ['nullable', 'string'],
        ], [
            'nomor_invoice.required' => 'Nomor invoice wajib diisi.',
            'nomor_invoice.unique' => 'Nomor invoice ini sudah pernah digunakan.',
            'items.required' => 'Keranjang penjualan tidak boleh kosong. Pilih minimal 1 obat.',
            'items.*.obat_id.required' => 'Obat wajib dipilih.',
            'items.*.jumlah.min' => 'Jumlah pembelian obat minimal 1 unit.',
            'jumlah_diterima.required' => 'Nominal uang yang diterima wajib diisi.',
        ]);

        $diskon = (float) ($validated['diskon'] ?? 0);
        $namaPelanggan = !empty(trim($validated['nama_pelanggan'] ?? '')) ? trim($validated['nama_pelanggan']) : 'Pelanggan Umum';

        // 1. Cek ketersediaan stok fisik seluruh obat sebelum transaksi diproses
        foreach ($validated['items'] as $item) {
            $obat = Obat::findOrFail($item['obat_id']);
            if ($obat->total_stok < $item['jumlah']) {
                return back()->withInput()->with(
                    'error',
                    'Stok obat "' . $obat->nama_obat . '" tidak mencukupi! Tersedia ' . $obat->total_stok . ' ' . $obat->satuan . ', permintaan kasir: ' . $item['jumlah'] . ' ' . $obat->satuan . '.'
                );
            }
        }

        $penjualan = DB::transaction(function () use ($validated, $diskon, $namaPelanggan) {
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
                'jumlah_diterima' => (float) $validated['jumlah_diterima'],
                'kembalian' => 0,
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'status' => 'selesai',
                'catatan' => $validated['catatan'] ?? null,
            ]);

            // 2. Proses tiap item dan alokasikan batch berbasis FEFO
            foreach ($validated['items'] as $item) {
                $obat = Obat::findOrFail($item['obat_id']);
                $qtyNeeded = (int) $item['jumlah'];
                $hargaSatuan = (float) $item['harga_satuan'];
                $itemSubtotal = $qtyNeeded * $hargaSatuan;
                $totalHarga += $itemSubtotal;

                // Cek apakah kasir memilih batch tertentu atau Auto FEFO
                $batchIdParam = $item['batch_obat_id'] ?? 'auto';

                if ($batchIdParam !== 'auto' && !empty($batchIdParam)) {
                    // Kasir memilih batch spesifik
                    $batchesToUse = BatchObat::where('id', $batchIdParam)
                        ->where('obat_id', $obat->id)
                        ->where('stok', '>', 0)
                        ->get();
                } else {
                    // Sistem alokasi otomatis FEFO: urutkan tanggal_kedaluwarsa ASC
                    $batchesToUse = BatchObat::where('obat_id', $obat->id)
                        ->where('stok', '>', 0)
                        ->orderBy('tanggal_kedaluwarsa', 'asc')
                        ->get();
                }

                $qtyRemaining = $qtyNeeded;

                foreach ($batchesToUse as $batch) {
                    if ($qtyRemaining <= 0) {
                        break;
                    }

                    $qtyFromThisBatch = min($qtyRemaining, $batch->stok);

                    $stokSebelum = $batch->stok;
                    $batch->decrement('stok', $qtyFromThisBatch);
                    $stokSesudah = $batch->stok;

                    // Buat baris detail penjualan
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

                    // Catat buku mutasi persediaan keluar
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

                // Sinkronisasi total stok master obat
                $obat->recalculateTotalStok();
            }

            // 3. Kalkulasi Grand Total, Total Bayar, dan Kembalian
            $totalBayar = max(0, $totalHarga - $diskon);
            $jumlahDiterima = (float) $validated['jumlah_diterima'];

            // Jika pembayaran non-tunai (transfer/qris), otomatis set jumlah diterima = total bayar
            if (in_array($validated['metode_pembayaran'], ['transfer', 'qris'])) {
                $jumlahDiterima = $totalBayar;
                $kembalian = 0;
            } else {
                $kembalian = max(0, $jumlahDiterima - $totalBayar);
            }

            $penjualan->update([
                'total_harga' => $totalHarga,
                'total_bayar' => $totalBayar,
                'jumlah_diterima' => $jumlahDiterima,
                'kembalian' => $kembalian,
            ]);

            // 4. Catat otomatis Pemasukan Kas di modul keuangan
            $todayCode = Carbon::today()->format('Ymd');
            $kodeTransaksi = 'KAS-IN-' . $todayCode . '-POS' . str_pad((string) $penjualan->id, 4, '0', STR_PAD_LEFT);
            $metodeKas = $validated['metode_pembayaran'] === 'qris' ? 'transfer' : $validated['metode_pembayaran'];

            TransaksiKeuangan::create([
                'kode_transaksi' => $kodeTransaksi,
                'user_id' => Auth::id(),
                'jenis' => 'pemasukan',
                'kategori' => 'penjualan_obat',
                'nominal' => $totalBayar,
                'tanggal' => Carbon::today(),
                'metode_pembayaran' => $metodeKas,
                'referensi_tipe' => 'penjualan',
                'referensi_id' => $penjualan->id,
                'keterangan' => 'Pemasukan penjualan obat struk #' . $penjualan->nomor_invoice . ' (' . $namaPelanggan . ')',
            ]);

            // 5. Catat log audit aktivitas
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
     * Menampilkan rincian lengkap transaksi penjualan.
     */
    public function show(Penjualan $penjualan): View
    {
        $penjualan->load(['user', 'details.obat', 'details.batch', 'transaksiKeuangan']);

        return view('penjualan.show', compact('penjualan'));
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
