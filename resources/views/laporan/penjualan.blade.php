@extends('layouts.app')

@section('title', 'Laporan Penjualan')
@section('page_title', 'Laporan Penjualan Apotek')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Laporan Rekapitulasi Penjualan</h5>
            <p class="text-muted small mb-0">Analisis kinerja omset kasir, margin laba kotor, dan obat terlaris di Apotek Azka Jaya Farma.</p>
        </div>
        <div>
            <a href="{{ route('laporan.penjualan.cetak', request()->query()) }}" target="_blank" class="btn btn-light border shadow-sm">
                <i class="bi bi-printer me-1 text-primary"></i> Cetak Laporan Penjualan
            </a>
        </div>
    </div>

    <!-- Filter Periode Laporan -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('laporan.penjualan') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control" value="{{ $dari }}">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control" value="{{ $sampai }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Kasir</label>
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
                    <label class="form-label small fw-semibold text-muted mb-1">Metode Bayar</label>
                    <select name="metode_pembayaran" class="form-select">
                        <option value="">-- Semua Metode --</option>
                        <option value="tunai" {{ request('metode_pembayaran') === 'tunai' ? 'selected' : '' }}>Tunai (Cash)</option>
                        <option value="transfer" {{ request('metode_pembayaran') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                        <option value="qris" {{ request('metode_pembayaran') === 'qris' ? 'selected' : '' }}>QRIS</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100">
                        <i class="bi bi-funnel"></i> Tampilkan
                    </button>
                    @if(request()->hasAny(['dari_tanggal', 'sampai_tanggal', 'user_id', 'metode_pembayaran']))
                        <a href="{{ route('laporan.penjualan') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Metrik Statistik Penjualan Periode Ini -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Transaksi</div>
                        <div class="stat-value text-dark">{{ $totalTransaksi }}</div>
                        <div class="stat-desc text-muted">Struk belanja berhasil</div>
                    </div>
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                        <i class="bi bi-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-success border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-success fw-bold">Penjualan Bersih (Net)</div>
                        <div class="stat-value text-success fs-5">Rp {{ number_format($totalPenjualanBersih, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Setelah potongan diskon</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Potongan Diskon</div>
                        <div class="stat-value text-danger fs-5">Rp {{ number_format($totalDiskon, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Diskon promosi konsumen</div>
                    </div>
                    <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                        <i class="bi bi-tag-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-info border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-info fw-bold">Estimasi Laba Kotor</div>
                        <div class="stat-value text-info fs-5">Rp {{ number_format($totalLabaKotor, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Omset dikurangi HPP obat</div>
                    </div>
                    <div class="stat-icon-wrapper bg-info-subtle text-info">
                        <i class="bi bi-graph-up"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Obat Terlaris (Top 5 Best Seller) -->
    @if($topObat->count() > 0)
        <div class="card-azka p-4 mb-4">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                <i class="bi bi-trophy-fill text-warning me-2"></i> 5 Obat Terlaris Periode Ini
            </h6>
            <div class="row g-2">
                @foreach($topObat as $index => $item)
                    <div class="col-12 col-md">
                        <div class="p-3 bg-light rounded-3 border text-center h-100">
                            <span class="badge bg-warning text-dark mb-1">Rank #{{ $index + 1 }}</span>
                            <div class="fw-bold text-dark small text-truncate" title="{{ $item->obat->nama_obat ?? '-' }}">
                                {{ $item->obat->nama_obat ?? '-' }}
                            </div>
                            <div class="text-success fw-extrabold fs-6 mt-1">
                                {{ $item->total_terjual }} <small class="text-muted fw-normal">{{ $item->obat->satuan ?? 'unit' }}</small>
                            </div>
                            <div class="text-muted" style="font-size: 0.7rem;">
                                Nilai: Rp {{ number_format($item->total_nilai, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Tabel Rincian Seluruh Transaksi Penjualan -->
    <div class="card-azka">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0 d-flex align-items-center">
                <i class="bi bi-receipt-cutoff text-success me-2"></i> Rincian Seluruh Faktur Penjualan
            </h6>
            <span class="badge bg-light text-muted border">{{ $penjualans->count() }} Transaksi</span>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>No. Invoice</th>
                        <th>Waktu Transaksi</th>
                        <th>Nama Pelanggan</th>
                        <th>Kasir</th>
                        <th>Metode</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Diskon</th>
                        <th class="text-end">Total Bayar</th>
                        <th class="text-end">Laba Kotor</th>
                        <th class="text-center" style="width: 70px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penjualans as $idx => $p)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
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
                                <div class="fw-semibold text-dark">{{ $p->nama_pelanggan }}</div>
                            </td>
                            <td>
                                <div class="small">{{ $p->user->name ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light border text-uppercase" style="font-size: 0.7rem;">
                                    {{ $p->metode_pembayaran }}
                                </span>
                            </td>
                            <td class="text-end">
                                Rp {{ number_format($p->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="text-end text-danger">
                                {{ $p->diskon > 0 ? '-Rp ' . number_format($p->diskon, 0, ',', '.') : '-' }}
                            </td>
                            <td class="text-end fw-bold text-success">
                                Rp {{ number_format($p->total_bayar, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-semibold text-info">
                                Rp {{ number_format($p->totalLabaKotor(), 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                <a href="{{ route('penjualan.show', $p->id) }}" class="btn btn-sm btn-light border text-info" title="Lihat Rincian">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-receipt fs-1 d-block mb-2 text-secondary"></i>
                                    Tidak ada data transaksi penjualan pada rentang periode ini.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($penjualans->count() > 0)
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="6" class="text-end">Total Kumulatif:</td>
                            <td class="text-end">Rp {{ number_format($totalOmsetKotor, 0, ',', '.') }}</td>
                            <td class="text-end text-danger">-Rp {{ number_format($totalDiskon, 0, ',', '.') }}</td>
                            <td class="text-end text-success fs-6">Rp {{ number_format($totalPenjualanBersih, 0, ',', '.') }}</td>
                            <td class="text-end text-info fs-6">Rp {{ number_format($totalLabaKotor, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
