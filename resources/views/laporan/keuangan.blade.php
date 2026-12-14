@extends('layouts.app')

@section('title', 'Laporan Keuangan')
@section('page_title', 'Laporan Keuangan')
@section('page_subtitle', 'Rekapitulasi nilai penjualan dan penerimaan obat berdasarkan periode operasional')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h2 class="azka-page-header-title mb-0">Laporan Keuangan Apotek</h2>
                <span class="azka-badge azka-badge-warning">
                    <i class="bi bi-shield-lock"></i>
                    <span>Khusus Pemilik</span>
                </span>
            </div>
            <p class="azka-page-header-desc mt-1">Rekapitulasi nilai penjualan dan pembelian berdasarkan transaksi operasional yang tersimpan pada sistem.</p>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('laporan.keuangan.cetak', ['dari_tanggal' => $dari, 'sampai_tanggal' => $sampai]) }}" target="_blank" class="btn btn-azka-secondary">
                <i class="bi bi-printer text-azka"></i>
                <span>Cetak Laporan</span>
            </a>
            <a href="{{ route('laporan.keuangan.export', ['dari_tanggal' => $dari, 'sampai_tanggal' => $sampai]) }}" class="btn btn-azka-primary">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Ekspor CSV / Excel</span>
            </a>
        </div>
    </div>

    <!-- Filter Periode Laporan -->
    <div class="azka-filter-card">
        <form method="GET" action="{{ route('laporan.keuangan') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="laporan_dari" class="form-label">Dari Tanggal</label>
                <input type="date" id="laporan_dari" name="dari_tanggal" class="form-control" value="{{ $dari }}">
            </div>
            <div class="col-12 col-md-5">
                <label for="laporan_sampai" class="form-label">Sampai Tanggal</label>
                <input type="date" id="laporan_sampai" name="sampai_tanggal" class="form-control" value="{{ $sampai }}">
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-azka-primary w-100">
                    <i class="bi bi-funnel"></i>
                    <span>Tampilkan</span>
                </button>
                @if(request()->hasAny(['dari_tanggal', 'sampai_tanggal']))
                    <a href="{{ route('laporan.keuangan') }}" class="btn btn-azka-secondary px-2" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Ringkasan Keuangan Periode -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget azka-kpi-accent-success h-100">
                <div>
                    <div class="stat-title">Total Nilai Penjualan</div>
                    <div class="stat-value stat-value-money text-azka">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</div>
                    <div class="stat-desc">{{ $jumlahPenjualan }} transaksi selesai</div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-cart-check"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Total Nilai Pembelian</div>
                    <div class="stat-value stat-value-money" style="color: var(--info-text);">Rp {{ number_format($totalPembelian, 0, ',', '.') }}</div>
                    <div class="stat-desc tabular-nums">
                        {{ $jumlahPembelian }} faktur
                        @if(($totalPembelianBelumLunas ?? 0) > 0)
                            &bull; <span class="text-danger fw-semibold">Utang: Rp {{ number_format($totalPembelianBelumLunas, 0, ',', '.') }}</span>
                        @endif
                    </div>
                </div>
                <div class="stat-icon-box stat-info">
                    <i class="bi bi-box-arrow-in-down"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Ringkasan Transaksi</div>
                    <div class="stat-value">{{ number_format($totalTransaksi) }}</div>
                    <div class="stat-desc tabular-nums">{{ $jumlahPenjualan }} Jual &bull; {{ $jumlahPembelian }} Beli</div>
                </div>
                <div class="stat-icon-box stat-warning">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget {{ $selisih >= 0 ? 'azka-kpi-accent-success' : 'azka-kpi-accent-danger' }} h-100">
                <div>
                    <div class="stat-title">Selisih Penjualan &amp; Pembelian</div>
                    <div class="stat-value stat-value-money {{ $selisih >= 0 ? 'text-azka' : 'text-danger' }}">
                        {{ $selisih >= 0 ? '+' : '-' }}Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                    </div>
                    <div class="stat-desc">Penjualan dikurangi pembelian</div>
                </div>
                <div class="stat-icon-box {{ $selisih >= 0 ? 'stat-mint' : 'stat-danger' }}">
                    <i class="bi bi-calculator"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Catatan Penting -->
    <div class="azka-alert azka-alert-neutral d-flex align-items-start gap-2 small mb-4">
        <i class="bi bi-info-circle-fill text-azka fs-5 flex-shrink-0"></i>
        <div>
            <strong>Periode Laporan:</strong> {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}.
            Nilai <strong>Selisih Penjualan dan Pembelian</strong> merupakan perbandingan langsung antara total transaksi penjualan selesai dan total transaksi penerimaan obat pada periode terpilih, bukan angka laba bersih karena belum memperhitungkan nilai sisa persediaan maupun komponen biaya operasional lainnya.
        </div>
    </div>

    <!-- Ringkasan Rekapitulasi -->
    <div class="azka-card mb-4">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                </div>
                <h6>Ringkasan Rekapitulasi Keuangan Periode</h6>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-azka mb-0">
                <tbody>
                    <tr>
                        <td class="fw-semibold">Total Nilai Penjualan ({{ $jumlahPenjualan }} transaksi selesai)</td>
                        <td class="text-end fw-bold text-azka tabular-nums">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Total Nilai Pembelian / Penerimaan Obat ({{ $jumlahPembelian }} faktur)</td>
                        <td class="text-end fw-bold tabular-nums" style="color: var(--info-text);">Rp {{ number_format($totalPembelian, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="ps-4 small text-muted">&bull; Pembelian Lunas (Sudah Pengeluaran Kas)</td>
                        <td class="text-end small fw-semibold text-dark tabular-nums">Rp {{ number_format($totalPembelianLunas ?? $totalPembelian, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="ps-4 small text-muted">&bull; Pembelian Belum Lunas / Tempo ({{ $jumlahPembelianBelumLunas ?? 0 }} faktur)</td>
                        <td class="text-end small fw-semibold tabular-nums {{ ($totalPembelianBelumLunas ?? 0) > 0 ? 'text-danger' : 'text-muted' }}">Rp {{ number_format($totalPembelianBelumLunas ?? 0, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="fw-bold">Selisih Penjualan dan Pembelian</td>
                        <td class="text-end fw-bold fs-6 tabular-nums {{ $selisih >= 0 ? 'text-azka' : 'text-danger' }}">
                            {{ $selisih >= 0 ? '' : '-' }}Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Riwayat Transaksi Sumber Laporan -->
    <div class="row g-4">
        <!-- Tabel Sumber Penjualan -->
        <div class="col-12 col-xl-6">
            <div class="azka-card h-100">
                <div class="azka-panel-header">
                    <div class="azka-panel-header-title">
                        <div class="stat-icon-box stat-mint" style="width: 30px; height: 30px; font-size: 0.9rem; border-radius: 6px;">
                            <i class="bi bi-cart-check"></i>
                        </div>
                        <h6>Sumber Data: Transaksi Penjualan</h6>
                    </div>
                    <span class="azka-badge azka-badge-success tabular-nums">{{ $jumlahPenjualan }} Transaksi</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-azka">
                        <thead>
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
                                    <td>
                                        <a href="{{ route('penjualan.show', $p->id) }}" class="fw-bold font-monospace text-decoration-none text-dark">{{ $p->nomor_invoice }}</a>
                                    </td>
                                    <td class="small text-muted tabular-nums">{{ $p->tanggal_penjualan?->format('d/m/Y H:i') }}</td>
                                    <td class="small">{{ $p->user->name ?? '-' }}</td>
                                    <td class="text-end fw-bold text-azka tabular-nums">Rp {{ number_format($p->total_bayar, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">Tidak ada transaksi penjualan pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tabel Sumber Pembelian / Penerimaan -->
        <div class="col-12 col-xl-6">
            <div class="azka-card h-100">
                <div class="azka-panel-header">
                    <div class="azka-panel-header-title">
                        <div class="stat-icon-box stat-info" style="width: 30px; height: 30px; font-size: 0.9rem; border-radius: 6px;">
                            <i class="bi bi-box-arrow-in-down"></i>
                        </div>
                        <h6>Sumber Data: Penerimaan / Pembelian Obat</h6>
                    </div>
                    <span class="azka-badge azka-badge-info tabular-nums">{{ $jumlahPembelian }} Faktur</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-azka">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>Tanggal</th>
                                <th>Pemasok &amp; Status</th>
                                <th class="text-end">Total Biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pembelians as $pb)
                                <tr>
                                    <td>
                                        <a href="{{ route('penerimaan.show', $pb->id) }}" class="fw-bold font-monospace text-decoration-none text-dark">{{ $pb->nomor_faktur }}</a>
                                    </td>
                                    <td class="small text-muted tabular-nums">{{ $pb->tanggal_pembelian?->format('d/m/Y') }}</td>
                                    <td class="small">
                                        <div class="fw-semibold text-dark">{{ $pb->pemasok->nama_pemasok ?? '-' }}</div>
                                        @if($pb->status_pembayaran === 'lunas')
                                            <span class="azka-badge azka-badge-success mt-1" style="font-size: 0.66rem;">Lunas</span>
                                        @else
                                            <span class="azka-badge azka-badge-danger mt-1" style="font-size: 0.66rem;">
                                                Belum Lunas{{ $pb->tanggal_jatuh_tempo ? ' (Tempo: ' . $pb->tanggal_jatuh_tempo->format('d/m/Y') . ')' : '' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold tabular-nums" style="color: var(--info-text);">Rp {{ number_format($pb->total_biaya, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted small">Tidak ada penerimaan obat pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
