<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Arus Kas Keuangan — Apotek Azka Jaya Farma</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            font-size: 0.85rem;
        }
        .report-box {
            max-width: 950px;
            margin: 20px auto;
            padding: 30px;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .header-brand {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .table-report th {
            background-color: #f1f5f9;
            font-weight: 600;
            font-size: 0.8rem;
        }
        .table-report td {
            font-size: 0.8rem;
        }
        @media print {
            body {
                background: none;
                font-size: 10pt;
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

    <!-- Tombol Navigasi Cetak -->
    <div class="container text-center my-3 no-print">
        <div class="d-inline-flex gap-2">
            <button onclick="window.print()" class="btn btn-success shadow-sm">
                <i class="bi bi-printer me-1"></i> Cetak Rekapitulasi Kas
            </button>
            <button onclick="window.close()" class="btn btn-light border shadow-sm">
                <i class="bi bi-x-circle me-1"></i> Tutup Jendela
            </button>
        </div>
    </div>

    <!-- Kotak Laporan Resmi -->
    <div class="report-box">
        <!-- KOP Apotek -->
        <div class="header-brand d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-0 text-success text-uppercase">Apotek Azka Jaya Farma</h4>
                <div class="small text-muted">SIA: 503/SIA/DPMPTSP/2026 &bull; SIPA: 19850115/SIPA/2026</div>
                <div class="small text-muted">Jl. Raya Farmasi No. 12, Jawa Timur &bull; Telp: 0812-3456-7890</div>
            </div>
            <div class="text-end">
                <h5 class="fw-bold text-dark mb-0 text-uppercase">Buku Rekapitulasi Arus Kas</h5>
                <div class="small text-muted">
                    Periode: {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}
                </div>
            </div>
        </div>

        <!-- Ringkasan Saldo KPI -->
        <div class="row g-2 mb-4 text-center">
            <div class="col-4">
                <div class="p-3 bg-light rounded border">
                    <div class="small text-muted">Total Pemasukan Kas (+)</div>
                    <div class="fs-6 fw-bold text-success">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-4">
                <div class="p-3 bg-light rounded border">
                    <div class="small text-muted">Total Pengeluaran Kas (-)</div>
                    <div class="fs-6 fw-bold text-danger">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-4">
                <div class="p-3 bg-light rounded border">
                    <div class="small text-muted">Saldo Arus Kas Bersih</div>
                    <div class="fs-6 fw-extrabold {{ $saldoBersih >= 0 ? 'text-success' : 'text-danger' }}">
                        Rp {{ number_format($saldoBersih, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Rincian Buku Kas -->
        <table class="table table-bordered table-report align-middle mb-4">
            <thead>
                <tr>
                    <th style="width: 35px;" class="text-center">No</th>
                    <th style="width: 85px;">Tanggal</th>
                    <th>Kode Transaksi</th>
                    <th>Kategori</th>
                    <th>Keterangan / Referensi</th>
                    <th style="width: 70px;">Metode</th>
                    <th class="text-end" style="width: 130px;">Pemasukan (+)</th>
                    <th class="text-end" style="width: 130px;">Pengeluaran (-)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksis as $idx => $t)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $t->tanggal->format('d/m/Y') }}</td>
                        <td class="font-monospace small fw-semibold">{{ $t->kode_transaksi }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $t->kategori)) }}</td>
                        <td class="small">{{ $t->keterangan }}</td>
                        <td class="text-uppercase small">{{ $t->metode_pembayaran }}</td>
                        <td class="text-end text-success fw-semibold">
                            {{ $t->jenis === 'pemasukan' ? 'Rp ' . number_format($t->nominal, 0, ',', '.') : '-' }}
                        </td>
                        <td class="text-end text-danger fw-semibold">
                            {{ $t->jenis === 'pengeluaran' ? 'Rp ' . number_format($t->nominal, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            Tidak ada transaksi kas tercatat pada rentang periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="6" class="text-end">Total Kumulatif:</td>
                    <td class="text-end text-success">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</td>
                    <td class="text-end text-danger">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</td>
                </tr>
                <tr class="table-light fw-extrabold">
                    <td colspan="6" class="text-end">Saldo Arus Kas Bersih Periode Ini:</td>
                    <td colspan="2" class="text-end fs-6 {{ $saldoBersih >= 0 ? 'text-success' : 'text-danger' }}">
                        Rp {{ number_format($saldoBersih, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>

        <!-- Area Tanda Tangan Laporan -->
        <div class="row text-center mt-5">
            <div class="col-6">
                <div class="small text-muted mb-5">Petugas Pembukuan / Kasir</div>
                <div class="fw-bold text-dark">( ............................................ )</div>
                <small class="text-muted">Apotek Azka Jaya Farma</small>
            </div>
            <div class="col-6">
                <div class="small text-muted mb-5">Pemilik Apotek</div>
                <div class="fw-bold text-dark">( Bapak Azka )</div>
                <small class="text-muted">Penanggung Jawab Usaha</small>
            </div>
        </div>
    </div>

</body>
</html>
