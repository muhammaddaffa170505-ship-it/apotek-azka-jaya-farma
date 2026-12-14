<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Keuangan — Apotek Azka Jaya Farma</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background-color: #F6F9F8; color: #1E293B; font-size: 0.9rem; }
        .preview-toolbar {
            max-width: 900px;
            margin: 18px auto 0;
            background: #FFFFFF;
            border: 1px solid #C5EBDD;
            border-radius: 10px;
            padding: 10px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .report-box {
            max-width: 900px;
            margin: 14px auto 30px;
            padding: 34px;
            background: #FFFFFF;
            border-radius: 10px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        }
        .header-brand { border-bottom: 2px solid #07866F; padding-bottom: 14px; margin-bottom: 24px; }
        @media print {
            body { background: none; font-size: 11pt; }
            .report-box { max-width: 100%; margin: 0; padding: 0; box-shadow: none; border: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="preview-toolbar no-print">
        <span class="small fw-semibold" style="color: #12453B;">
            <i class="bi bi-file-earmark-bar-graph me-1" style="color: #07866F;"></i> Pratinjau Cetak Laporan Keuangan
        </span>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm text-white fw-semibold px-3" style="background-color: #07866F;">
                <i class="bi bi-printer me-1"></i> Cetak Laporan Keuangan
            </button>
            <button onclick="window.close()" class="btn btn-sm btn-light border">
                <i class="bi bi-x-circle me-1"></i> Tutup Jendela
            </button>
        </div>
    </div>

    <div class="report-box">
        <div class="header-brand d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-1 text-uppercase" style="color: #07866F;">Apotek Azka Jaya Farma</h4>
                <div class="small text-muted">Sistem Manajemen Apotek</div>
            </div>
            <div class="text-end">
                <h5 class="fw-bold text-dark mb-0 text-uppercase">Laporan Keuangan</h5>
                <div class="small text-muted">
                    Periode: {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}
                </div>
            </div>
        </div>

        <table class="table table-bordered align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th>Ringkasan Komponen Keuangan</th>
                    <th class="text-center">Jumlah Transaksi</th>
                    <th class="text-end">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Total Nilai Penjualan (Transaksi Selesai)</td>
                    <td class="text-center">{{ $jumlahPenjualan }}</td>
                    <td class="text-end fw-bold" style="color: #07866F;">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Total Nilai Pembelian / Penerimaan Obat</td>
                    <td class="text-center">{{ $jumlahPembelian }}</td>
                    <td class="text-end fw-bold text-primary">Rp {{ number_format($totalPembelian, 0, ',', '.') }}</td>
                </tr>
                <tr class="table-light fw-bold">
                    <td>Selisih Penjualan dan Pembelian</td>
                    <td class="text-center">{{ $totalTransaksi }}</td>
                    <td class="text-end {{ $selisih >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $selisih >= 0 ? '' : '-' }}Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                    </td>
                </tr>
            </tbody>
        </table>

        <p class="small text-muted mb-4">
            * Catatan: Selisih penjualan dan pembelian dihitung langsung dari data transaksi penjualan dan pembelian pada periode laporan, bukan merupakan laba bersih.
        </p>

        <h6 class="fw-bold text-dark mb-2">Rincian Transaksi Penjualan ({{ $jumlahPenjualan }})</h6>
        <table class="table table-sm table-bordered mb-4">
            <thead class="table-light">
                <tr>
                    <th>No. Invoice</th>
                    <th>Tanggal</th>
                    <th>Kasir</th>
                    <th class="text-end">Total Bayar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penjualans as $p)
                    <tr>
                        <td class="font-monospace">{{ $p->nomor_invoice }}</td>
                        <td>{{ $p->tanggal_penjualan?->format('d/m/Y H:i') }}</td>
                        <td>{{ $p->user->name ?? '-' }}</td>
                        <td class="text-end">Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">Tidak ada data penjualan.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h6 class="fw-bold text-dark mb-2">Rincian Penerimaan / Pembelian Obat ({{ $jumlahPembelian }})</h6>
        <table class="table table-sm table-bordered mb-4">
            <thead class="table-light">
                <tr>
                    <th>No. Faktur</th>
                    <th>Tanggal</th>
                    <th>Pemasok</th>
                    <th class="text-end">Total Biaya</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pembelians as $pb)
                    <tr>
                        <td class="font-monospace">{{ $pb->nomor_faktur }}</td>
                        <td>{{ $pb->tanggal_pembelian?->format('d/m/Y') }}</td>
                        <td>{{ $pb->pemasok->nama_pemasok ?? '-' }}</td>
                        <td class="text-end">Rp {{ number_format($pb->total_biaya, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">Tidak ada data pembelian.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="row text-center mt-5">
            <div class="col-6">
                <div class="small text-muted mb-5">Dicetak Oleh</div>
                <div class="fw-bold text-dark">( {{ auth()->user()->name ?? 'Pemilik' }} )</div>
            </div>
            <div class="col-6">
                <div class="small text-muted mb-5">Pemilik Apotek</div>
                <div class="fw-bold text-dark">( Apotek Azka Jaya Farma )</div>
            </div>
        </div>
    </div>
</body>
</html>
