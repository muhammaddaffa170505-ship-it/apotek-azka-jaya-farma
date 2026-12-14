<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Faktur Pembelian #{{ $pembelian->nomor_faktur }} — Apotek Azka Jaya Farma</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background-color: #F6F9F8;
            color: #1E293B;
            font-size: 0.9rem;
        }
        .preview-toolbar {
            max-width: 850px;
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
        .invoice-box {
            max-width: 850px;
            margin: 14px auto 30px;
            padding: 32px;
            background: #FFFFFF;
            border-radius: 10px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        }
        .header-brand {
            border-bottom: 2px solid #07866F;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }
        .table-invoice th {
            background-color: #F8FAFC;
            color: #475569;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-weight: 700;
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
    <div class="preview-toolbar no-print">
        <span class="small fw-semibold" style="color: #12453B;">
            <i class="bi bi-file-earmark-text me-1" style="color: #07866F;"></i> Pratinjau Bukti Penerimaan Faktur
        </span>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm text-white fw-semibold px-3" style="background-color: #07866F;">
                <i class="bi bi-printer me-1"></i> Cetak Dokumen Faktur
            </button>
            <button onclick="window.close()" class="btn btn-sm btn-light border">
                <i class="bi bi-x-circle me-1"></i> Tutup Jendela
            </button>
        </div>
    </div>

    <div class="invoice-box">
        <div class="header-brand d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-1 text-uppercase" style="color: #07866F;">Apotek Azka Jaya Farma</h4>
                <div class="small text-muted">{{ config('apotek.identitas.alamat') }}</div>
                <div class="small text-muted">Telp / WA: {{ config('apotek.identitas.hp') }}</div>
            </div>
            <div class="text-end">
                <h5 class="fw-bold text-dark mb-0 text-uppercase">Bukti Penerimaan Faktur</h5>
                <div class="font-monospace fw-bold fs-6" style="color: #07866F;">{{ $pembelian->nomor_faktur }}</div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="p-3 bg-light rounded border h-100">
                    <div class="fw-bold text-dark mb-1">Pemasok / Distributor:</div>
                    <div class="fs-6 fw-bold" style="color: #07866F;">{{ $pembelian->pemasok->nama_pemasok ?? '-' }}</div>
                    <div class="small text-muted">Kode PBF: {{ $pembelian->pemasok->kode_pemasok ?? '-' }}</div>
                    <div class="small text-muted">Kontak: {{ $pembelian->pemasok->nama_kontak ?? '-' }} ({{ $pembelian->pemasok->telepon ?? '-' }})</div>
                    <div class="small text-muted">{{ $pembelian->pemasok->alamat ?? '-' }}</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 bg-light rounded border h-100">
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
                    @if($pembelian->status_pembayaran === 'belum_lunas' && $pembelian->tanggal_jatuh_tempo)
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Jatuh Tempo:</span>
                            <span class="fw-bold text-danger">{{ $pembelian->tanggal_jatuh_tempo->format('d/m/Y') }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Metode Pembayaran:</span>
                        <span class="text-uppercase fw-semibold">{{ $pembelian->metode_pembayaran ?: 'Belum Dibayar (Tempo)' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Petugas Penerima:</span>
                        <span class="fw-semibold text-dark">{{ $pembelian->user->name ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <table class="table table-bordered table-invoice align-middle mb-4">
            <thead>
                <tr>
                    <th style="width: 40px;" class="text-center">No</th>
                    <th>Nama Obat &amp; Sediaan</th>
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
                        <td><span class="font-monospace fw-semibold">{{ $d->nomor_batch }}</span></td>
                        <td class="text-center">{{ \Carbon\Carbon::parse($d->tanggal_kedaluwarsa)->format('d/m/Y') }}</td>
                        <td class="text-center fw-bold">{{ $d->jumlah }} <small class="text-muted">{{ $d->obat->satuan ?? '' }}</small></td>
                        <td class="text-end">Rp {{ number_format($d->harga_beli_satuan, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <td colspan="6" class="text-end fw-bold">Total Pembayaran Faktur:</td>
                    <td class="text-end fw-bold fs-6" style="color: #07866F;">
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
