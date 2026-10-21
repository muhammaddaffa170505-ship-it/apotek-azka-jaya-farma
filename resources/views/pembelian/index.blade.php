@extends('layouts.app')

@section('title', 'Riwayat Pembelian')
@section('page_title', 'Faktur & Riwayat Pembelian')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Transaksi Pembelian Obat (PBF)</h5>
            <p class="text-muted small mb-0">Kelola pengadaan persediaan obat dari Pedagang Besar Farmasi, faktur masuk, dan pelunasan hutang dagang.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('pemasok.index') }}" class="btn btn-light border shadow-sm">
                <i class="bi bi-truck me-1 text-primary"></i> Data Pemasok
            </a>
            <a href="{{ route('pembelian.create') }}" class="btn btn-azka-primary shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> Buat Faktur Pembelian Baru
            </a>
        </div>
    </div>

    <!-- Metrik Ringkasan Pembelian -->
    <div class="row g-3 mb-4">
        <!-- Total Faktur -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Faktur Pembelian</div>
                        <div class="stat-value text-dark">{{ $totalFaktur }}</div>
                        <div class="stat-desc text-muted">Seluruh transaksi pengadaan</div>
                    </div>
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Pembelian (Rp) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Nilai Pembelian</div>
                        <div class="stat-value text-success fs-5">Rp {{ number_format($totalBiayaBeli, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted">Akumulasi belanja obat apotek</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hutang Belum Lunas (Rp) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-danger border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-danger fw-bold">Hutang Belum Lunas</div>
                        <div class="stat-value text-danger fs-5">Rp {{ number_format($totalHutang, 0, ',', '.') }}</div>
                        <div class="stat-desc text-danger small">{{ $countHutang }} faktur tempo belum lunas</div>
                    </div>
                    <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                        <i class="bi bi-exclamation-octagon-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Aman / Rasio -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Faktur Lunas</div>
                        <div class="stat-value text-success">{{ $totalFaktur - $countHutang }}</div>
                        <div class="stat-desc text-muted small">Pembayaran tunai / transfer</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-check-all"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian Faktur -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('pembelian.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Cari No. Faktur</label>
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control" 
                        placeholder="Contoh: FB-2026..." 
                        value="{{ request('search') }}"
                    >
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Pemasok / PBF</label>
                    <select name="pemasok_id" class="form-select">
                        <option value="">-- Semua Pemasok --</option>
                        @foreach($pemasoks as $p)
                            <option value="{{ $p->id }}" {{ request('pemasok_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->nama_pemasok }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Status Bayar</label>
                    <select name="status_pembayaran" class="form-select">
                        <option value="">-- Semua --</option>
                        <option value="lunas" {{ request('status_pembayaran') === 'lunas' ? 'selected' : '' }}>Lunas</option>
                        <option value="belum_lunas" {{ request('status_pembayaran') === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas (Hutang)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control" value="{{ request('dari_tanggal') }}">
                </div>
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100" title="Terapkan Filter">
                        <i class="bi bi-funnel"></i> Cari
                    </button>
                    @if(request()->hasAny(['search', 'pemasok_id', 'status_pembayaran', 'dari_tanggal']))
                        <a href="{{ route('pembelian.index') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Faktur Pembelian -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 150px;">No. Faktur</th>
                        <th style="width: 120px;">Tanggal</th>
                        <th>Pemasok / PBF</th>
                        <th class="text-center">Rincian Item</th>
                        <th class="text-end">Total Biaya</th>
                        <th class="text-center">Status Bayar</th>
                        <th>Metode</th>
                        <th>Petugas</th>
                        <th class="text-center" style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pembelians as $pembelian)
                        <tr>
                            <td>
                                <a href="{{ route('pembelian.show', $pembelian->id) }}" class="fw-bold font-monospace text-dark text-decoration-none">
                                    {{ $pembelian->nomor_faktur }}
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $pembelian->tanggal_pembelian->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $pembelian->created_at->format('H:i') }} WIB</small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $pembelian->pemasok->nama_pemasok ?? '-' }}</div>
                                @if($pembelian->pemasok && $pembelian->pemasok->telepon)
                                    <small class="text-muted">{{ $pembelian->pemasok->telepon }}</small>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light border text-dark">
                                    {{ $pembelian->details->count() }} Jenis Obat
                                </span>
                                <div class="small text-muted">{{ $pembelian->details->sum('jumlah') }} unit total</div>
                            </td>
                            <td class="text-end">
                                <div class="fw-bold text-dark fs-6">
                                    Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}
                                </div>
                            </td>
                            <td class="text-center">
                                @if($pembelian->status_pembayaran === 'lunas')
                                    <span class="badge bg-success-subtle text-success px-2 py-1">
                                        <i class="bi bi-check-circle-fill me-1"></i> Lunas
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger px-2 py-1">
                                        <i class="bi bi-clock-history me-1"></i> Belum Lunas
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-dark text-uppercase" style="font-size: 0.7rem;">
                                    {{ $pembelian->metode_pembayaran }}
                                </span>
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">{{ $pembelian->user->name ?? '-' }}</div>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('pembelian.show', $pembelian->id) }}" class="btn btn-light border text-info" title="Lihat Rincian Faktur">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('pembelian.cetak', $pembelian->id) }}" class="btn btn-light border text-secondary" target="_blank" title="Cetak Faktur">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-receipt fs-1 d-block mb-2 text-secondary"></i>
                                    Belum ada transaksi faktur pembelian yang tercatat.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pembelians->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $pembelians->firstItem() }}</strong> sampai <strong>{{ $pembelians->lastItem() }}</strong> dari <strong>{{ $pembelians->total() }}</strong> faktur
                </div>
                <div>
                    {{ $pembelians->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
