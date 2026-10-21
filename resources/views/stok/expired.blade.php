@extends('layouts.app')

@section('title', 'Monitoring Kedaluwarsa (FEFO)')
@section('page_title', 'Monitoring Tanggal Kedaluwarsa')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Sistem Pengawasan Tanggal Kedaluwarsa (FEFO)</h5>
            <p class="text-muted small mb-0">Deteksi dini obat yang mendekati atau telah melewati batas kedaluwarsa untuk mencegah kerugian apotek.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('stok.keluar') }}" class="btn btn-danger shadow-sm">
                <i class="bi bi-trash3 me-1"></i> Catat Pemusnahan / Afkir
            </a>
            <a href="{{ route('stok.riwayat') }}" class="btn btn-light border shadow-sm">
                <i class="bi bi-clock-history me-1"></i> Riwayat Stok
            </a>
        </div>
    </div>

    <!-- Metrik Statistik Peringatan Kedaluwarsa -->
    <div class="row g-3 mb-4">
        <!-- Sudah Expired -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('stok.expired', ['status' => 'sudah_ed']) }}" class="text-decoration-none">
                <div class="card-azka stat-widget border-start border-danger border-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-title text-danger fw-bold">Sudah Kedaluwarsa</div>
                            <div class="stat-value text-danger">{{ $countSudahEd }}</div>
                            <div class="stat-desc text-danger small">Batch wajib ditarik/afkir</div>
                        </div>
                        <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                            <i class="bi bi-x-octagon-fill"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Kritis (<= 30 Hari) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('stok.expired', ['status' => 'kritis_30']) }}" class="text-decoration-none">
                <div class="card-azka stat-widget border-start border-warning border-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-title text-warning fw-bold">Kritis (&le; 30 Hari)</div>
                            <div class="stat-value text-warning">{{ $countKritis30 }}</div>
                            <div class="stat-desc text-warning small">Segera prioritaskan penjualan</div>
                        </div>
                        <div class="stat-icon-wrapper bg-warning-subtle text-warning">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Waspada (<= 90 Hari) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('stok.expired', ['status' => 'waspada_90']) }}" class="text-decoration-none">
                <div class="card-azka stat-widget border-start border-info border-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="stat-title text-info fw-bold">Waspada (&le; 90 Hari)</div>
                            <div class="stat-value text-info">{{ $countWaspada90 }}</div>
                            <div class="stat-desc text-muted small">Mendekati masa kedaluwarsa</div>
                        </div>
                        <div class="stat-icon-wrapper bg-info-subtle text-info">
                            <i class="bi bi-calendar-event-fill"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- Estimasi Nilai Aset Berisiko -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Nilai Aset Berisiko</div>
                        <div class="stat-value fs-5 text-dark">Rp {{ number_format($nilaiAsetBerisiko, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Batch ED &le; 90 hari</div>
                    </div>
                    <div class="stat-icon-wrapper bg-secondary-subtle text-secondary">
                        <i class="bi bi-shield-exclamation"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Tab & Pencarian -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('stok.expired') }}" class="row g-2 align-items-center">
                <!-- Status Filter Pills -->
                <div class="col-12 col-lg-8">
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('stok.expired', ['status' => 'waspada_90', 'search' => request('search')]) }}" 
                           class="btn btn-sm {{ $statusFilter === 'waspada_90' ? 'btn-azka-primary' : 'btn-light border' }}">
                            Waspada (&le; 90 Hari)
                        </a>
                        <a href="{{ route('stok.expired', ['status' => 'kritis_30', 'search' => request('search')]) }}" 
                           class="btn btn-sm {{ $statusFilter === 'kritis_30' ? 'btn-warning text-dark' : 'btn-light border' }}">
                            Kritis (&le; 30 Hari)
                        </a>
                        <a href="{{ route('stok.expired', ['status' => 'sudah_ed', 'search' => request('search')]) }}" 
                           class="btn btn-sm {{ $statusFilter === 'sudah_ed' ? 'btn-danger' : 'btn-light border' }}">
                            Sudah Expired
                        </a>
                        <a href="{{ route('stok.expired', ['status' => 'semua_aktif', 'search' => request('search')]) }}" 
                           class="btn btn-sm {{ $statusFilter === 'semua_aktif' ? 'btn-secondary text-white' : 'btn-light border' }}">
                            Semua Batch Tersedia
                        </a>
                        <a href="{{ route('stok.expired', ['status' => 'habis', 'search' => request('search')]) }}" 
                           class="btn btn-sm {{ $statusFilter === 'habis' ? 'btn-dark' : 'btn-light border' }}">
                            Batch Kosong
                        </a>
                    </div>
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                </div>

                <!-- Input Pencarian -->
                <div class="col-12 col-lg-4">
                    <div class="input-group">
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control" 
                            placeholder="Cari batch atau nama obat..." 
                            value="{{ request('search') }}"
                        >
                        <button type="submit" class="btn btn-azka-primary">
                            <i class="bi bi-search"></i>
                        </button>
                        @if(request('search'))
                            <a href="{{ route('stok.expired', ['status' => $statusFilter]) }}" class="btn btn-light border" title="Reset Pencarian">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Batch Kedaluwarsa FEFO -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th>Nomor Batch</th>
                        <th>Nama Obat & Kategori</th>
                        <th style="width: 150px;">Tanggal Kedaluwarsa</th>
                        <th>Sisa Masa Berlaku</th>
                        <th class="text-center">Sisa Stok</th>
                        <th class="text-end">Nilai Persediaan</th>
                        <th class="text-center" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        @php
                            $ed = \Carbon\Carbon::parse($batch->tanggal_kedaluwarsa);
                            $now = \Carbon\Carbon::today();
                            $daysDiff = $now->diffInDays($ed, false);
                            $isExpired = $daysDiff < 0;
                            $isCritical = $daysDiff >= 0 && $daysDiff <= 30;
                            $isWarning = $daysDiff > 30 && $daysDiff <= 90;
                        @endphp
                        <tr class="{{ $isExpired ? 'table-danger' : ($isCritical ? 'table-warning' : '') }}">
                            <td>
                                <div class="fw-bold font-monospace text-dark">{{ $batch->nomor_batch }}</div>
                                <small class="text-muted">ID #{{ $batch->id }}</small>
                            </td>
                            <td>
                                <div>
                                    <a href="{{ route('obat.show', $batch->obat_id) }}" class="fw-bold text-dark text-decoration-none">
                                        {{ $batch->obat->nama_obat ?? '-' }}
                                    </a>
                                </div>
                                <div class="small text-muted">
                                    <code>{{ $batch->obat->kode_obat ?? '-' }}</code> &bull; {{ $batch->obat->satuan ?? '-' }}
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold {{ $isExpired ? 'text-danger' : ($isCritical ? 'text-warning' : 'text-dark') }}">
                                    {{ $ed->format('d/m/Y') }}
                                </div>
                            </td>
                            <td>
                                @if($isExpired)
                                    <span class="badge bg-danger">
                                        <i class="bi bi-x-circle me-1"></i> Lewat {{ abs((int)$daysDiff) }} hari
                                    </span>
                                @elseif($isCritical)
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-exclamation-triangle me-1"></i> Sisa {{ (int)$daysDiff }} hari
                                    </span>
                                @elseif($isWarning)
                                    <span class="badge bg-info-subtle text-info">
                                        <i class="bi bi-clock me-1"></i> Sisa {{ (int)$daysDiff }} hari
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success">
                                        <i class="bi bi-check-circle me-1"></i> Aman ({{ (int)$daysDiff }} hari)
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="fw-bold fs-6 {{ $batch->stok <= 0 ? 'text-muted' : ($isExpired ? 'text-danger' : 'text-dark') }}">
                                    {{ $batch->stok }}
                                </span>
                                <span class="small text-muted">{{ $batch->obat->satuan ?? '' }}</span>
                            </td>
                            <td class="text-end">
                                <div class="fw-semibold text-dark">
                                    Rp {{ number_format($batch->stok * $batch->harga_beli, 0, ',', '.') }}
                                </div>
                                <small class="text-muted">@ Rp {{ number_format($batch->harga_beli, 0, ',', '.') }}</small>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('obat.show', $batch->obat_id) }}" class="btn btn-light border text-info" title="Detail Obat">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($batch->stok > 0)
                                        <a href="{{ url('/stok/keluar?obat_id=' . $batch->obat_id) }}" class="btn btn-light border text-danger" title="Keluarkan / Afkir Batch Ini">
                                            <i class="bi bi-box-arrow-up"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                                    Tidak ada data batch obat yang memerlukan perhatian untuk kategori filter ini.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($batches->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $batches->firstItem() }}</strong> sampai <strong>{{ $batches->lastItem() }}</strong> dari <strong>{{ $batches->total() }}</strong> batch
                </div>
                <div>
                    {{ $batches->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
