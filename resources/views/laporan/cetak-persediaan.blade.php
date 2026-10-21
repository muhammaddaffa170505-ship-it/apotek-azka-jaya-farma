<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Persediaan Obat — Apotek Azka Jaya Farma</title>
    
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

    <div class="container text-center my-3 no-print">
        <div class="d-inline-flex gap-2">
            <button onclick="window.print()" class="btn btn-success shadow-sm">
                <i class="bi bi-printer me-1"></i> Cetak Laporan Persediaan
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
                <h5 class="fw-bold text-dark mb-0 text-uppercase">Laporan Rekapitulasi Persediaan Obat</h5>
                <div class="small text-muted">Tanggal Cetak: {{ date('d/m/Y H:i') }} WIB</div>
            </div>
        </div>

        <div class="alert alert-light border p-3 mb-4 d-flex justify-content-between align-items-center">
            <div>
                <span class="text-muted">Total Jumlah Varian Obat Terdaftar:</span>
                <strong>{{ $obats->count() }} Jenis</strong>
            </div>
            <div>
                <span class="text-muted">Total Valuasi Nilai Aset Persediaan:</span>
                <strong class="text-success fs-6">Rp {{ number_format($totalNilaiPersediaan, 0, ',', '.') }}</strong>
            </div>
        </div>

        <!-- Tabel Rincian -->
        <table class="table table-bordered table-report align-middle mb-4">
            <thead>
                <tr>
                    <th style="width: 35px;" class="text-center">No</th>
                    <th>Kode</th>
                    <th>Nama Obat</th>
                    <th>Kategori</th>
                    <th>Golongan</th>
                    <th>Rak</th>
                    <th class="text-center">Stok</th>
                    <th class="text-end">Harga Beli</th>
                    <th class="text-end">Nilai Persediaan</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @php $totalNilai = 0; @endphp
                @forelse($obats as $idx => $o)
                    @php
                        $nilai = $o->total_stok * $o->harga_beli;
                        $totalNilai += $nilai;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="font-monospace small">{{ $o->kode_obat }}</td>
                        <td class="fw-bold text-dark">{{ $o->nama_obat }}</td>
                        <td>{{ $o->kategori->nama_kategori ?? '-' }}</td>
                        <td>{{ $o->golongan_obat }}</td>
                        <td>{{ $o->lokasi_rak ?: '-' }}</td>
                        <td class="text-center fw-bold">{{ $o->total_stok }} {{ $o->satuan }}</td>
                        <td class="text-end">Rp {{ number_format($o->harga_beli, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold">Rp {{ number_format($nilai, 0, ',', '.') }}</td>
                        <td class="text-center">
                            @if($o->total_stok <= 0)
                                <span class="badge bg-danger">Habis</span>
                            @elseif($o->isStokMenipis())
                                <span class="badge bg-warning text-dark">Menipis</span>
                            @else
                                <span class="badge bg-success">Aman</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">
                            Tidak ada data obat terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="8" class="text-end">Grand Total Nilai Aset:</td>
                    <td class="text-end text-success fs-6">Rp {{ number_format($totalNilai, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <!-- Tanda Tangan -->
        <div class="row text-center mt-5">
            <div class="col-6">
                <div class="small text-muted mb-5">Petugas Gudang / Farmasi</div>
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
