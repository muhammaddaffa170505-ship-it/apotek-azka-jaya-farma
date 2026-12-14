<?php

namespace App\Http\Controllers;

use App\Models\Pembelian;
use App\Models\Penjualan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Menampilkan Laporan Keuangan tunggal yang bersumber dari transaksi penjualan dan pembelian.
     */
    public function keuangan(Request $request): View
    {
        $data = $this->buildFinancialData($request);

        return view('laporan.keuangan', $data);
    }

    /**
     * Cetak dokumen Laporan Keuangan Resmi.
     */
    public function cetakKeuangan(Request $request): View
    {
        $data = $this->buildFinancialData($request);

        return view('laporan.cetak-keuangan', $data);
    }

    /**
     * Ekspor Laporan Keuangan ke format CSV (kompatibel Excel).
     */
    public function exportKeuangan(Request $request): StreamedResponse
    {
        $data = $this->buildFinancialData($request);
        $filename = 'laporan-keuangan-' . $data['dari'] . '-sd-' . $data['sampai'] . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter terbaca rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['LAPORAN KEUANGAN APOTEK AZKA JAYA FARMA']);
            fputcsv($handle, ['Periode', $data['dari'] . ' s/d ' . $data['sampai']]);
            fputcsv($handle, []);

            fputcsv($handle, ['RINGKASAN KEUANGAN']);
            fputcsv($handle, ['Total Nilai Penjualan (' . $data['jumlahPenjualan'] . ' transaksi)', $data['totalPenjualan']]);
            fputcsv($handle, ['Total Nilai Pembelian / Penerimaan (' . $data['jumlahPembelian'] . ' faktur)', $data['totalPembelian']]);
            fputcsv($handle, ['Selisih Penjualan dan Pembelian (Bukan Laba Bersih)', $data['selisih']]);
            fputcsv($handle, []);

            fputcsv($handle, ['RIWAYAT TRANSAKSI PENJUALAN (STATUS SELESAI)']);
            fputcsv($handle, ['No. Invoice', 'Tanggal', 'Pelanggan', 'Petugas', 'Metode', 'Total Bayar']);
            foreach ($data['penjualans'] as $p) {
                fputcsv($handle, [
                    $p->nomor_invoice,
                    $p->tanggal_penjualan?->format('Y-m-d H:i') ?? '-',
                    $p->nama_pelanggan,
                    $p->user->name ?? '-',
                    strtoupper($p->metode_pembayaran),
                    (float) $p->total_bayar,
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['RIWAYAT TRANSAKSI PEMBELIAN / PENERIMAAN OBAT']);
            fputcsv($handle, ['No. Faktur', 'Tanggal', 'Pemasok', 'Petugas', 'Status Bayar', 'Total Biaya']);
            foreach ($data['pembelians'] as $pb) {
                fputcsv($handle, [
                    $pb->nomor_faktur,
                    $pb->tanggal_pembelian?->format('Y-m-d') ?? '-',
                    $pb->pemasok->nama_pemasok ?? '-',
                    $pb->user->name ?? '-',
                    ucwords(str_replace('_', ' ', $pb->status_pembayaran)),
                    (float) $pb->total_biaya,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mengumpulkan data laporan keuangan secara konsisten dari transaksi penjualan & pembelian.
     *
     * @return array<string, mixed>
     */
    private function buildFinancialData(Request $request): array
    {
        $dari = $request->input('dari_tanggal') ?: Carbon::today()->startOfMonth()->toDateString();
        $sampai = $request->input('sampai_tanggal') ?: Carbon::today()->toDateString();

        $penjualans = Penjualan::with(['user', 'details'])
            ->where('status', 'selesai')
            ->whereDate('tanggal_penjualan', '>=', $dari)
            ->whereDate('tanggal_penjualan', '<=', $sampai)
            ->latest('tanggal_penjualan')
            ->latest('id')
            ->get();

        $pembelians = Pembelian::with(['pemasok', 'user', 'details'])
            ->whereDate('tanggal_pembelian', '>=', $dari)
            ->whereDate('tanggal_pembelian', '<=', $sampai)
            ->latest('tanggal_pembelian')
            ->latest('id')
            ->get();

        $totalPenjualan = (float) $penjualans->sum('total_bayar');
        $totalPembelian = (float) $pembelians->sum('total_biaya');
        $totalPembelianLunas = (float) $pembelians->where('status_pembayaran', 'lunas')->sum('total_biaya');
        $totalPembelianBelumLunas = (float) $pembelians->where('status_pembayaran', 'belum_lunas')->sum('total_biaya');
        $jumlahPembelianBelumLunas = $pembelians->where('status_pembayaran', 'belum_lunas')->count();
        $totalHutangAktif = (float) Pembelian::where('status_pembayaran', 'belum_lunas')->sum('total_biaya');
        $selisih = $totalPenjualan - $totalPembelian;

        $jumlahPenjualan = $penjualans->count();
        $jumlahPembelian = $pembelians->count();
        $totalTransaksi = $jumlahPenjualan + $jumlahPembelian;

        return compact(
            'dari',
            'sampai',
            'penjualans',
            'pembelians',
            'totalPenjualan',
            'totalPembelian',
            'totalPembelianLunas',
            'totalPembelianBelumLunas',
            'jumlahPembelianBelumLunas',
            'totalHutangAktif',
            'selisih',
            'jumlahPenjualan',
            'jumlahPembelian',
            'totalTransaksi'
        );
    }
}
