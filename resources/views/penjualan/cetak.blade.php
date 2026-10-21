<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran #{{ $penjualan->nomor_invoice }} — Apotek Azka Jaya Farma</title>
    
    <!-- Google Fonts: Plus Jakarta Sans & Courier Prime -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            font-family: 'Courier Prime', monospace, 'Plus Jakarta Sans', Arial, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 20px;
            font-size: 13px;
            line-height: 1.4;
        }

        .receipt-container {
            width: 320px; /* Standard 80mm thermal width */
            margin: 0 auto;
            background: #ffffff;
            padding: 16px 14px;
            border-radius: 6px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 8px;
        }

        .brand-name {
            font-weight: 700;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .brand-sub {
            font-size: 10px;
            line-height: 1.2;
            color: #475569;
        }

        .dashed-line {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }

        .receipt-meta {
            font-size: 11px;
            line-height: 1.3;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
        }

        .item-row {
            margin-bottom: 6px;
        }

        .item-name {
            font-weight: 700;
            font-size: 12px;
        }

        .item-calc {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }

        .item-batch {
            font-size: 9px;
            color: #64748b;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            margin-bottom: 2px;
        }

        .total-row.grand-total {
            font-size: 14px;
            font-weight: 700;
            margin-top: 4px;
        }

        .receipt-footer {
            text-align: center;
            font-size: 10px;
            color: #475569;
            margin-top: 10px;
            line-height: 1.3;
        }

        .actions-panel {
            text-align: center;
            margin-bottom: 15px;
        }

        .btn-action {
            display: inline-block;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            margin: 0 2px;
        }

        .btn-print {
            background: #15803d;
            border-color: #15803d;
            color: #ffffff;
        }

        @media print {
            body {
                background: none;
                padding: 0;
                margin: 0;
            }
            .receipt-container {
                width: 100%;
                max-width: 320px;
                padding: 0;
                margin: 0;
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

    <!-- Tombol Aksi Layar (Disembunyikan saat mencetak) -->
    <div class="actions-panel no-print">
        <button onclick="window.print()" class="btn-action btn-print">
            <i class="bi bi-printer"></i> Cetak Struk
        </button>
        <button onclick="window.close()" class="btn-action">
            Tutup
        </button>
    </div>

    <!-- Kontainer Struk Thermal -->
    <div class="receipt-container">
        <!-- Header Struk -->
        <div class="receipt-header">
            <div class="brand-name">Apotek Azka Jaya Farma</div>
            <div class="brand-sub">SIA: 503/SIA/DPMPTSP/2026</div>
            <div class="brand-sub">Jl. Raya Farmasi No. 12, Jawa Timur</div>
            <div class="brand-sub">Telp / WA: 0812-3456-7890</div>
        </div>

        <div class="dashed-line"></div>

        <!-- Metadata Transaksi -->
        <div class="receipt-meta">
            <div class="meta-row">
                <span>No. Struk</span>
                <span><strong>{{ $penjualan->nomor_invoice }}</strong></span>
            </div>
            <div class="meta-row">
                <span>Waktu</span>
                <span>{{ $penjualan->tanggal_penjualan->format('d/m/Y H:i') }}</span>
            </div>
            <div class="meta-row">
                <span>Kasir</span>
                <span>{{ $penjualan->user->name ?? 'Kasir' }}</span>
            </div>
            <div class="meta-row">
                <span>Pelanggan</span>
                <span>{{ $penjualan->nama_pelanggan }}</span>
            </div>
        </div>

        <div class="dashed-line"></div>

        <!-- Rincian Item Obat -->
        <div class="receipt-items">
            @foreach($penjualan->details as $d)
                <div class="item-row">
                    <div class="item-name">{{ $d->obat->nama_obat ?? '-' }}</div>
                    <div class="item-calc">
                        <span>{{ $d->jumlah }} {{ $d->obat->satuan ?? '' }} x Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</span>
                        <span>Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="item-batch">
                        Batch: {{ $d->nomor_batch }} (ED: {{ \Carbon\Carbon::parse($d->tanggal_kedaluwarsa)->format('m/Y') }})
                    </div>
                </div>
            @endforeach
        </div>

        <div class="dashed-line"></div>

        <!-- Rincian Pembayaran -->
        <div class="receipt-totals">
            <div class="total-row">
                <span>Subtotal</span>
                <span>Rp {{ number_format($penjualan->total_harga, 0, ',', '.') }}</span>
            </div>
            @if($penjualan->diskon > 0)
                <div class="total-row">
                    <span>Diskon</span>
                    <span>-Rp {{ number_format($penjualan->diskon, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="total-row grand-total">
                <span>TOTAL</span>
                <span>Rp {{ number_format($penjualan->total_bayar, 0, ',', '.') }}</span>
            </div>
            <div class="total-row">
                <span>Metode</span>
                <span>{{ strtoupper($penjualan->metode_pembayaran) }}</span>
            </div>
            <div class="total-row">
                <span>Bayar</span>
                <span>Rp {{ number_format($penjualan->jumlah_diterima, 0, ',', '.') }}</span>
            </div>
            <div class="total-row">
                <span>Kembalian</span>
                <span>Rp {{ number_format($penjualan->kembalian, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="dashed-line"></div>

        <!-- Footer Struk -->
        <div class="receipt-footer">
            <div>Terima Kasih atas Kunjungan Anda</div>
            <div>Semoga Lekas Sembuh &amp; Sehat Selalu</div>
            <div style="margin-top: 4px; font-size: 8.5px;">Obat yang sudah dibeli tidak dapat ditukar/dikembalikan</div>
        </div>
    </div>

</body>
</html>
