<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\TransaksiKeuangan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KeuanganController extends Controller
{
    /**
     * Menampilkan buku besar arus kas keuangan (Cash Flow Ledger).
     */
    public function index(Request $request): View
    {
        $query = TransaksiKeuangan::with('user');

        // Filter Pencarian
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                  ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        // Filter Jenis Kas
        if ($jenis = $request->input('jenis')) {
            $query->where('jenis', $jenis);
        }

        // Filter Kategori Kas
        if ($kategori = $request->input('kategori')) {
            $query->where('kategori', $kategori);
        }

        // Filter Metode Pembayaran
        if ($metode = $request->input('metode_pembayaran')) {
            $query->where('metode_pembayaran', $metode);
        }

        // Filter Rentang Tanggal
        if ($dari = $request->input('dari_tanggal')) {
            $query->whereDate('tanggal', '>=', $dari);
        }
        if ($sampai = $request->input('sampai_tanggal')) {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        $transaksis = $query->latest('tanggal')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Metrik Keuangan Akumulatif (Sesuai Filter atau Default Bulan Berjalan)
        $pemasukanQuery = TransaksiKeuangan::where('jenis', 'pemasukan');
        $pengeluaranQuery = TransaksiKeuangan::where('jenis', 'pengeluaran');

        if ($dari) {
            $pemasukanQuery->whereDate('tanggal', '>=', $dari);
            $pengeluaranQuery->whereDate('tanggal', '>=', $dari);
        }
        if ($sampai) {
            $pemasukanQuery->whereDate('tanggal', '<=', $sampai);
            $pengeluaranQuery->whereDate('tanggal', '<=', $sampai);
        }

        $totalPemasukan = (float) $pemasukanQuery->sum('nominal');
        $totalPengeluaran = (float) $pengeluaranQuery->sum('nominal');
        $saldoBersih = $totalPemasukan - $totalPengeluaran;

        // Saldo Kas Tunai vs Saldo Bank/Transfer
        $tunaiMasuk = (float) TransaksiKeuangan::where('jenis', 'pemasukan')->where('metode_pembayaran', 'tunai')->sum('nominal');
        $tunaiKeluar = (float) TransaksiKeuangan::where('jenis', 'pengeluaran')->where('metode_pembayaran', 'tunai')->sum('nominal');
        $saldoTunai = $tunaiMasuk - $tunaiKeluar;

        $transferMasuk = (float) TransaksiKeuangan::where('jenis', 'pemasukan')->where('metode_pembayaran', 'transfer')->sum('nominal');
        $transferKeluar = (float) TransaksiKeuangan::where('jenis', 'pengeluaran')->where('metode_pembayaran', 'transfer')->sum('nominal');
        $saldoTransfer = $transferMasuk - $transferKeluar;

        // Kategori Standar
        $kategoriPemasukan = [
            'penjualan_obat' => 'Penjualan Obat (POS)',
            'pendapatan_jasa' => 'Jasa Layanan / Konsultasi Apotek',
            'pendapatan_lain' => 'Pendapatan Lain-lain',
        ];

        $kategoriPengeluaran = [
            'pembelian_obat' => 'Pembelian Obat / PBF',
            'listrik_air' => 'Biaya Listrik, Air & Internet',
            'gaji_karyawan' => 'Gaji Apoteker & Karyawan',
            'sewa_tempat' => 'Sewa Gedung / Ruko Apotek',
            'operasional' => 'Operasional Toko & ATK',
            'kebersihan_keamanan' => 'Kebersihan & Keamanan Lingkungan',
            'lain_lain' => 'Pengeluaran Lain-lain',
        ];

        return view('keuangan.index', compact(
            'transaksis',
            'totalPemasukan',
            'totalPengeluaran',
            'saldoBersih',
            'saldoTunai',
            'saldoTransfer',
            'kategoriPemasukan',
            'kategoriPengeluaran'
        ));
    }

    /**
     * Menyimpan pencatatan arus kas manual (pemasukan/pengeluaran operasional).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', Rule::in(['pemasukan', 'pengeluaran'])],
            'kategori' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:100'],
            'tanggal' => ['required', 'date'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer'])],
            'keterangan' => ['required', 'string', 'max:500'],
        ], [
            'jenis.required' => 'Jenis transaksi kas wajib ditentukan.',
            'kategori.required' => 'Kategori transaksi kas wajib dipilih.',
            'nominal.required' => 'Nominal transaksi wajib diisi.',
            'nominal.min' => 'Nominal transaksi minimal Rp 100.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'keterangan.required' => 'Keterangan transaksi wajib diisi.',
        ]);

        $todayCode = Carbon::parse($validated['tanggal'])->format('Ymd');
        $prefix = $validated['jenis'] === 'pemasukan' ? 'KAS-IN' : 'KAS-OUT';
        $count = TransaksiKeuangan::whereDate('tanggal', $validated['tanggal'])->count();
        $kodeTransaksi = $prefix . '-' . $todayCode . '-M' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);

        $transaksi = TransaksiKeuangan::create([
            'kode_transaksi' => $kodeTransaksi,
            'user_id' => Auth::id(),
            'jenis' => $validated['jenis'],
            'kategori' => $validated['kategori'],
            'nominal' => $validated['nominal'],
            'tanggal' => $validated['tanggal'],
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'referensi_tipe' => 'manual',
            'referensi_id' => null,
            'keterangan' => $validated['keterangan'],
        ]);

        ActivityLog::record(
            'Arus Kas Manual',
            'Keuangan',
            'Mencatat ' . $validated['jenis'] . ' kas manual [' . $kodeTransaksi . '] senilai Rp ' . number_format($validated['nominal'], 0, ',', '.') . ' (' . $validated['kategori'] . ')'
        );

        return redirect()->route('keuangan.index')->with(
            'success',
            'Catatan ' . $validated['jenis'] . ' kas [' . $kodeTransaksi . '] sebesar Rp ' . number_format($validated['nominal'], 0, ',', '.') . ' berhasil disimpan.'
        );
    }

    /**
     * Memperbarui transaksi kas manual.
     */
    public function update(Request $request, TransaksiKeuangan $keuangan): RedirectResponse
    {
        // Proteksi integritas transaksi otomatis penjualan/pembelian
        if ($keuangan->referensi_tipe !== 'manual') {
            return back()->with(
                'error',
                'Transaksi kas otomatis dari transaksi penjualan atau pembelian tidak dapat diedit secara langsung untuk menjaga audit konsistensi pembukuan.'
            );
        }

        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'min:100'],
            'tanggal' => ['required', 'date'],
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer'])],
            'keterangan' => ['required', 'string', 'max:500'],
        ]);

        $keuangan->update($validated);

        ActivityLog::record(
            'Perbarui Arus Kas',
            'Keuangan',
            'Memperbarui transaksi kas manual [' . $keuangan->kode_transaksi . '] senilai Rp ' . number_format($keuangan->nominal, 0, ',', '.')
        );

        return redirect()->route('keuangan.index')->with(
            'success',
            'Transaksi kas [' . $keuangan->kode_transaksi . '] berhasil diperbarui.'
        );
    }

    /**
     * Menghapus transaksi kas manual (Khusus Role Pemilik).
     */
    public function destroy(TransaksiKeuangan $keuangan): RedirectResponse
    {
        // Hanya pemilik yang dapat menghapus transaksi kas
        if (Auth::user()->role !== 'pemilik') {
            return back()->with('error', 'Hanya Pemilik Apotek yang berwenang menghapus catatan arus kas.');
        }

        // Proteksi integritas transaksi otomatis penjualan/pembelian
        if ($keuangan->referensi_tipe !== 'manual') {
            return back()->with(
                'error',
                'Transaksi kas otomatis dari transaksi penjualan atau pembelian tidak dapat dihapus.'
            );
        }

        $kode = $keuangan->kode_transaksi;
        $nominal = $keuangan->nominal;
        $jenis = $keuangan->jenis;

        $keuangan->delete();

        ActivityLog::record(
            'Hapus Arus Kas',
            'Keuangan',
            'Menghapus transaksi ' . $jenis . ' kas manual [' . $kode . '] senilai Rp ' . number_format($nominal, 0, ',', '.')
        );

        return redirect()->route('keuangan.index')->with(
            'success',
            'Transaksi kas [' . $kode . '] berhasil dihapus.'
        );
    }

    /**
     * Menampilkan laporan rekap arus kas siap cetak (print view).
     */
    public function cetak(Request $request): View
    {
        $query = TransaksiKeuangan::with('user');

        $dari = $request->input('dari_tanggal', Carbon::today()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai_tanggal', Carbon::today()->toDateString());

        $query->whereDate('tanggal', '>=', $dari)
              ->whereDate('tanggal', '<=', $sampai);

        if ($jenis = $request->input('jenis')) {
            $query->where('jenis', $jenis);
        }

        $transaksis = $query->orderBy('tanggal', 'asc')->orderBy('id', 'asc')->get();

        $totalPemasukan = $transaksis->where('jenis', 'pemasukan')->sum('nominal');
        $totalPengeluaran = $transaksis->where('jenis', 'pengeluaran')->sum('nominal');
        $saldoBersih = $totalPemasukan - $totalPengeluaran;

        return view('keuangan.cetak', compact(
            'transaksis',
            'totalPemasukan',
            'totalPengeluaran',
            'saldoBersih',
            'dari',
            'sampai'
        ));
    }
}
