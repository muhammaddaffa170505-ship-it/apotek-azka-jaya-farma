<?php

namespace App\Http\Controllers;

use App\Models\BatchObat;
use App\Models\DetailPenjualan;
use App\Models\KategoriObat;
use App\Models\Obat;
use App\Models\Penjualan;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaporanController extends Controller
{
    /**
     * Menampilkan Laporan Penjualan komprehensif.
     */
    public function penjualan(Request $request): View
    {
        $dari = $request->input('dari_tanggal', Carbon::today()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::today()->toDateString());
        $kasirId = $request->input('user_id');
        $metode = $request->input('metode_pembayaran');

        $query = Penjualan::with(['user', 'details.obat'])
            ->whereDate('tanggal_penjualan', '>=', $dari)
            ->whereDate('tanggal_penjualan', '<=', $sampai);

        if ($kasirId) {
            $query->where('user_id', $kasirId);
        }
        if ($metode) {
            $query->where('metode_pembayaran', $metode);
        }

        $penjualans = $query->latest('tanggal_penjualan')->get();

        // Metrik Ringkasan Laporan Penjualan
        $totalTransaksi = $penjualans->count();
        $totalOmsetKotor = (float) $penjualans->sum('total_harga');
        $totalDiskon = (float) $penjualans->sum('diskon');
        $totalPenjualanBersih = (float) $penjualans->sum('total_bayar');

        $totalHpp = (float) $penjualans->sum(function ($p) {
            return $p->details->sum(function ($d) {
                return $d->jumlah * $d->harga_beli_satuan;
            });
        });

        $totalLabaKotor = $totalPenjualanBersih - $totalHpp;

        // Obat Terlaris (Top 5 Best Selling)
        $topObat = DetailPenjualan::whereHas('penjualan', function ($q) use ($dari, $sampai) {
                $q->whereDate('tanggal_penjualan', '>=', $dari)
                  ->whereDate('tanggal_penjualan', '<=', $sampai);
            })
            ->select('obat_id', DB::raw('SUM(jumlah) as total_terjual'), DB::raw('SUM(subtotal) as total_nilai'))
            ->groupBy('obat_id')
            ->orderByDesc('total_terjual')
            ->take(5)
            ->with('obat')
            ->get();

        $kasirs = User::orderBy('name', 'asc')->get();

        return view('laporan.penjualan', compact(
            'penjualans',
            'totalTransaksi',
            'totalOmsetKotor',
            'totalDiskon',
            'totalPenjualanBersih',
            'totalHpp',
            'totalLabaKotor',
            'topObat',
            'kasirs',
            'dari',
            'sampai'
        ));
    }

    /**
     * Cetak dokumen Laporan Penjualan.
     */
    public function cetakPenjualan(Request $request): View
    {
        $dari = $request->input('dari_tanggal', Carbon::today()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::today()->toDateString());
        $kasirId = $request->input('user_id');
        $metode = $request->input('metode_pembayaran');

        $query = Penjualan::with(['user', 'details.obat'])
            ->whereDate('tanggal_penjualan', '>=', $dari)
            ->whereDate('tanggal_penjualan', '<=', $sampai);

        if ($kasirId) {
            $query->where('user_id', $kasirId);
        }
        if ($metode) {
            $query->where('metode_pembayaran', $metode);
        }

        $penjualans = $query->orderBy('tanggal_penjualan', 'asc')->get();

        $totalTransaksi = $penjualans->count();
        $totalPenjualanBersih = (float) $penjualans->sum('total_bayar');
        $totalDiskon = (float) $penjualans->sum('diskon');

        $totalHpp = (float) $penjualans->sum(function ($p) {
            return $p->details->sum(function ($d) {
                return $d->jumlah * $d->harga_beli_satuan;
            });
        });

        $totalLabaKotor = $totalPenjualanBersih - $totalHpp;

        return view('laporan.cetak-penjualan', compact(
            'penjualans',
            'totalTransaksi',
            'totalPenjualanBersih',
            'totalDiskon',
            'totalHpp',
            'totalLabaKotor',
            'dari',
            'sampai'
        ));
    }

    /**
     * Menampilkan Laporan Persediaan / Stok Obat.
     */
    public function persediaan(Request $request): View
    {
        $kategoriId = $request->input('kategori_id');
        $statusStok = $request->input('status_stok');
        $golongan = $request->input('golongan_obat');

        $query = Obat::with(['kategori', 'batches' => function ($q) {
            $q->where('stok', '>', 0)->orderBy('tanggal_kedaluwarsa', 'asc');
        }]);

        if ($kategoriId) {
            $query->where('kategori_id', $kategoriId);
        }
        if ($golongan) {
            $query->where('golongan_obat', $golongan);
        }
        if ($statusStok === 'habis') {
            $query->where('total_stok', '<=', 0);
        } elseif ($statusStok === 'menipis') {
            $query->where('total_stok', '>', 0)
                  ->whereColumn('total_stok', '<=', 'stok_minimum');
        } elseif ($statusStok === 'aman') {
            $query->whereColumn('total_stok', '>', 'stok_minimum');
        }

        $obats = $query->orderBy('nama_obat', 'asc')->get();

        // Metrik Ringkasan Nilai Persediaan
        $totalJenisObat = Obat::count();
        $totalNilaiPersediaan = (float) BatchObat::where('stok', '>', 0)->sum(DB::raw('stok * harga_beli'));
        $totalStokMenipis = Obat::whereColumn('total_stok', '<=', 'stok_minimum')->where('total_stok', '>', 0)->count();
        $totalStokHabis = Obat::where('total_stok', '<=', 0)->count();
        $totalBatchExpired = BatchObat::where('tanggal_kedaluwarsa', '<=', Carbon::today())->where('stok', '>', 0)->count();

        $kategoris = KategoriObat::orderBy('nama_kategori', 'asc')->get();

        return view('laporan.persediaan', compact(
            'obats',
            'kategoris',
            'totalJenisObat',
            'totalNilaiPersediaan',
            'totalStokMenipis',
            'totalStokHabis',
            'totalBatchExpired'
        ));
    }

    /**
     * Cetak dokumen Laporan Persediaan Stok Obat.
     */
    public function cetakPersediaan(Request $request): View
    {
        $kategoriId = $request->input('kategori_id');
        $statusStok = $request->input('status_stok');
        $golongan = $request->input('golongan_obat');

        $query = Obat::with(['kategori', 'batches' => function ($q) {
            $q->where('stok', '>', 0)->orderBy('tanggal_kedaluwarsa', 'asc');
        }]);

        if ($kategoriId) {
            $query->where('kategori_id', $kategoriId);
        }
        if ($golongan) {
            $query->where('golongan_obat', $golongan);
        }
        if ($statusStok === 'habis') {
            $query->where('total_stok', '<=', 0);
        } elseif ($statusStok === 'menipis') {
            $query->where('total_stok', '>', 0)
                  ->whereColumn('total_stok', '<=', 'stok_minimum');
        } elseif ($statusStok === 'aman') {
            $query->whereColumn('total_stok', '>', 'stok_minimum');
        }

        $obats = $query->orderBy('nama_obat', 'asc')->get();

        $totalNilaiPersediaan = (float) BatchObat::where('stok', '>', 0)->sum(DB::raw('stok * harga_beli'));

        return view('laporan.cetak-persediaan', compact('obats', 'totalNilaiPersediaan'));
    }

    /**
     * Menampilkan Laporan Keuangan & Laba Rugi Komprehensif (Khusus Pemilik).
     */
    public function keuangan(Request $request): View
    {
        $dari = $request->input('dari_tanggal', Carbon::today()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::today()->toDateString());

        // 1. PENDAPATAN
        $totalPenjualan = (float) Penjualan::whereDate('tanggal_penjualan', '>=', $dari)
            ->whereDate('tanggal_penjualan', '<=', $sampai)
            ->sum('total_bayar');

        $pendapatanLain = (float) TransaksiKeuangan::where('jenis', 'pemasukan')
            ->where('kategori', '!=', 'penjualan_obat')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->sum('nominal');

        $totalPendapatan = $totalPenjualan + $pendapatanLain;

        // 2. HARGA POKOK PENJUALAN (HPP)
        $hppPenjualan = (float) DetailPenjualan::whereHas('penjualan', function ($q) use ($dari, $sampai) {
                $q->whereDate('tanggal_penjualan', '>=', $dari)
                  ->whereDate('tanggal_penjualan', '<=', $sampai);
            })
            ->sum(DB::raw('jumlah * harga_beli_satuan'));

        // 3. LABA KOTOR
        $labaKotor = $totalPendapatan - $hppPenjualan;

        // 4. BEBAN OPERASIONAL USAHA
        $bebanQuery = TransaksiKeuangan::where('jenis', 'pengeluaran')
            ->where('kategori', '!=', 'pembelian_obat')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai);

        $bebanListrik = (float) (clone $bebanQuery)->where('kategori', 'listrik_air')->sum('nominal');
        $bebanGaji = (float) (clone $bebanQuery)->where('kategori', 'gaji_karyawan')->sum('nominal');
        $bebanSewa = (float) (clone $bebanQuery)->where('kategori', 'sewa_tempat')->sum('nominal');
        $bebanOperasionalToko = (float) (clone $bebanQuery)->where('kategori', 'operasional')->sum('nominal');
        $bebanLainnya = (float) (clone $bebanQuery)->whereNotIn('kategori', ['listrik_air', 'gaji_karyawan', 'sewa_tempat', 'operasional'])->sum('nominal');

        $totalBebanUsaha = (float) $bebanQuery->sum('nominal');

        // 5. LABA BERSIH USAHA (NET PROFIT)
        $labaBersih = $labaKotor - $totalBebanUsaha;

        // Arus Kas Periode
        $kasMasukPeriode = (float) TransaksiKeuangan::where('jenis', 'pemasukan')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->sum('nominal');

        $kasKeluarPeriode = (float) TransaksiKeuangan::where('jenis', 'pengeluaran')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->sum('nominal');

        $arusKasNet = $kasMasukPeriode - $kasKeluarPeriode;

        return view('laporan.keuangan', compact(
            'totalPenjualan',
            'pendapatanLain',
            'totalPendapatan',
            'hppPenjualan',
            'labaKotor',
            'bebanListrik',
            'bebanGaji',
            'bebanSewa',
            'bebanOperasionalToko',
            'bebanLainnya',
            'totalBebanUsaha',
            'labaBersih',
            'kasMasukPeriode',
            'kasKeluarPeriode',
            'arusKasNet',
            'dari',
            'sampai'
        ));
    }

    /**
     * Cetak dokumen Laporan Keuangan & Laba Rugi Resmi.
     */
    public function cetakKeuangan(Request $request): View
    {
        $dari = $request->input('dari_tanggal', Carbon::today()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::today()->toDateString());

        $totalPenjualan = (float) Penjualan::whereDate('tanggal_penjualan', '>=', $dari)
            ->whereDate('tanggal_penjualan', '<=', $sampai)
            ->sum('total_bayar');

        $pendapatanLain = (float) TransaksiKeuangan::where('jenis', 'pemasukan')
            ->where('kategori', '!=', 'penjualan_obat')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->sum('nominal');

        $totalPendapatan = $totalPenjualan + $pendapatanLain;

        $hppPenjualan = (float) DetailPenjualan::whereHas('penjualan', function ($q) use ($dari, $sampai) {
                $q->whereDate('tanggal_penjualan', '>=', $dari)
                  ->whereDate('tanggal_penjualan', '<=', $sampai);
            })
            ->sum(DB::raw('jumlah * harga_beli_satuan'));

        $labaKotor = $totalPendapatan - $hppPenjualan;

        $bebanQuery = TransaksiKeuangan::where('jenis', 'pengeluaran')
            ->where('kategori', '!=', 'pembelian_obat')
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai);

        $bebanListrik = (float) (clone $bebanQuery)->where('kategori', 'listrik_air')->sum('nominal');
        $bebanGaji = (float) (clone $bebanQuery)->where('kategori', 'gaji_karyawan')->sum('nominal');
        $bebanSewa = (float) (clone $bebanQuery)->where('kategori', 'sewa_tempat')->sum('nominal');
        $bebanOperasionalToko = (float) (clone $bebanQuery)->where('kategori', 'operasional')->sum('nominal');
        $bebanLainnya = (float) (clone $bebanQuery)->whereNotIn('kategori', ['listrik_air', 'gaji_karyawan', 'sewa_tempat', 'operasional'])->sum('nominal');

        $totalBebanUsaha = (float) $bebanQuery->sum('nominal');
        $labaBersih = $labaKotor - $totalBebanUsaha;

        return view('laporan.cetak-keuangan', compact(
            'totalPenjualan',
            'pendapatanLain',
            'totalPendapatan',
            'hppPenjualan',
            'labaKotor',
            'bebanListrik',
            'bebanGaji',
            'bebanSewa',
            'bebanOperasionalToko',
            'bebanLainnya',
            'totalBebanUsaha',
            'labaBersih',
            'dari',
            'sampai'
        ));
    }
}
