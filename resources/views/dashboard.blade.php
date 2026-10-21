@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Ringkasan Dashboard')

@section('content')
<div class="container-fluid px-0">
    <!-- Welcome Banner -->
    <div class="card-azka p-4 mb-4" style="background: linear-gradient(135deg, #0b2f19 0%, #15803d 100%); color: #ffffff;">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div>
                <h4 class="fw-bold mb-1">Selamat Datang di Sistem Apotek Azka Jaya Farma</h4>
                <p class="text-white-50 mb-0">
                    Sistem pemantauan persediaan obat, transaksi kasir, dan rekapitulasi arus kas keuangan apotek.
                </p>
            </div>
            <div class="mt-3 mt-md-0">
                <span class="badge bg-white text-dark py-2 px-3 fw-semibold shadow-sm">
                    <i class="bi bi-calendar-event me-1 text-success"></i> {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Metric Stat Cards -->
    <div class="row g-3 mb-4">
        <!-- Total Obat -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Jenis Obat</div>
                        <div class="stat-value text-dark">{{ \App\Models\Obat::count() }}</div>
                        <div class="stat-desc text-muted">Katalog obat terdaftar</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-capsule-pill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stok Menipis Warning -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Stok Menipis</div>
                        <div class="stat-value text-warning">
                            {{ \App\Models\Obat::whereColumn('total_stok', '<=', 'stok_minimum')->count() }}
                        </div>
                        <div class="stat-desc text-warning fw-semibold">Di bawah batas minimum</div>
                    </div>
                    <div class="stat-icon-wrapper bg-warning-subtle text-warning">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Peringatan Kedaluwarsa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Mendekati ED (≤90 Hari)</div>
                        <div class="stat-value text-danger">
                            {{ \App\Models\BatchObat::where('tanggal_kedaluwarsa', '<=', now()->addDays(90))->where('stok', '>', 0)->count() }}
                        </div>
                        <div class="stat-desc text-danger fw-semibold">Perlu prioritas FEFO</div>
                    </div>
                    <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                        <i class="bi bi-calendar-x-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mitra Pemasok -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Distributor Pemasok</div>
                        <div class="stat-value text-primary">{{ \App\Models\Pemasok::where('is_active', true)->count() }}</div>
                        <div class="stat-desc text-muted">Mitra aktif terdaftar</div>
                    </div>
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                        <i class="bi bi-truck"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions & Alert Section -->
    <div class="row g-4 mb-4">
        <!-- Peringatan Batch Mendekati ED -->
        <div class="col-12 col-lg-7">
            <div class="card-azka h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold d-flex align-items-center text-dark">
                        <i class="bi bi-alarm-fill text-danger me-2"></i> Peringatan Batch Obat Mendekati Kedaluwarsa
                    </h6>
                    <a href="{{ url('/stok/monitoring-expired') }}" class="btn btn-sm btn-azka-outline">Lihat Semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-azka">
                        <thead>
                            <tr>
                                <th>Nama Obat</th>
                                <th>No. Batch</th>
                                <th>Tgl. Kedaluwarsa</th>
                                <th>Sisa Stok</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $batchesPerhatian = \App\Models\BatchObat::with('obat')
                                    ->where('tanggal_kedaluwarsa', '<=', now()->addDays(90))
                                    ->where('stok', '>', 0)
                                    ->orderBy('tanggal_kedaluwarsa', 'asc')
                                    ->take(5)
                                    ->get();
                            @endphp
                            @forelse($batchesPerhatian as $b)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $b->obat->nama_obat ?? '-' }}</td>
                                    <td><code>{{ $b->nomor_batch }}</code></td>
                                    <td>{{ \Carbon\Carbon::parse($b->tanggal_kedaluwarsa)->isoFormat('D MMM Y') }}</td>
                                    <td class="fw-bold">{{ $b->stok }} {{ $b->obat->satuan ?? 'Unit' }}</td>
                                    <td>
                                        @if($b->sisaHari() <= 0)
                                            <span class="badge badge-ed-danger">Kedaluwarsa</span>
                                        @elseif($b->sisaHari() <= 30)
                                            <span class="badge badge-ed-warning">{{ $b->sisaHari() }} Hari Lagi</span>
                                        @else
                                            <span class="badge bg-light text-dark border">{{ $b->sisaHari() }} Hari Lagi</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-shield-check text-success fs-4 d-block mb-1"></i>
                                        Tidak ada obat yang mendekati tanggal kedaluwarsa.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Peringatan Stok Minimum -->
        <div class="col-12 col-lg-5">
            <div class="card-azka h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold d-flex align-items-center text-dark">
                        <i class="bi bi-box-seam-fill text-warning me-2"></i> Peringatan Stok Menipis
                    </h6>
                    <a href="{{ url('/obat') }}" class="btn btn-sm btn-azka-outline">Katalog Obat</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-azka">
                        <thead>
                            <tr>
                                <th>Nama Obat</th>
                                <th class="text-center">Sisa Stok</th>
                                <th class="text-center">Min.</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $obatMenipis = \App\Models\Obat::whereColumn('total_stok', '<=', 'stok_minimum')
                                    ->orderBy('total_stok', 'asc')
                                    ->take(5)
                                    ->get();
                            @endphp
                            @forelse($obatMenipis as $om)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $om->nama_obat }}</td>
                                    <td class="text-center fw-bold text-danger">{{ $om->total_stok }} {{ $om->satuan }}</td>
                                    <td class="text-center text-muted">{{ $om->stok_minimum }}</td>
                                    <td>
                                        @if($om->total_stok <= 0)
                                            <span class="badge badge-stok-habis">Habis</span>
                                        @else
                                            <span class="badge badge-stok-menipis">Menipis</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="bi bi-check2-circle text-success fs-4 d-block mb-1"></i>
                                        Seluruh persediaan obat berada di atas batas minimum.
                                    </td>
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
