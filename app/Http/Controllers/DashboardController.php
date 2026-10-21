<?php

namespace App\Http\Controllers;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\Pemasok;
use App\Models\Penjualan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama sistem.
     */
    public function index(Request $request): View
    {
        $today = now()->toDateString();

        // Metrik Statistik
        $totalObat = Obat::count();
        $totalStokMenipis = Obat::whereColumn('total_stok', '<=', 'stok_minimum')->count();
        $totalMendekatiEd = BatchObat::where('tanggal_kedaluwarsa', '<=', now()->addDays(90))
            ->where('stok', '>', 0)
            ->count();
        $totalPemasok = Pemasok::where('is_active', true)->count();

        // Penjualan Hari Ini
        $transaksiHariIni = Penjualan::whereDate('tanggal_penjualan', $today)
            ->where('status', 'selesai')
            ->count();
        $omzetHariIni = Penjualan::whereDate('tanggal_penjualan', $today)
            ->where('status', 'selesai')
            ->sum('total_bayar');

        // Batch yang Perlu Diperhatikan (FEFO Alert)
        $batchesPerhatian = BatchObat::with('obat')
            ->where('tanggal_kedaluwarsa', '<=', now()->addDays(90))
            ->where('stok', '>', 0)
            ->orderBy('tanggal_kedaluwarsa', 'asc')
            ->take(5)
            ->get();

        // Obat dengan Stok Menipis
        $obatMenipis = Obat::whereColumn('total_stok', '<=', 'stok_minimum')
            ->orderBy('total_stok', 'asc')
            ->take(5)
            ->get();

        // Transaksi Penjualan Terkini
        $penjualanTerkini = Penjualan::with('user')
            ->latest('tanggal_penjualan')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalObat',
            'totalStokMenipis',
            'totalMendekatiEd',
            'totalPemasok',
            'transaksiHariIni',
            'omzetHariIni',
            'batchesPerhatian',
            'obatMenipis',
            'penjualanTerkini'
        ));
    }
}
