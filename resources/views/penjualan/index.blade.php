@extends('layouts.app')

@section('title', 'Riwayat Transaksi Penjualan')
@section('page_title', 'Riwayat Penjualan (POS)')
@section('page_subtitle', 'Rekam jejak seluruh transaksi penjualan kasir kepada konsumen')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div>
            <h2 class="azka-page-header-title">Riwayat Transaksi Penjualan Obat</h2>
            <p class="azka-page-header-desc">Rekam jejak seluruh transaksi penjualan kasir (Point of Sale) kepada konsumen Apotek Azka Jaya Farma.</p>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('penjualan.create') }}" class="btn btn-azka-primary">
                <i class="bi bi-cart-plus"></i>
                <span>Buka Kasir Penjualan Baru</span>
            </a>
        </div>
    </div>

    <!-- Metrik Statistik Penjualan -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Transaksi Hari Ini</div>
                    <div class="stat-value">{{ number_format($transaksiHariIni) }}</div>
                    <div class="stat-desc">Struk belanja keluar hari ini</div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-cart-check"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100 azka-kpi-accent-success">
                <div>
                    <div class="stat-title">Omset Kasir Hari Ini</div>
                    <div class="stat-value stat-value-money text-azka">Rp {{ number_format($omsetHariIni, 0, ',', '.') }}</div>
                    <div class="stat-desc">Penerimaan penjualan hari ini</div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Total Omset Kumulatif</div>
                    <div class="stat-value stat-value-money">Rp {{ number_format($totalOmset, 0, ',', '.') }}</div>
                    <div class="stat-desc">Akumulasi pendapatan kotor</div>
                </div>
                <div class="stat-icon-box stat-info">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Total Transaksi</div>
                    <div class="stat-value">{{ number_format($totalTransaksi) }}</div>
                    <div class="stat-desc">Faktur penjualan tersimpan</div>
                </div>
                <div class="stat-icon-box stat-neutral">
                    <i class="bi bi-receipt-cutoff"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian Penjualan -->
    <div class="azka-filter-card">
        <form method="GET" action="{{ route('penjualan.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label for="search_penjualan" class="form-label">Cari No. Invoice / Pelanggan</label>
                <div class="input-group">
                    <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                    <input
                        type="text"
                        id="search_penjualan"
                        name="search"
                        class="form-control border-start-0"
                        placeholder="Contoh: TRX-2026 atau Umum..."
                        value="{{ request('search') }}"
                    >
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter_status_pj" class="form-label">Status</label>
                <select id="filter_status_pj" name="status" class="form-select">
                    <option value="">-- Semua --</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter_metode_pj" class="form-label">Metode Bayar</label>
                <select id="filter_metode_pj" name="metode_pembayaran" class="form-select">
                    <option value="">-- Semua --</option>
                    <option value="tunai" {{ request('metode_pembayaran') === 'tunai' ? 'selected' : '' }}>Tunai (Cash)</option>
                    <option value="transfer" {{ request('metode_pembayaran') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="qris" {{ request('metode_pembayaran') === 'qris' ? 'selected' : '' }}>QRIS</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter_kasir_pj" class="form-label">Petugas Kasir</label>
                <select id="filter_kasir_pj" name="user_id" class="form-select">
                    <option value="">-- Semua Kasir --</option>
                    @foreach($kasirs as $k)
                        <option value="{{ $k->id }}" {{ request('user_id') == $k->id ? 'selected' : '' }}>
                            {{ $k->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label for="filter_dari_pj" class="form-label">Dari</label>
                <input type="date" id="filter_dari_pj" name="dari_tanggal" class="form-control" value="{{ request('dari_tanggal') }}">
            </div>
            <div class="col-6 col-md-1">
                <label for="filter_sampai_pj" class="form-label">Sampai</label>
                <input type="date" id="filter_sampai_pj" name="sampai_tanggal" class="form-control" value="{{ request('sampai_tanggal') }}">
            </div>
            <div class="col-6 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-azka-primary w-100" title="Terapkan Filter">
                    <i class="bi bi-funnel"></i>
                </button>
                @if(request()->hasAny(['search', 'status', 'metode_pembayaran', 'user_id', 'dari_tanggal', 'sampai_tanggal']))
                    <a href="{{ route('penjualan.index') }}" class="btn btn-azka-secondary px-2" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Riwayat Penjualan -->
    <div class="azka-card">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-receipt"></i>
                </div>
                <h6>Daftar Transaksi Penjualan</h6>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $penjualans->total() }} Transaksi</span>
        </div>

        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 155px;">No. Invoice</th>
                        <th style="width: 140px;">Waktu Transaksi</th>
                        <th>Nama Pelanggan</th>
                        <th class="text-center">Jumlah Item</th>
                        <th class="text-end">Total Belanja</th>
                        <th class="text-end">Diskon</th>
                        <th class="text-end">Total Bayar</th>
                        <th>Metode</th>
                        <th>Petugas Kasir</th>
                        <th class="text-end" style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penjualans as $p)
                        <tr>
                            <td>
                                <a href="{{ route('penjualan.show', $p->id) }}" class="fw-bold font-monospace text-dark text-decoration-none">
                                    {{ $p->nomor_invoice }}
                                </a>
                                @if($p->status === 'dibatalkan')
                                    <div class="mt-1"><span class="azka-badge azka-badge-danger" style="font-size: 0.66rem;">Dibatalkan</span></div>
                                @endif
                            </td>
                            <td class="tabular-nums">
                                <div class="fw-semibold text-dark">{{ $p->tanggal_penjualan->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $p->tanggal_penjualan->format('H:i') }} WIB</small>
                            </td>
                            <td class="fw-semibold text-dark">
                                {{ $p->nama_pelanggan }}
                            </td>
                            <td class="text-center tabular-nums">
                                <span class="azka-badge azka-badge-neutral">
                                    {{ $p->details->count() }} Jenis
                                </span>
                                <div class="small text-muted mt-1">{{ $p->details->sum('jumlah') }} unit</div>
                            </td>
                            <td class="text-end tabular-nums">
                                Rp {{ number_format($p->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="text-end text-danger tabular-nums">
                                @if($p->diskon > 0)
                                    -Rp {{ number_format($p->diskon, 0, ',', '.') }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-azka tabular-nums">
                                Rp {{ number_format($p->total_bayar, 0, ',', '.') }}
                            </td>
                            <td>
                                @if($p->metode_pembayaran === 'tunai')
                                    <span class="azka-badge azka-badge-success text-uppercase">Tunai</span>
                                @elseif($p->metode_pembayaran === 'transfer')
                                    <span class="azka-badge azka-badge-info text-uppercase">Transfer</span>
                                @else
                                    <span class="azka-badge azka-badge-neutral text-uppercase">QRIS</span>
                                @endif
                            </td>
                            <td class="small fw-semibold text-dark">
                                {{ $p->user->name ?? '-' }}
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('penjualan.show', $p->id) }}" class="btn-azka-icon icon-view" title="Lihat Rincian Penjualan">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('penjualan.cetak', $p->id) }}" class="btn-azka-icon" target="_blank" title="Cetak Struk Thermal">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <div class="azka-empty-state">
                                    <div class="azka-empty-state-icon"><i class="bi bi-receipt-cutoff"></i></div>
                                    <div class="azka-empty-state-title">Belum Ada Transaksi Penjualan</div>
                                    <p class="azka-empty-state-desc">Belum ada catatan transaksi penjualan kasir yang tersimpan sesuai filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($penjualans->hasPages())
            <div class="azka-pagination-bar">
                <div class="small text-muted tabular-nums">
                    Menampilkan <strong>{{ $penjualans->firstItem() }}</strong> sampai <strong>{{ $penjualans->lastItem() }}</strong> dari <strong>{{ $penjualans->total() }}</strong> transaksi
                </div>
                <div>
                    {{ $penjualans->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
