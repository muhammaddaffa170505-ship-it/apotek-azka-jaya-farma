<?php

namespace App\Http\Controllers;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\Pembelian;
use App\Models\Penjualan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama sistem dengan ringkasan kondisi apotek dari database aktual.
     */
    public function index(Request $request): View
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::today()->startOfMonth();
        $endOfMonth = Carbon::today()->endOfMonth();

        // 1. Jumlah jenis obat & total persediaan obat
        $totalObat = Obat::where('is_active', true)->count();
        $totalPersediaan = (int) BatchObat::available()->sum('stok');
        $stokLayakJual = (int) BatchObat::available()->notExpired()->sum('stok');
        $stokKedaluwarsa = (int) BatchObat::available()->expired()->sum('stok');

        // 2. Obat dengan stok menipis
        $totalStokMenipis = Obat::where('is_active', true)
            ->whereColumn('total_stok', '<=', 'stok_minimum')
            ->count();

        $obatMenipis = Obat::where('is_active', true)
            ->whereColumn('total_stok', '<=', 'stok_minimum')
            ->orderBy('total_stok', 'asc')
            ->take(5)
            ->get();

        // 3. Obat mendekati kedaluwarsa & sudah kedaluwarsa (FEFO)
        $totalMendekatiEd = BatchObat::available()->expiringSoon(90)->count();
        $totalSudahEd = BatchObat::available()->expired()->count();

        $batchesPerhatian = BatchObat::with('obat')
            ->available()
            ->whereDate('tanggal_kedaluwarsa', '<=', $today->copy()->addDays(90)->toDateString())
            ->fefo()
            ->take(5)
            ->get();

        // 4. Ringkasan penerimaan obat (bulan berjalan & terkini)
        $penerimaanBulanIniQuery = Pembelian::whereDate('tanggal_pembelian', '>=', $startOfMonth->toDateString())
            ->whereDate('tanggal_pembelian', '<=', $endOfMonth->toDateString());
        $penerimaanBulanIniCount = (clone $penerimaanBulanIniQuery)->count();
        $penerimaanBulanIniNilai = (float) (clone $penerimaanBulanIniQuery)->sum('total_biaya');

        $penerimaanTerkini = Pembelian::with(['pemasok', 'user'])
            ->latest('tanggal_pembelian')
            ->latest('id')
            ->take(5)
            ->get();

        // 5. Ringkasan penjualan (hari ini & bulan berjalan, hanya status selesai)
        $transaksiHariIni = Penjualan::whereDate('tanggal_penjualan', $today->toDateString())
            ->where('status', 'selesai')
            ->count();
        $omzetHariIni = (float) Penjualan::whereDate('tanggal_penjualan', $today->toDateString())
            ->where('status', 'selesai')
            ->sum('total_bayar');

        $penjualanBulanIniQuery = Penjualan::where('status', 'selesai')
            ->whereDate('tanggal_penjualan', '>=', $startOfMonth->toDateString())
            ->whereDate('tanggal_penjualan', '<=', $endOfMonth->toDateString());
        $penjualanBulanIniCount = (clone $penjualanBulanIniQuery)->count();
        $penjualanBulanIniNilai = (float) (clone $penjualanBulanIniQuery)->sum('total_bayar');

        $penjualanTerkini = Penjualan::with('user')
            ->latest('tanggal_penjualan')
            ->latest('id')
            ->take(5)
            ->get();

        // 6. Ringkasan laporan keuangan & utang pemasok jatuh tempo
        $selisihKeuanganBulanIni = $penjualanBulanIniNilai - $penerimaanBulanIniNilai;
        $isPemilik = Auth::user()?->isPemilik() ?? false;

        $totalHutangAktif = (float) Pembelian::where('status_pembayaran', 'belum_lunas')->sum('total_biaya');
        $countHutangAktif = Pembelian::where('status_pembayaran', 'belum_lunas')->count();
        $limitJatuhTempo = Carbon::today()->addDays(Pembelian::dueReminderDays())->toDateString();
        $hutangPerhatian = Pembelian::with('pemasok')
            ->where('status_pembayaran', 'belum_lunas')
            ->whereNotNull('tanggal_jatuh_tempo')
            ->whereDate('tanggal_jatuh_tempo', '<=', $limitJatuhTempo)
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalObat',
            'totalPersediaan',
            'stokLayakJual',
            'stokKedaluwarsa',
            'totalStokMenipis',
            'totalMendekatiEd',
            'totalSudahEd',
            'batchesPerhatian',
            'obatMenipis',
            'penerimaanBulanIniCount',
            'penerimaanBulanIniNilai',
            'penerimaanTerkini',
            'transaksiHariIni',
            'omzetHariIni',
            'penjualanBulanIniCount',
            'penjualanBulanIniNilai',
            'penjualanTerkini',
            'selisihKeuanganBulanIni',
            'isPemilik',
            'totalHutangAktif',
            'countHutangAktif',
            'hutangPerhatian'
        ));
    }
}
