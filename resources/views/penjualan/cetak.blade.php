<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran #{{ $penjualan->nomor_invoice }} — APOTEK AZKA JAYA FARMA</title>

    <!-- Google Fonts: Courier Prime & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    @php
        $printSize = request('ukuran') === 'a4' ? 'a4' : 'thermal';
        $apotekNama = config('apotek.identitas.nama', 'APOTEK AZKA JAYA FARMA');
        $apotekAlamat = config('apotek.identitas.alamat', 'Jln. Baringin RT 003/RW 013, Kel. Balai Gadang, Kec. Koto Tangah, Padang.');
        $apotekHp = config('apotek.identitas.hp', '081977040153');
    @endphp

    <style id="dynamicPrintPageStyle">
        @if($printSize === 'a4')
            @page {
                size: A4 portrait;
                margin: 12mm;
            }
        @else
            @page {
                size: 80mm auto;
                margin: 3mm 2mm;
            }
        @endif
    </style>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background-color: #F7FAF9;
            color: #111827;
            margin: 0;
            padding: 16px 12px 32px;
            font-size: 13px;
            line-height: 1.45;
        }

        /* Toolbar Preview Layar */
        .preview-toolbar {
            max-width: 680px;
            margin: 0 auto 16px;
            background: #FFFFFF;
            border: 1px solid #C8EEDF;
            border-radius: 10px;
            padding: 10px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 2px 8px rgba(7, 134, 111, 0.06);
        }

        .toolbar-group {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .toolbar-label {
            font-size: 12px;
            font-weight: 600;
            color: #164E43;
            margin-right: 4px;
        }

        .btn-tool {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #1F2937;
            transition: all 0.15s ease;
        }

        .btn-tool:hover {
            border-color: #07866F;
            background: #E8F8F1;
            color: #07866F;
        }

        .btn-tool.active {
            background: #E8F8F1;
            border-color: #07866F;
            color: #07866F;
        }

        .btn-tool-primary {
            background: #07866F;
            border-color: #07866F;
            color: #FFFFFF;
        }

        .btn-tool-primary:hover {
            background: #055C4D;
            border-color: #055C4D;
            color: #FFFFFF;
        }

        /* Kontainer Struk Thermal 80mm (Default) */
        .receipt-container {
            font-family: 'Courier Prime', 'Consolas', 'Courier New', monospace;
            width: 100%;
            max-width: 320px; /* ~80mm thermal */
            margin: 0 auto;
            background: #FFFFFF;
            color: #000000;
            padding: 16px 14px;
            border-radius: 6px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            font-size: 12px;
            line-height: 1.4;
        }

        /* Mode Kertas A4 */
        .receipt-container.mode-a4 {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            max-width: 680px;
            padding: 28px 32px;
            font-size: 13px;
            line-height: 1.5;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 10px;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .brand-name {
            font-weight: 700;
            font-size: 15px;
            letter-spacing: 0.4px;
            color: #000000;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .mode-a4 .brand-name {
            font-size: 18px;
        }

        .brand-address,
        .brand-phone {
            font-size: 11px;
            line-height: 1.35;
            color: #1F2937;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .mode-a4 .brand-address,
        .mode-a4 .brand-phone {
            font-size: 12.5px;
        }

        .brand-phone {
            margin-top: 2px;
            font-weight: 700;
        }

        .status-cancelled {
            margin-top: 6px;
            padding: 3px 6px;
            border: 1px dashed #DC2626;
            color: #DC2626;
            font-weight: 700;
            font-size: 11px;
            text-align: center;
        }

        .divider-dashed {
            border-top: 1px dashed #111827;
            margin: 10px 0;
        }

        .divider-solid {
            border-top: 1.5px solid #111827;
            margin: 8px 0;
        }

        .receipt-meta {
            font-size: 11.5px;
            line-height: 1.45;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .mode-a4 .receipt-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 24px;
            font-size: 12.5px;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 2px;
        }

        .meta-label {
            color: #374151;
            flex-shrink: 0;
        }

        .meta-value {
            text-align: right;
            font-weight: 600;
            color: #000000;
            word-break: break-word;
        }

        .section-heading {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #374151;
            margin-bottom: 6px;
        }

        .mode-a4 .section-heading {
            font-size: 12px;
        }

        .item-row {
            margin-bottom: 8px;
            padding-bottom: 6px;
            border-bottom: 1px dotted #CBD5E1;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .item-row:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .item-name {
            font-weight: 700;
            font-size: 12.5px;
            color: #000000;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .mode-a4 .item-name {
            font-size: 13.5px;
        }

        .item-calc {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            font-size: 11.5px;
            margin-top: 2px;
        }

        .mode-a4 .item-calc {
            font-size: 12.5px;
        }

        .item-subtotal {
            font-weight: 700;
            white-space: nowrap;
        }

        .item-batch {
            font-size: 10.5px;
            color: #374151;
            margin-top: 2px;
            word-break: break-word;
        }

        .mode-a4 .item-batch {
            font-size: 11.5px;
        }

        .receipt-totals {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            font-size: 12px;
            margin-bottom: 3px;
        }

        .mode-a4 .total-row {
            font-size: 13px;
        }

        .total-row.grand-total {
            font-size: 14.5px;
            font-weight: 700;
            color: #000000;
            padding: 5px 0;
            margin: 5px 0;
            border-top: 1px dashed #111827;
            border-bottom: 1px dashed #111827;
        }

        .mode-a4 .total-row.grand-total {
            font-size: 16px;
        }

        .receipt-footer {
            text-align: center;
            font-size: 11px;
            color: #1F2937;
            margin-top: 8px;
            line-height: 1.45;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .mode-a4 .receipt-footer {
            font-size: 12px;
        }

        .footer-thanks {
            font-weight: 700;
            color: #000000;
        }

        .footer-policy {
            margin-top: 5px;
            font-size: 10px;
            color: #374151;
        }

        .mode-a4 .footer-policy {
            font-size: 11px;
        }

        @media (max-width: 576px) {
            .preview-toolbar {
                flex-direction: column;
                align-items: stretch;
            }
            .toolbar-group {
                justify-content: center;
            }
            .mode-a4 .receipt-meta {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            html, body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .no-print,
            .preview-toolbar,
            nav,
            aside,
            header,
            .azka-sidebar,
            .azka-navbar {
                display: none !important;
            }

            .receipt-container {
                width: 76mm;
                max-width: 100%;
                margin: 0 auto;
                padding: 2mm 1mm;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            .receipt-container.mode-a4 {
                width: 100%;
                max-width: 180mm;
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Panel Pengaturan Ukuran & Aksi Cetak (Tidak ikut dicetak) -->
    <div class="preview-toolbar no-print">
        <div class="toolbar-group">
            <span class="toolbar-label"><i class="bi bi-aspect-ratio me-1"></i>Ukuran Cetak:</span>
            <button type="button" id="btnModeThermal" class="btn-tool {{ $printSize === 'thermal' ? 'active' : '' }}" onclick="setPrintMode('thermal')">
                <i class="bi bi-receipt"></i> Thermal 80 mm
            </button>
            <button type="button" id="btnModeA4" class="btn-tool {{ $printSize === 'a4' ? 'active' : '' }}" onclick="setPrintMode('a4')">
                <i class="bi bi-file-earmark-text"></i> Kertas A4
            </button>
        </div>
        <div class="toolbar-group">
            <button type="button" onclick="window.print()" class="btn-tool btn-tool-primary">
                <i class="bi bi-printer"></i> Cetak Struk
            </button>
            <a href="{{ route('penjualan.show', $penjualan->id) }}" class="btn-tool">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <button type="button" onclick="window.close()" class="btn-tool">
                Tutup
            </button>
        </div>
    </div>

    <!-- Kontainer Struk Pembayaran -->
    <div id="receiptContainer" class="receipt-container {{ $printSize === 'a4' ? 'mode-a4' : 'mode-thermal' }}">
        <!-- HEADER -->
        <div class="receipt-header">
            <div class="brand-name">{{ $apotekNama }}</div>
            <div class="brand-address">{{ $apotekAlamat }}</div>
            <div class="brand-phone">HP: {{ $apotekHp }}</div>
            @if($penjualan->status === 'dibatalkan')
                <div class="status-cancelled">*** TRANSAKSI DIBATALKAN ***</div>
            @endif
        </div>

        <div class="divider-solid"></div>

        <!-- INFORMASI TRANSAKSI -->
        <div class="receipt-meta">
            <div class="meta-row">
                <span class="meta-label">No. Struk</span>
                <span class="meta-value">{{ $penjualan->nomor_invoice }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Tanggal</span>
                <span class="meta-value">{{ $penjualan->tanggal_penjualan->format('d/m/Y H:i') }} WIB</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Kasir</span>
                <span class="meta-value">{{ $penjualan->user->name ?? 'Kasir' }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Pelanggan</span>
                <span class="meta-value">{{ $penjualan->nama_pelanggan }}</span>
            </div>
        </div>

        <div class="divider-dashed"></div>

        <!-- RINCIAN PEMBELIAN -->
        <div class="section-heading">Rincian Pembelian</div>
        <div class="receipt-items">
            @foreach($penjualan->details as $d)
                <div class="item-row">
                    <div class="item-name">{{ $d->obat->nama_obat ?? '-' }}</div>
                    <div class="item-calc">
                        <span>{{ $d->jumlah }} {{ $d->obat->satuan ?? 'Unit' }} &times; Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</span>
                        <span class="item-subtotal">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if(!empty($d->nomor_batch) || !empty($d->tanggal_kedaluwarsa))
                        <div class="item-batch">
                            @if(!empty($d->nomor_batch))
                                Batch: {{ $d->nomor_batch }}
                            @endif
                            @if(!empty($d->tanggal_kedaluwarsa))
                                {{ !empty($d->nomor_batch) ? ' | ' : '' }}ED: {{ \Carbon\Carbon::parse($d->tanggal_kedaluwarsa)->format('d/m/Y') }}
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="divider-dashed"></div>

        <!-- RINGKASAN PEMBAYARAN -->
        <div class="receipt-totals">
            <div class="total-row">
                <span>Subtotal</span>
                <span>Rp {{ number_format($penjualan->total_harga, 0, ',', '.') }}</span>
            </div>
            @if((float) $penjualan->diskon > 0)
                <div class="total-row">
                    <span>Diskon</span>
                    <span>-Rp {{ number_format($penjualan->diskon, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="total-row grand-total">
                <span>TOTAL TAGIHAN</span>
                <span>Rp {{ number_format($penjualan->total_bayar, 0, ',', '.') }}</span>
            </div>
            <div class="total-row">
                <span>Metode Pembayaran</span>
                <span><strong>{{ strtoupper($penjualan->metode_pembayaran) }}</strong></span>
            </div>
            <div class="total-row">
                <span>Uang Diterima</span>
                <span>Rp {{ number_format($penjualan->jumlah_diterima, 0, ',', '.') }}</span>
            </div>
            <div class="total-row">
                <span>Uang Kembalian</span>
                <span>Rp {{ number_format($penjualan->kembalian, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="divider-dashed"></div>

        <!-- FOOTER -->
        <div class="receipt-footer">
            <div class="footer-thanks">Terima kasih atas kunjungan Anda.</div>
            <div>Semoga lekas sembuh dan sehat selalu.</div>
            <div class="footer-policy">Obat yang sudah dibeli tidak dapat ditukar/dikembalikan.</div>
        </div>
    </div>

    <script>
        function setPrintMode(mode) {
            const container = document.getElementById('receiptContainer');
            const btnThermal = document.getElementById('btnModeThermal');
            const btnA4 = document.getElementById('btnModeA4');
            const pageStyle = document.getElementById('dynamicPrintPageStyle');

            if (mode === 'a4') {
                container.classList.remove('mode-thermal');
                container.classList.add('mode-a4');
                btnA4.classList.add('active');
                btnThermal.classList.remove('active');
                pageStyle.textContent = '@page { size: A4 portrait; margin: 12mm; }';
            } else {
                container.classList.remove('mode-a4');
                container.classList.add('mode-thermal');
                btnThermal.classList.add('active');
                btnA4.classList.remove('active');
                pageStyle.textContent = '@page { size: 80mm auto; margin: 3mm 2mm; }';
            }
        }
    </script>

</body>
</html>
