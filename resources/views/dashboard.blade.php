@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Operasional')
@section('page_subtitle', 'Ringkasan persediaan obat, transaksi kasir, penerimaan faktur, dan peringatan FEFO')

@section('content')
<div class="container-fluid px-0">
    <!-- 1. BANNER RINGKASAN OPERASIONAL -->
    <div class="azka-banner-clean mb-4">
        <div class="azka-banner-text-box">
            <h2 class="azka-banner-title">Selamat Datang, {{ auth()->user()->name ?? 'Pengguna' }}</h2>
            <p class="azka-banner-desc">
                Pantau kondisi persediaan obat, prioritas batch FEFO, penerimaan barang dari pemasok, dan aktivitas kasir Apotek Azka Jaya Farma.
            </p>
        </div>
        <div class="azka-banner-side-box">
            <div class="azka-banner-date-badge">
                <i class="bi bi-calendar3"></i>
                <span>{{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }}</span>
            </div>
        </div>
    </div>

    <!-- 2. KARTU STATISTIK PERSEDIAAN OBAT (4 KOLOM) -->
    <div class="row g-3 mb-4">
        <!-- Jumlah Jenis Obat -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Jumlah Jenis Obat</div>
                    <div class="stat-value">{{ number_format($totalObat) }}</div>
                    <div class="stat-desc">Obat aktif terdaftar di katalog</div>
                </div>
                <div class="stat-icon-box stat-mint" title="Jenis Obat">
                    <i class="bi bi-capsule"></i>
                </div>
            </div>
        </div>

        <!-- Total Persediaan Obat -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div class="w-100">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div>
                            <div class="stat-title">Total Persediaan Obat</div>
                            <div class="stat-value" style="color: var(--info-text);">{{ number_format($totalPersediaan) }}</div>
                        </div>
                        <div class="stat-icon-box stat-info" title="Total Persediaan">
                            <i class="bi bi-boxes"></i>
                        </div>
                    </div>
                    <div class="stat-desc mt-1">
                        Layak jual: <strong class="text-dark">{{ number_format($stokLayakJual) }}</strong>
                        @if($stokKedaluwarsa > 0)
                            &bull; <span class="text-danger fw-semibold">ED: {{ number_format($stokKedaluwarsa) }}</span>
                        @endif
                    </div>
                    @if($totalPersediaan > 0)
                        @php
                            $pctLayak = round(($stokLayakJual / $totalPersediaan) * 100, 1);
                            $pctEd = max(0, 100 - $pctLayak);
                        @endphp
                        <div class="progress azka-progress-thin mt-2" title="Layak jual {{ $pctLayak }}%">
                            <div class="progress-bar progress-bar-emerald" role="progressbar" style="width: {{ $pctLayak }}%"></div>
                            @if($pctEd > 0)
                                <div class="progress-bar progress-bar-danger" role="progressbar" style="width: {{ $pctEd }}%"></div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Obat Stok Menipis -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100 {{ $totalStokMenipis > 0 ? 'azka-kpi-accent-warning' : '' }}">
                <div>
                    <div class="stat-title">Stok Menipis</div>
                    <div class="stat-value" style="color: {{ $totalStokMenipis > 0 ? 'var(--warning-text)' : 'var(--text-heading)' }};">{{ number_format($totalStokMenipis) }}</div>
                    <div class="stat-desc">Mencapai / di bawah batas minimum</div>
                </div>
                <div class="stat-icon-box stat-warning" title="Peringatan Stok">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
            </div>
        </div>

        <!-- Obat Mendekati Kedaluwarsa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100 {{ ($totalMendekatiEd + $totalSudahEd) > 0 ? 'azka-kpi-accent-danger' : '' }}">
                <div>
                    <div class="stat-title">Mendekati ED (&le;90 Hari)</div>
                    <div class="stat-value" style="color: {{ ($totalMendekatiEd + $totalSudahEd) > 0 ? 'var(--danger-text)' : 'var(--text-heading)' }};">{{ number_format($totalMendekatiEd) }}</div>
                    <div class="stat-desc">
                        Sudah kedaluwarsa: <strong class="{{ $totalSudahEd > 0 ? 'text-danger' : 'text-dark' }}">{{ number_format($totalSudahEd) }} batch</strong>
                    </div>
                </div>
                <div class="stat-icon-box stat-danger" title="Peringatan Kedaluwarsa">
                    <i class="bi bi-calendar-x"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. RINGKASAN PENERIMAAN, PENJUALAN & KEUANGAN BULAN BERJALAN -->
    <div class="row g-3 mb-4">
        <div class="col-12 {{ $isPemilik ? 'col-lg-4' : 'col-lg-6' }}">
            <div class="azka-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="text-muted small fw-semibold">Ringkasan Penerimaan Obat (Bulan Ini)</div>
                        <div class="fs-4 fw-bold text-dark tabular-nums mt-1">Rp {{ number_format($penerimaanBulanIniNilai, 0, ',', '.') }}</div>
                    </div>
                    <span class="azka-badge azka-badge-info">{{ $penerimaanBulanIniCount }} Faktur</span>
                </div>
                <div class="d-flex justify-content-between align-items-center small text-muted pt-2 border-top">
                    <span>Pengadaan dari pemasok</span>
                    <a href="{{ route('penerimaan.index') }}" class="text-decoration-none fw-semibold">Lihat Penerimaan &rarr;</a>
                </div>
            </div>
        </div>

        <div class="col-12 {{ $isPemilik ? 'col-lg-4' : 'col-lg-6' }}">
            <div class="azka-card p-3 h-100 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="text-muted small fw-semibold">Ringkasan Penjualan (Bulan Ini)</div>
                        <div class="fs-4 fw-bold tabular-nums mt-1" style="color: var(--teal-primary);">Rp {{ number_format($penjualanBulanIniNilai, 0, ',', '.') }}</div>
                    </div>
                    <span class="azka-badge azka-badge-success">{{ $penjualanBulanIniCount }} Transaksi</span>
                </div>
                <div class="d-flex justify-content-between align-items-center small text-muted pt-2 border-top">
                    <span>Hari ini: <strong class="text-dark tabular-nums">{{ $transaksiHariIni }}</strong> trx (Rp {{ number_format($omzetHariIni, 0, ',', '.') }})</span>
                    <a href="{{ route('penjualan.index') }}" class="text-decoration-none fw-semibold">Riwayat &rarr;</a>
                </div>
            </div>
        </div>

        @if($isPemilik)
            <div class="col-12 col-lg-4">
                <div class="azka-card p-3 h-100 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <div class="text-muted small fw-semibold">Ringkasan Keuangan (Bulan Ini)</div>
                            <div class="fs-4 fw-bold tabular-nums mt-1 {{ $selisihKeuanganBulanIni >= 0 ? 'text-azka' : 'text-danger' }}">
                                {{ $selisihKeuanganBulanIni >= 0 ? '+' : '-' }}Rp {{ number_format(abs($selisihKeuanganBulanIni), 0, ',', '.') }}
                            </div>
                        </div>
                        <span class="azka-badge azka-badge-neutral">Selisih Jual - Beli</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small text-muted pt-2 border-top">
                        <span>Berdasarkan faktur beli &amp; struk jual</span>
                        <a href="{{ route('laporan.keuangan') }}" class="text-decoration-none fw-semibold">Laporan Keuangan &rarr;</a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if(isset($hutangPerhatian) && $hutangPerhatian->count() > 0)
        <!-- PENGINGAT JATUH TEMPO UTANG PEMASOK -->
        <div class="azka-alert azka-alert-warning mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="fw-bold d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-alarm-fill text-danger"></i>
                    <span>Pengingat Pembayaran Faktur Jatuh Tempo ({{ $hutangPerhatian->count() }} Faktur &bull; Total Utang Aktif: Rp {{ number_format($totalHutangAktif, 0, ',', '.') }})</span>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    @foreach($hutangPerhatian as $hp)
                        @php $st = $hp->statusJatuhTempo(); @endphp
                        <a href="{{ route('penerimaan.show', $hp->id) }}" class="badge text-decoration-none {{ $st['badge_class'] ?? 'bg-secondary' }} py-1 px-2">
                            #{{ $hp->nomor_faktur }} ({{ $hp->pemasok->nama_pemasok ?? '-' }}) &bull; {{ $st['label'] ?? '' }}
                        </a>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('penerimaan.index', ['status_pembayaran' => 'belum_lunas']) }}" class="btn btn-azka-secondary btn-sm flex-shrink-0">
                <span>Kelola Utang Faktur</span>
                <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    @endif

    <!-- 4. TABEL PERINGATAN KEDALUWARSA & PANEL PERLU RESTOK -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="azka-card h-100">
                <div class="azka-panel-header">
                    <div class="azka-panel-header-title">
                        <div class="stat-icon-box stat-danger" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                            <i class="bi bi-calendar-x"></i>
                        </div>
                        <h6>Peringatan Batch Mendekati / Sudah Kedaluwarsa (FEFO)</h6>
                    </div>
                    <a href="{{ route('stok.monitoring', ['tab' => 'batch']) }}" class="btn btn-azka-outline">Monitoring FEFO</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-azka">
                        <thead>
                            <tr>
                                <th>Nama Obat</th>
                                <th>No. Batch</th>
                                <th>Tgl. Kedaluwarsa</th>
                                <th class="text-end">Sisa Stok</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($batchesPerhatian as $b)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $b->obat->nama_obat ?? '-' }}</td>
                                    <td><span class="azka-code-pill">{{ $b->nomor_batch }}</span></td>
                                    <td class="tabular-nums">{{ \Carbon\Carbon::parse($b->tanggal_kedaluwarsa)->isoFormat('D MMM Y') }}</td>
                                    <td class="text-end fw-bold tabular-nums">
                                        {{ $b->stok }} <span class="fw-normal text-muted small">{{ $b->obat->satuan ?? 'Unit' }}</span>
                                    </td>
                                    <td class="text-end">
                                        @if($b->sisaHari() <= 0)
                                            <span class="badge badge-ed-danger">Kedaluwarsa</span>
                                        @elseif($b->sisaHari() <= 30)
                                            <span class="badge badge-ed-warning">{{ $b->sisaHari() }} Hari Lagi</span>
                                        @else
                                            <span class="badge badge-ed-aman">{{ $b->sisaHari() }} Hari Lagi</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="azka-empty-state py-4">
                                            <div class="azka-empty-state-icon" style="color: var(--teal-primary); background-color: var(--mint-soft); border-color: var(--mint-border);">
                                                <i class="bi bi-shield-check"></i>
                                            </div>
                                            <div class="azka-empty-state-title">Semua Batch Aman</div>
                                            <p class="azka-empty-state-desc">Tidak ada batch yang mendekati atau melewati masa kedaluwarsa.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="azka-card h-100">
                <div class="azka-panel-header">
                    <div class="azka-panel-header-title">
                        <div class="stat-icon-box stat-warning" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <h6>Perlu Restok (Stok Menipis)</h6>
                    </div>
                    <a href="{{ route('penerimaan.create') }}" class="btn btn-azka-outline">Terima Obat</a>
                </div>
                <div class="p-2">
                    @forelse($obatMenipis as $om)
                        <div class="d-flex align-items-center justify-content-between py-2 px-3 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color: var(--border-light) !important;">
                            <div class="overflow-hidden me-3" style="min-width: 0;">
                                <a href="{{ route('obat.show', $om->id) }}" class="fw-semibold text-dark text-decoration-none text-truncate d-block" style="font-size: 0.86rem;">
                                    {{ $om->nama_obat }}
                                </a>
                                <div class="text-muted" style="font-size: 0.76rem;">Batas Minimum: {{ $om->stok_minimum }} {{ $om->satuan }}</div>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                @if($om->total_stok <= 0)
                                    <span class="badge badge-stok-habis">Habis (0)</span>
                                @else
                                    <span class="badge badge-stok-menipis">Sisa: {{ $om->total_stok }} {{ $om->satuan }}</span>
                                @endif
                                <a href="{{ route('penerimaan.create') }}" class="btn-azka-icon icon-edit" title="Catat Penerimaan Obat">
                                    <i class="bi bi-plus-lg"></i>
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="azka-empty-state py-4">
                            <div class="azka-empty-state-icon" style="color: var(--teal-primary); background-color: var(--mint-soft); border-color: var(--mint-border);">
                                <i class="bi bi-check2-circle"></i>
                            </div>
                            <div class="azka-empty-state-title">Stok Memadai</div>
                            <p class="azka-empty-state-desc">Seluruh stok obat berada di atas batas minimum.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- 5. PENERIMAAN & PENJUALAN TERKINI -->
    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="azka-card h-100">
                <div class="azka-panel-header">
                    <div class="azka-panel-header-title">
                        <div class="stat-icon-box stat-info" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                            <i class="bi bi-box-arrow-in-down"></i>
                        </div>
                        <h6>Penerimaan Obat Terkini</h6>
                    </div>
                    <a href="{{ route('penerimaan.index') }}" class="btn btn-azka-outline">Semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-azka">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>Pemasok</th>
                                <th class="text-end">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($penerimaanTerkini as $pb)
                                <tr>
                                    <td>
                                        <a href="{{ route('penerimaan.show', $pb->id) }}" class="fw-bold text-decoration-none font-monospace text-dark">
                                            {{ $pb->nomor_faktur }}
                                        </a>
                                        <div class="small text-muted tabular-nums">{{ $pb->tanggal_pembelian->format('d/m/Y') }}</div>
                                    </td>
                                    <td class="small text-body">{{ $pb->pemasok->nama_pemasok ?? '-' }}</td>
                                    <td class="text-end fw-bold text-dark tabular-nums">
                                        Rp {{ number_format($pb->total_biaya, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted small">Belum ada data penerimaan obat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="azka-card h-100">
                <div class="azka-panel-header flex-wrap">
                    <div class="azka-panel-header-title">
                        <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                            <i class="bi bi-receipt"></i>
                        </div>
                        <h6>Transaksi Penjualan Terkini</h6>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('penjualan.create') }}" class="btn btn-azka-primary btn-sm">Kasir</a>
                        <a href="{{ route('penjualan.index') }}" class="btn btn-azka-outline">Riwayat</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-azka">
                        <thead>
                            <tr>
                                <th>No. Invoice</th>
                                <th>Waktu</th>
                                <th>Kasir</th>
                                <th class="text-end">Total Bayar</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($penjualanTerkini as $p)
                                <tr>
                                    <td>
                                        <a href="{{ route('penjualan.show', $p->id) }}" class="fw-bold text-decoration-none font-monospace text-azka">
                                            {{ $p->nomor_invoice }}
                                        </a>
                                    </td>
                                    <td class="small text-muted tabular-nums">{{ $p->tanggal_penjualan ? $p->tanggal_penjualan->isoFormat('D MMM Y, HH:mm') : '-' }}</td>
                                    <td class="text-body small">{{ $p->user->name ?? 'Kasir' }}</td>
                                    <td class="text-end fw-bold text-azka tabular-nums">
                                        Rp {{ number_format($p->total_bayar, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end">
                                        @if($p->status === 'selesai')
                                            <span class="badge badge-stok-aman">Selesai</span>
                                        @else
                                            <span class="azka-badge azka-badge-danger">Dibatalkan</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">Belum ada transaksi penjualan yang tercatat.</td>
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
