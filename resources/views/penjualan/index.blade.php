@extends('layouts.app')

@section('title', 'Riwayat Transaksi Penjualan')
@section('page_title', 'Riwayat Penjualan (POS)')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Riwayat Transaksi Penjualan Obat</h5>
            <p class="text-muted small mb-0">Rekam jejak seluruh transaksi penjualan kasir (Point of Sale) kepada konsumen Apotek Azka Jaya Farma.</p>
        </div>
        <div>
            <a href="{{ route('penjualan.create') }}" class="btn btn-azka-primary shadow-sm">
                <i class="bi bi-cart-plus me-1"></i> Buka Kasir Penjualan Baru
            </a>
        </div>
    </div>

    <!-- Metrik Statistik Penjualan -->
    <div class="row g-3 mb-4">
        <!-- Transaksi Hari Ini -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Transaksi Hari Ini</div>
                        <div class="stat-value text-dark">{{ $transaksiHariIni }}</div>
                        <div class="stat-desc text-muted">Struk belanja keluar hari ini</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-cart-check-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Omset Hari Ini -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-success border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-success fw-bold">Omset Kasir Hari Ini</div>
                        <div class="stat-value text-success fs-5">Rp {{ number_format($omsetHariIni, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Penerimaan penjualan hari ini</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Omset Keseluruhan -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Omset Kumulatif</div>
                        <div class="stat-value text-dark fs-5">Rp {{ number_format($totalOmset, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Akumulasi pendapatan kotor</div>
                    </div>
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Struk -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Transaksi</div>
                        <div class="stat-value text-dark">{{ $totalTransaksi }}</div>
                        <div class="stat-desc text-muted small">Faktur penjualan tersimpan</div>
                    </div>
                    <div class="stat-icon-wrapper bg-secondary-subtle text-secondary">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian Penjualan -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('penjualan.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Cari No. Invoice / Pelanggan</label>
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control" 
                        placeholder="Contoh: TRX-2026 atau Umum..." 
                        value="{{ request('search') }}"
                    >
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Metode Bayar</label>
                    <select name="metode_pembayaran" class="form-select">
                        <option value="">-- Semua --</option>
                        <option value="tunai" {{ request('metode_pembayaran') === 'tunai' ? 'selected' : '' }}>Tunai (Cash)</option>
                        <option value="transfer" {{ request('metode_pembayaran') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                        <option value="qris" {{ request('metode_pembayaran') === 'qris' ? 'selected' : '' }}>QRIS</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Petugas Kasir</label>
                    <select name="user_id" class="form-select">
                        <option value="">-- Semua Kasir --</option>
                        @foreach($kasirs as $k)
                            <option value="{{ $k->id }}" {{ request('user_id') == $k->id ? 'selected' : '' }}>
                                {{ $k->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control" value="{{ request('dari_tanggal') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control" value="{{ request('sampai_tanggal') }}">
                </div>
                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100" title="Terapkan Filter">
                        <i class="bi bi-funnel"></i>
                    </button>
                    @if(request()->hasAny(['search', 'metode_pembayaran', 'user_id', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('penjualan.index') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Riwayat Penjualan -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 150px;">No. Invoice</th>
                        <th style="width: 140px;">Waktu Transaksi</th>
                        <th>Nama Pelanggan</th>
                        <th class="text-center">Jumlah Item</th>
                        <th class="text-end">Total Belanja</th>
                        <th class="text-end">Diskon</th>
                        <th class="text-end">Total Bayar</th>
                        <th>Metode</th>
                        <th>Petugas Kasir</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penjualans as $p)
                        <tr>
                            <td>
                                <a href="{{ route('penjualan.show', $p->id) }}" class="fw-bold font-monospace text-dark text-decoration-none">
                                    {{ $p->nomor_invoice }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $p->tanggal_penjualan->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $p->tanggal_penjualan->format('H:i') }} WIB</small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $p->nama_pelanggan }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light border text-dark">
                                    {{ $p->details->count() }} Jenis
                                </span>
                                <div class="small text-muted">{{ $p->details->sum('jumlah') }} unit</div>
                            </td>
                            <td class="text-end">
                                Rp {{ number_format($p->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="text-end text-danger">
                                @if($p->diskon > 0)
                                    -Rp {{ number_format($p->diskon, 0, ',', '.') }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <span class="fw-bold text-success fs-6">
                                    Rp {{ number_format($p->total_bayar, 0, ',', '.') }}
                                </span>
                            </td>
                            <td>
                                @if($p->metode_pembayaran === 'tunai')
                                    <span class="badge bg-success-subtle text-success text-uppercase">Tunai</span>
                                @elseif($p->metode_pembayaran === 'transfer')
                                    <span class="badge bg-info-subtle text-info text-uppercase">Transfer</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary text-uppercase">QRIS</span>
                                @endif
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">{{ $p->user->name ?? '-' }}</div>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('penjualan.show', $p->id) }}" class="btn btn-light border text-info" title="Lihat Rincian Penjualan">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('penjualan.cetak', $p->id) }}" class="btn btn-light border text-secondary" target="_blank" title="Cetak Struk Thermal">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-receipt-cutoff fs-1 d-block mb-2 text-secondary"></i>
                                    Belum ada catatan transaksi penjualan kasir yang tersimpan.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($penjualans->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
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
