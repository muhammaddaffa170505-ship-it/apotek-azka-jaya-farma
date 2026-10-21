<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Keuangan Laba Rugi — Apotek Azka Jaya Farma</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            font-size: 0.9rem;
        }
        .report-box {
            max-width: 850px;
            margin: 20px auto;
            padding: 35px;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .header-brand {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 25px;
        }
        .table-statement th {
            background-color: #f1f5f9;
            font-weight: 700;
        }
        @media print {
            body {
                background: none;
                font-size: 11pt;
            }
            .report-box {
                max-width: 100%;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border: none;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="container text-center my-3 no-print">
        <div class="d-inline-flex gap-2">
            <button onclick="window.print()" class="btn btn-success shadow-sm">
                <i class="bi bi-printer me-1"></i> Cetak Laporan Keuangan
            </button>
            <button onclick="window.close()" class="btn btn-light border shadow-sm">
                <i class="bi bi-x-circle me-1"></i> Tutup Jendela
            </button>
        </div>
    </div>

    <div class="report-box">
        <!-- KOP Apotek -->
        <div class="header-brand d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-0 text-success text-uppercase">Apotek Azka Jaya Farma</h4>
                <div class="small text-muted">SIA: 503/SIA/DPMPTSP/2026 &bull; SIPA: 19850115/SIPA/2026</div>
                <div class="small text-muted">Jl. Raya Farmasi No. 12, Jawa Timur &bull; Telp: 0812-3456-7890</div>
            </div>
            <div class="text-end">
                <h5 class="fw-bold text-dark mb-0 text-uppercase">Laporan Laba Rugi</h5>
                <div class="small text-muted">
                    Periode: {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}
                </div>
            </div>
        </div>

        <!-- Tabel Laba Rugi -->
        <table class="table table-bordered table-statement align-middle mb-4">
            <tbody>
                <!-- 1. PENDAPATAN USAHA -->
                <tr class="table-light">
                    <th colspan="2" class="text-dark text-uppercase">1. PENDAPATAN USAHA</th>
                </tr>
                <tr>
                    <td class="ps-4">Penjualan Obat Konsumen</td>
                    <td class="text-end">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="ps-4">Pendapatan Layanan Non-Obat / Jasa</td>
                    <td class="text-end">Rp {{ number_format($pendapatanLain, 0, ',', '.') }}</td>
                </tr>
                <tr class="fw-bold">
                    <td>TOTAL PENDAPATAN USAHA</td>
                    <td class="text-end text-success">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</td>
                </tr>

                <!-- 2. HPP -->
                <tr class="table-light">
                    <th colspan="2" class="text-dark text-uppercase">2. BEBAN POKOK PENJUALAN (HPP)</th>
                </tr>
                <tr>
                    <td class="ps-4">Biaya Perolehan Obat Terjual (COGS)</td>
                    <td class="text-end text-danger">-Rp {{ number_format($hppPenjualan, 0, ',', '.') }}</td>
                </tr>
                <tr class="fw-bold">
                    <td>TOTAL BEBAN POKOK PENJUALAN</td>
                    <td class="text-end text-danger">-Rp {{ number_format($hppPenjualan, 0, ',', '.') }}</td>
                </tr>

                <!-- LABA KOTOR -->
                <tr class="table-info fw-bold fs-6">
                    <td>LABA KOTOR USAHA (GROSS PROFIT)</td>
                    <td class="text-end text-dark">Rp {{ number_format($labaKotor, 0, ',', '.') }}</td>
                </tr>

                <!-- 3. BEBAN OPERASIONAL -->
                <tr class="table-light">
                    <th colspan="2" class="text-dark text-uppercase">3. BEBAN OPERASIONAL USAHA</th>
                </tr>
                <tr>
                    <td class="ps-4">Beban Listrik, Air & Internet</td>
                    <td class="text-end text-danger">-Rp {{ number_format($bebanListrik, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="ps-4">Beban Gaji Apoteker & Staf</td>
                    <td class="text-end text-danger">-Rp {{ number_format($bebanGaji, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="ps-4">Beban Sewa Tempat</td>
                    <td class="text-end text-danger">-Rp {{ number_format($bebanSewa, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="ps-4">Beban Operasional Toko & ATK</td>
                    <td class="text-end text-danger">-Rp {{ number_format($bebanOperasionalToko, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="ps-4">Beban Usaha Lainnya</td>
                    <td class="text-end text-danger">-Rp {{ number_format($bebanLainnya, 0, ',', '.') }}</td>
                </tr>
                <tr class="fw-bold">
                    <td>TOTAL BEBAN OPERASIONAL USAHA</td>
                    <td class="text-end text-danger">-Rp {{ number_format($totalBebanUsaha, 0, ',', '.') }}</td>
                </tr>

                <!-- LABA BERSIH -->
                <tr class="table-success fw-extrabold fs-5">
                    <td>LABA BERSIH USAHA (NET PROFIT)</td>
                    <td class="text-end {{ $labaBersih >= 0 ? 'text-success' : 'text-danger' }}">
                        Rp {{ number_format($labaBersih, 0, ',', '.') }}
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tanda Tangan -->
        <div class="row text-center mt-5">
            <div class="col-6">
                <div class="small text-muted mb-5">Petugas Pembukuan / Akuntansi</div>
                <div class="fw-bold text-dark">( ............................................ )</div>
                <small class="text-muted">Apotek Azka Jaya Farma</small>
            </div>
            <div class="col-6">
                <div class="small text-muted mb-5">Pemilik Usaha</div>
                <div class="fw-bold text-dark">( Bapak Azka )</div>
                <small class="text-muted">Apotek Azka Jaya Farma</small>
            </div>
        </div>
    </div>

</body>
</html>
