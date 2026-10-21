@extends('layouts.app')

@section('title', 'Laporan Keuangan & Laba Rugi')
@section('page_title', 'Laporan Keuangan & Laba Rugi')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h5 class="fw-bold mb-0 text-dark">Laporan Laba Rugi & Kinerja Finansial</h5>
                <span class="badge bg-warning text-dark"><i class="bi bi-shield-lock me-1"></i> Khusus Pemilik</span>
            </div>
            <p class="text-muted small mb-0">Analisis komprehensif pendapatan usaha, Harga Pokok Penjualan (HPP), beban operasional, dan laba bersih.</p>
        </div>
        <div>
            <a href="{{ route('laporan.keuangan.cetak', request()->query()) }}" target="_blank" class="btn btn-light border shadow-sm">
                <i class="bi bi-printer me-1 text-primary"></i> Cetak Laporan Keuangan Resmi
            </a>
        </div>
    </div>

    <!-- Filter Periode Laporan -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('laporan.keuangan') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control" value="{{ $dari }}">
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control" value="{{ $sampai }}">
                </div>
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100">
                        <i class="bi bi-funnel"></i> Tampilkan
                    </button>
                    @if(request()->hasAny(['dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('laporan.keuangan') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Metrik Ringkas Finansial -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Pendapatan Usaha</div>
                        <div class="stat-value text-dark fs-5">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Penjualan & penerimaan jasa</div>
                    </div>
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Laba Kotor (Gross)</div>
                        <div class="stat-value text-info fs-5">Rp {{ number_format($labaKotor, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Margin setelah HPP obat</div>
                    </div>
                    <div class="stat-icon-wrapper bg-info-subtle text-info">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Beban Operasional</div>
                        <div class="stat-value text-danger fs-5">Rp {{ number_format($totalBebanUsaha, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Beban operasional ruko & staf</div>
                    </div>
                    <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                        <i class="bi bi-calculator"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-{{ $labaBersih >= 0 ? 'success' : 'danger' }} border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title {{ $labaBersih >= 0 ? 'text-success' : 'text-danger' }} fw-bold">Laba Bersih (Net Profit)</div>
                        <div class="stat-value {{ $labaBersih >= 0 ? 'text-success' : 'text-danger' }} fs-5">Rp {{ number_format($labaBersih, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Keuntungan bersih apotek</div>
                    </div>
                    <div class="stat-icon-wrapper bg-{{ $labaBersih >= 0 ? 'success' : 'danger' }}-subtle text-{{ $labaBersih >= 0 ? 'success' : 'danger' }}">
                        <i class="bi bi-trophy-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Laporan Laba Rugi Komprehensif (Format Standar Akuntansi) -->
    <div class="row g-4">
        <!-- Kolom Kiri: Format Laba Rugi Resmi -->
        <div class="col-12 col-lg-8">
            <div class="card-azka p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                    <i class="bi bi-file-earmark-spreadsheet-fill text-success me-2"></i> Laporan Laba Rugi Periode: {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}
                </h6>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <tbody>
                            <!-- Bagian 1: PENDAPATAN USAHA -->
                            <tr class="table-light">
                                <th colspan="2" class="text-uppercase fw-bold text-dark">1. PENDAPATAN USAHA</th>
                            </tr>
                            <tr>
                                <td class="ps-4">Penjualan Obat Konsumen (POS Kasir)</td>
                                <td class="text-end fw-semibold text-dark">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="ps-4">Pendapatan Jasa / Layanan Non-Obat Lainnya</td>
                                <td class="text-end fw-semibold text-dark">Rp {{ number_format($pendapatanLain, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="fw-bold">
                                <td>TOTAL PENDAPATAN USAHA (A)</td>
                                <td class="text-end text-success fs-6">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</td>
                            </tr>

                            <!-- Bagian 2: HARGA POKOK PENJUALAN -->
                            <tr class="table-light">
                                <th colspan="2" class="text-uppercase fw-bold text-dark">2. HARGA POKOK PENJUALAN (HPP)</th>
                            </tr>
                            <tr>
                                <td class="ps-4">Beban Pokok Obat Terjual (Cost of Goods Sold)</td>
                                <td class="text-end fw-semibold text-danger">-Rp {{ number_format($hppPenjualan, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="fw-bold">
                                <td>TOTAL HARGA POKOK PENJUALAN (B)</td>
                                <td class="text-end text-danger fs-6">-Rp {{ number_format($hppPenjualan, 0, ',', '.') }}</td>
                            </tr>

                            <!-- LABA KOTOR -->
                            <tr class="table-info fw-bold">
                                <td>LABA KOTOR USAHA / GROSS PROFIT (C = A - B)</td>
                                <td class="text-end text-info fs-6">Rp {{ number_format($labaKotor, 0, ',', '.') }}</td>
                            </tr>

                            <!-- Bagian 3: BEBAN OPERASIONAL USAHA -->
                            <tr class="table-light">
                                <th colspan="2" class="text-uppercase fw-bold text-dark">3. BEBAN OPERASIONAL USAHA</th>
                            </tr>
                            <tr>
                                <td class="ps-4">Beban Listrik, Air & Internet</td>
                                <td class="text-end text-danger">-Rp {{ number_format($bebanListrik, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="ps-4">Beban Gaji Apoteker & Karyawan</td>
                                <td class="text-end text-danger">-Rp {{ number_format($bebanGaji, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="ps-4">Beban Sewa Gedung / Ruko</td>
                                <td class="text-end text-danger">-Rp {{ number_format($bebanSewa, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="ps-4">Beban Operasional Toko & ATK</td>
                                <td class="text-end text-danger">-Rp {{ number_format($bebanOperasionalToko, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="ps-4">Beban Usaha Lain-lain</td>
                                <td class="text-end text-danger">-Rp {{ number_format($bebanLainnya, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="fw-bold">
                                <td>TOTAL BEBAN OPERASIONAL (D)</td>
                                <td class="text-end text-danger fs-6">-Rp {{ number_format($totalBebanUsaha, 0, ',', '.') }}</td>
                            </tr>

                            <!-- LABA BERSIH -->
                            <tr class="table-success fw-extrabold fs-6">
                                <td>LABA BERSIH USAHA / NET PROFIT (C - D)</td>
                                <td class="text-end {{ $labaBersih >= 0 ? 'text-success' : 'text-danger' }}">
                                    Rp {{ number_format($labaBersih, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rekapitulasi Arus Kas Periode -->
        <div class="col-12 col-lg-4">
            <div class="card-azka p-4 mb-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                    <i class="bi bi-wallet2 text-primary me-2"></i> Rekap Arus Kas Riil Periode
                </h6>
                <div class="d-flex flex-column gap-3 small">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Total Kas Masuk (Inflow):</span>
                        <span class="fw-bold text-success fs-6">+Rp {{ number_format($kasMasukPeriode, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Total Kas Keluar (Outflow):</span>
                        <span class="fw-bold text-danger fs-6">-Rp {{ number_format($kasKeluarPeriode, 0, ',', '.') }}</span>
                    </div>
                    <div class="border-top pt-2 d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark">Arus Kas Bersih (Net Cash):</span>
                        <span class="fw-extrabold {{ $arusKasNet >= 0 ? 'text-success' : 'text-danger' }} fs-6">
                            Rp {{ number_format($arusKasNet, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Catatan Akuntansi -->
            <div class="card-azka p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-2 d-flex align-items-center">
                    <i class="bi bi-info-circle text-info me-2"></i> Keterangan Akuntansi
                </h6>
                <p class="small text-muted mb-0" style="line-height: 1.5;">
                    Perhitungan <strong>Laba Bersih</strong> menggunakan metode akrual komparatif, di mana HPP obat dihitung langsung dari biaya perolehan batch obat yang terjual secara faktual. Pengeluaran pembelian obat yang masih berupa stok persediaan belum dibebankan sebagai HPP melainkan sebagai aset berjalan.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
