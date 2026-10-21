<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\DetailPembelian;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Pemasok;
use App\Models\Pembelian;
use App\Models\TransaksiKeuangan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PembelianController extends Controller
{
    /**
     * Menampilkan daftar seluruh riwayat faktur pembelian dari pemasok.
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
            $query->where('status_pembayaran', $status);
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

        // Metrik Ringkasan Pembelian
        $totalFaktur = Pembelian::count();
        $totalBiayaBeli = Pembelian::sum('total_biaya');
        $totalHutang = Pembelian::where('status_pembayaran', 'belum_lunas')->sum('total_biaya');
        $countHutang = Pembelian::where('status_pembayaran', 'belum_lunas')->count();

        return view('pembelian.index', compact(
            'pembelians',
            'pemasoks',
            'totalFaktur',
            'totalBiayaBeli',
            'totalHutang',
            'countHutang'
        ));
    }

    /**
     * Menampilkan formulir pembuatan faktur pembelian baru.
     */
    public function create(): View
    {
        $pemasoks = Pemasok::where('is_active', true)->orderBy('nama_pemasok', 'asc')->get();
        $obats = Obat::where('is_active', true)->with('batches')->orderBy('nama_obat', 'asc')->get();

        // Auto-generate nomor faktur: FB-YYYYMMDD-XXXX
        $todayStr = Carbon::today()->format('Ymd');
        $countToday = Pembelian::whereDate('tanggal_pembelian', Carbon::today())->count();
        $nextFaktur = 'FB-' . $todayStr . '-' . str_pad((string) ($countToday + 1), 4, '0', STR_PAD_LEFT);

        return view('pembelian.create', compact('pemasoks', 'obats', 'nextFaktur'));
    }

    /**
     * Menyimpan transaksi pembelian, menambah stok batch, dan mencatat arus kas jika lunas.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_faktur' => ['required', 'string', 'max:100', 'unique:pembelian,nomor_faktur'],
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'tanggal_pembelian' => ['required', 'date'],
            'status_pembayaran' => ['required', Rule::in(['lunas', 'belum_lunas'])],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer'])],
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
            'pemasok_id.required' => 'Pemasok / PBF wajib dipilih.',
            'items.required' => 'Minimal harus ada 1 item obat dalam faktur pembelian.',
            'items.*.obat_id.required' => 'Obat wajib dipilih pada setiap baris.',
            'items.*.nomor_batch.required' => 'Nomor batch wajib diisi.',
            'items.*.tanggal_kedaluwarsa.required' => 'Tanggal kedaluwarsa wajib diisi.',
            'items.*.jumlah.min' => 'Jumlah pembelian minimal 1 unit.',
        ]);

        $pembelian = DB::transaction(function () use ($validated) {
            $totalBiaya = 0;

            // 1. Buat record transaksi master Pembelian
            $pembelian = Pembelian::create([
                'nomor_faktur' => $validated['nomor_faktur'],
                'pemasok_id' => $validated['pemasok_id'],
                'user_id' => Auth::id(),
                'tanggal_pembelian' => $validated['tanggal_pembelian'],
                'total_biaya' => 0,
                'status_pembayaran' => $validated['status_pembayaran'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $pemasok = Pemasok::findOrFail($validated['pemasok_id']);

            // 2. Loop detail item obat yang dibeli
            foreach ($validated['items'] as $item) {
                $obat = Obat::findOrFail($item['obat_id']);
                $subtotal = $item['jumlah'] * $item['harga_beli_satuan'];
                $totalBiaya += $subtotal;

                // Cari atau buat batch obat
                $batch = BatchObat::where('obat_id', $obat->id)
                    ->where('nomor_batch', $item['nomor_batch'])
                    ->first();

                if ($batch) {
                    $stokSebelum = $batch->stok;
                    $batch->increment('stok', $item['jumlah']);
                    $batch->update([
                        'harga_beli' => $item['harga_beli_satuan'],
                        'tanggal_kedaluwarsa' => $item['tanggal_kedaluwarsa'],
                    ]);
                    $stokSesudah = $batch->stok;
                } else {
                    $stokSebelum = 0;
                    $batch = BatchObat::create([
                        'obat_id' => $obat->id,
                        'nomor_batch' => $item['nomor_batch'],
                        'tanggal_kedaluwarsa' => $item['tanggal_kedaluwarsa'],
                        'stok' => $item['jumlah'],
                        'harga_beli' => $item['harga_beli_satuan'],
                    ]);
                    $stokSesudah = $item['jumlah'];
                }

                // Buat baris detail pembelian
                DetailPembelian::create([
                    'pembelian_id' => $pembelian->id,
                    'obat_id' => $obat->id,
                    'batch_obat_id' => $batch->id,
                    'nomor_batch' => $item['nomor_batch'],
                    'tanggal_kedaluwarsa' => $item['tanggal_kedaluwarsa'],
                    'jumlah' => $item['jumlah'],
                    'harga_beli_satuan' => $item['harga_beli_satuan'],
                    'subtotal' => $subtotal,
                ]);

                // Sinkronisasi total stok dan harga beli acuan master obat
                $obat->harga_beli = $item['harga_beli_satuan'];
                $obat->save();
                $obat->recalculateTotalStok();

                // Catat mutasi stok masuk pembelian
                MutasiStok::create([
                    'obat_id' => $obat->id,
                    'batch_obat_id' => $batch->id,
                    'user_id' => Auth::id(),
                    'jenis_mutasi' => 'pembelian',
                    'jumlah' => $item['jumlah'],
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSesudah,
                    'referensi_tipe' => 'pembelian',
                    'referensi_id' => $pembelian->id,
                    'keterangan' => 'Penerimaan Faktur Pembelian ' . $pembelian->nomor_faktur . ' dari ' . $pemasok->nama_pemasok,
                ]);
            }

            // 3. Update total biaya pembelian
            $pembelian->update(['total_biaya' => $totalBiaya]);

            // 4. Jika status pembayaran lunas, otomatis catat pengeluaran arus kas apotek
            if ($pembelian->status_pembayaran === 'lunas') {
                $todayCode = Carbon::today()->format('Ymd');
                $kodeTransaksi = 'KAS-OUT-' . $todayCode . '-P' . str_pad((string) $pembelian->id, 4, '0', STR_PAD_LEFT);

                TransaksiKeuangan::create([
                    'kode_transaksi' => $kodeTransaksi,
                    'user_id' => Auth::id(),
                    'jenis' => 'pengeluaran',
                    'kategori' => 'pembelian_obat',
                    'nominal' => $totalBiaya,
                    'tanggal' => $pembelian->tanggal_pembelian,
                    'metode_pembayaran' => $pembelian->metode_pembayaran,
                    'referensi_tipe' => 'pembelian',
                    'referensi_id' => $pembelian->id,
                    'keterangan' => 'Pembayaran lunas faktur pembelian #' . $pembelian->nomor_faktur . ' kepada ' . $pemasok->nama_pemasok,
                ]);
            }

            // 5. Catat log aktivitas
            ActivityLog::record(
                'Faktur Pembelian',
                'Pembelian',
                'Mencatat faktur pembelian #' . $pembelian->nomor_faktur . ' dari ' . $pemasok->nama_pemasok . ' senilai Rp ' . number_format($totalBiaya, 0, ',', '.') . ' (' . ucfirst($pembelian->status_pembayaran) . ')'
            );

            return $pembelian;
        });

        return redirect()->route('pembelian.show', $pembelian->id)->with(
            'success',
            'Faktur pembelian "' . $pembelian->nomor_faktur . '" berhasil disimpan dan stok obat telah diperbarui.'
        );
    }

    /**
     * Menampilkan rincian lengkap faktur pembelian.
     */
    public function show(Pembelian $pembelian): View
    {
        $pembelian->load(['pemasok', 'user', 'details.obat', 'details.batch', 'transaksiKeuangan']);

        return view('pembelian.show', compact('pembelian'));
    }

    /**
     * Memproses pelunasan hutang faktur pembelian.
     */
    public function pelunasan(Request $request, Pembelian $pembelian): RedirectResponse
    {
        if ($pembelian->status_pembayaran === 'lunas') {
            return back()->with('info', 'Faktur pembelian #' . $pembelian->nomor_faktur . ' sudah lunas sebelumnya.');
        }

        $validated = $request->validate([
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer'])],
            'tanggal_pelunasan' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($pembelian, $validated) {
            $pembelian->update([
                'status_pembayaran' => 'lunas',
                'metode_pembayaran' => $validated['metode_pembayaran'],
            ]);

            $pemasokNama = $pembelian->pemasok->nama_pemasok ?? 'Pemasok';
            $todayCode = Carbon::today()->format('Ymd');
            $kodeTransaksi = 'KAS-OUT-' . $todayCode . '-LUNAS-P' . str_pad((string) $pembelian->id, 4, '0', STR_PAD_LEFT);

            // Catat pengeluaran kas pelunasan hutang
            TransaksiKeuangan::create([
                'kode_transaksi' => $kodeTransaksi,
                'user_id' => Auth::id(),
                'jenis' => 'pengeluaran',
                'kategori' => 'pembelian_obat',
                'nominal' => $pembelian->total_biaya,
                'tanggal' => $validated['tanggal_pelunasan'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'referensi_tipe' => 'pembelian',
                'referensi_id' => $pembelian->id,
                'keterangan' => 'Pelunasan hutang faktur pembelian #' . $pembelian->nomor_faktur . ' kepada ' . $pemasokNama,
            ]);

            ActivityLog::record(
                'Pelunasan Pembelian',
                'Pembelian',
                'Melunasi hutang faktur pembelian #' . $pembelian->nomor_faktur . ' senilai Rp ' . number_format($pembelian->total_biaya, 0, ',', '.') . ' (' . ucfirst($validated['metode_pembayaran']) . ')'
            );
        });

        return redirect()->route('pembelian.show', $pembelian->id)->with(
            'success',
            'Faktur pembelian #' . $pembelian->nomor_faktur . ' berhasil dilunasi dan tercatat pada buku kas keluar.'
        );
    }

    /**
     * Menampilkan nota faktur pembelian dalam format ramah cetak (print view).
     */
    public function cetak(Pembelian $pembelian): View
    {
        $pembelian->load(['pemasok', 'user', 'details.obat', 'details.batch']);

        return view('pembelian.cetak', compact('pembelian'));
    }
}
