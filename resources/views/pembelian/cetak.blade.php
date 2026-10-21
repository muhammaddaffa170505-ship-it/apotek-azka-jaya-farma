<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Faktur Pembelian #{{ $pembelian->nomor_faktur }} — Apotek Azka Jaya Farma</title>
    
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
        .invoice-box {
            max-width: 850px;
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
        .table-invoice th {
            background-color: #f1f5f9;
            font-weight: 600;
        }
        @media print {
            body {
                background: none;
                font-size: 11pt;
            }
            .invoice-box {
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

    <!-- Tombol Navigasi Cetak (Disembunyikan saat mode cetak) -->
    <div class="container text-center my-3 no-print">
        <div class="d-inline-flex gap-2">
            <button onclick="window.print()" class="btn btn-success shadow-sm">
                <i class="bi bi-printer me-1"></i> Cetak Dokumen Faktur
            </button>
            <button onclick="window.close()" class="btn btn-light border shadow-sm">
                <i class="bi bi-x-circle me-1"></i> Tutup Jendela
            </button>
        </div>
    </div>

    <!-- Kotak Faktur Resmi -->
    <div class="invoice-box">
        <!-- KOP Apotek -->
        <div class="header-brand d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-0 text-success text-uppercase">Apotek Azka Jaya Farma</h4>
                <div class="small text-muted">SIA: 503/SIA/DPMPTSP/2026 &bull; SIPA: 19850115/SIPA/2026</div>
                <div class="small text-muted">Jl. Raya Farmasi No. 12, Jawa Timur &bull; Telp / WA: 0812-3456-7890</div>
            </div>
            <div class="text-end">
                <h5 class="fw-bold text-dark mb-0 text-uppercase">Bukti Penerimaan Faktur</h5>
                <div class="font-monospace fw-bold fs-6 text-primary">{{ $pembelian->nomor_faktur }}</div>
            </div>
        </div>

        <!-- Metadata Transaksi -->
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="p-3 bg-light rounded border">
                    <div class="fw-bold text-dark mb-1">Pemasok / Distributor:</div>
                    <div class="fs-6 fw-bold text-success">{{ $pembelian->pemasok->nama_pemasok ?? '-' }}</div>
                    <div class="small text-muted">Kode PBF: {{ $pembelian->pemasok->kode_pemasok ?? '-' }}</div>
                    <div class="small text-muted">Kontak: {{ $pembelian->pemasok->nama_kontak ?? '-' }} ({{ $pembelian->pemasok->telepon ?? '-' }})</div>
                    <div class="small text-muted">{{ $pembelian->pemasok->alamat ?? '-' }}</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Tanggal Faktur:</span>
                        <span class="fw-bold text-dark">{{ $pembelian->tanggal_pembelian->format('d/m/Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Status Pembayaran:</span>
                        @if($pembelian->status_pembayaran === 'lunas')
                            <span class="badge bg-success">Lunas</span>
                        @else
                            <span class="badge bg-danger">Belum Lunas (Tempo)</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Metode Pembayaran:</span>
                        <span class="text-uppercase fw-semibold">{{ $pembelian->metode_pembayaran }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Petugas Penerima:</span>
                        <span class="fw-semibold text-dark">{{ $pembelian->user->name ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Item Obat -->
        <table class="table table-bordered table-invoice align-middle mb-4">
            <thead>
                <tr>
                    <th style="width: 40px;" class="text-center">No</th>
                    <th>Nama Obat & Sediaan</th>
                    <th>No. Batch</th>
                    <th class="text-center">Tgl ED</th>
                    <th class="text-center">Kuantitas</th>
                    <th class="text-end">Harga Beli</th>
                    <th class="text-end">Subtotal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pembelian->details as $idx => $d)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $d->obat->nama_obat ?? '-' }}</div>
                            <small class="text-muted font-monospace">{{ $d->obat->kode_obat ?? '-' }}</small>
                        </td>
                        <td>
                            <span class="font-monospace fw-semibold">{{ $d->nomor_batch }}</span>
                        </td>
                        <td class="text-center">
                            {{ \Carbon\Carbon::parse($d->tanggal_kedaluwarsa)->format('d/m/Y') }}
                        </td>
                        <td class="text-center fw-bold">
                            {{ $d->jumlah }} <small class="text-muted">{{ $d->obat->satuan ?? '' }}</small>
                        </td>
                        <td class="text-end">
                            Rp {{ number_format($d->harga_beli_satuan, 0, ',', '.') }}
                        </td>
                        <td class="text-end fw-bold">
                            Rp {{ number_format($d->subtotal, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <td colspan="6" class="text-end fw-bold">Total Pembayaran Faktur:</td>
                    <td class="text-end fw-extrabold text-success fs-6">
                        Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>

        @if($pembelian->catatan)
            <div class="small text-muted mb-4">
                <strong>Catatan Faktur:</strong> {{ $pembelian->catatan }}
            </div>
        @endif

        <!-- Area Tanda Tangan -->
        <div class="row text-center mt-5">
            <div class="col-6">
                <div class="small text-muted mb-5">Pengirim / Sales PBF</div>
                <div class="fw-bold text-dark">( ............................................ )</div>
                <small class="text-muted">{{ $pembelian->pemasok->nama_pemasok ?? 'Distributor' }}</small>
            </div>
            <div class="col-6">
                <div class="small text-muted mb-5">Petugas Penerima Apotek</div>
                <div class="fw-bold text-dark">( {{ $pembelian->user->name ?? 'Apoteker / Kasir' }} )</div>
                <small class="text-muted">Apotek Azka Jaya Farma</small>
            </div>
        </div>
    </div>

</body>
</html>
