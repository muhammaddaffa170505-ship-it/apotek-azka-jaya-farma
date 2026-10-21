@extends('layouts.app')

@section('title', 'Laporan Persediaan Obat')
@section('page_title', 'Laporan Persediaan & Nilai Aset')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Laporan Persediaan & Nilai Aset Obat</h5>
            <p class="text-muted small mb-0">Valuasi stok persediaan fisik, status ketersediaan obat, dan pengawasan batas minimum stok.</p>
        </div>
        <div>
            <a href="{{ route('laporan.persediaan.cetak', request()->query()) }}" target="_blank" class="btn btn-light border shadow-sm">
                <i class="bi bi-printer me-1 text-success"></i> Cetak Laporan Persediaan
            </a>
        </div>
    </div>

    <!-- Metrik Nilai Aset & Ketersediaan Persediaan -->
    <div class="row g-3 mb-4">
        <!-- Total Nilai Persediaan -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-success border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-success fw-bold">Total Nilai Aset Stok</div>
                        <div class="stat-value text-success fs-5">Rp {{ number_format($totalNilaiPersediaan, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Berdasarkan harga beli fisik</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-box-seam-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Jenis Obat -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Jenis Obat Terdaftar</div>
                        <div class="stat-value text-dark">{{ $totalJenisObat }}</div>
                        <div class="stat-desc text-muted small">Master katalog persediaan</div>
                    </div>
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                        <i class="bi bi-capsule-pill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stok Menipis -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-warning border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-warning fw-bold">Stok Menipis (Kritis)</div>
                        <div class="stat-value text-warning">{{ $totalStokMenipis }}</div>
                        <div class="stat-desc text-muted small">&le; Batas stok minimum</div>
                    </div>
                    <div class="stat-icon-wrapper bg-warning-subtle text-warning">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stok Habis & ED -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-danger border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-danger fw-bold">Stok Kosong / ED</div>
                        <div class="stat-value text-danger">{{ $totalStokHabis }} <small class="fs-6 text-muted">Habis</small> / {{ $totalBatchExpired }} <small class="fs-6 text-muted">ED</small></div>
                        <div class="stat-desc text-danger small">Perlu tindakan pengadaan</div>
                    </div>
                    <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                        <i class="bi bi-x-octagon-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Persediaan -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('laporan.persediaan') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Kategori Obat</label>
                    <select name="kategori_id" class="form-select">
                        <option value="">-- Semua Kategori --</option>
                        @foreach($kategoris as $k)
                            <option value="{{ $k->id }}" {{ request('kategori_id') == $k->id ? 'selected' : '' }}>
                                {{ $k->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Status Ketersediaan</label>
                    <select name="status_stok" class="form-select">
                        <option value="">-- Semua Status --</option>
                        <option value="aman" {{ request('status_stok') === 'aman' ? 'selected' : '' }}>Stok Aman (&gt; Minimum)</option>
                        <option value="menipis" {{ request('status_stok') === 'menipis' ? 'selected' : '' }}>Stok Menipis (&le; Minimum)</option>
                        <option value="habis" {{ request('status_stok') === 'habis' ? 'selected' : '' }}>Stok Habis (0 Unit)</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Golongan Obat</label>
                    <select name="golongan_obat" class="form-select">
                        <option value="">-- Semua Golongan --</option>
                        <option value="Bebas" {{ request('golongan_obat') === 'Bebas' ? 'selected' : '' }}>Obat Bebas</option>
                        <option value="Bebas Terbatas" {{ request('golongan_obat') === 'Bebas Terbatas' ? 'selected' : '' }}>Bebas Terbatas</option>
                        <option value="Keras" {{ request('golongan_obat') === 'Keras' ? 'selected' : '' }}>Obat Keras</option>
                        <option value="Herbal" {{ request('golongan_obat') === 'Herbal' ? 'selected' : '' }}>Herbal</option>
                        <option value="Alkes" {{ request('golongan_obat') === 'Alkes' ? 'selected' : '' }}>Alat Kesehatan</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if(request()->hasAny(['kategori_id', 'status_stok', 'golongan_obat']))
                        <a href="{{ route('laporan.persediaan') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Rincian Persediaan Obat -->
    <div class="card-azka">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0 d-flex align-items-center">
                <i class="bi bi-clipboard2-data-fill text-success me-2"></i> Rekapitulasi Fisik Persediaan Obat
            </h6>
            <span class="badge bg-light text-muted border">{{ $obats->count() }} Jenis Obat</span>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Kode & Nama Obat</th>
                        <th>Kategori</th>
                        <th>Golongan</th>
                        <th>Rak</th>
                        <th class="text-center">Sisa Stok</th>
                        <th class="text-center">Min</th>
                        <th class="text-end">Harga Beli</th>
                        <th class="text-end">Harga Jual</th>
                        <th class="text-end">Nilai Persediaan</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php $grandTotalNilai = 0; @endphp
                    @forelse($obats as $idx => $o)
                        @php
                            $nilaiAsetObat = $o->total_stok * $o->harga_beli;
                            $grandTotalNilai += $nilaiAsetObat;
                        @endphp
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <a href="{{ route('obat.show', $o->id) }}" class="fw-bold text-dark text-decoration-none">
                                    {{ $o->nama_obat }}
                                </a>
                                <div class="small text-muted font-monospace">{{ $o->kode_obat }}</div>
                            </td>
                            <td>{{ $o->kategori->nama_kategori ?? '-' }}</td>
                            <td>
                                <span class="badge bg-light border text-dark" style="font-size: 0.7rem;">
                                    {{ $o->golongan_obat }}
                                </span>
                            </td>
                            <td>{{ $o->lokasi_rak ?: '-' }}</td>
                            <td class="text-center">
                                <span class="fw-bold fs-6 {{ $o->total_stok <= 0 ? 'text-danger' : ($o->isStokMenipis() ? 'text-warning' : 'text-dark') }}">
                                    {{ $o->total_stok }}
                                </span>
                                <small class="text-muted">{{ $o->satuan }}</small>
                            </td>
                            <td class="text-center small text-muted">
                                {{ $o->stok_minimum }}
                            </td>
                            <td class="text-end">
                                Rp {{ number_format($o->harga_beli, 0, ',', '.') }}
                            </td>
                            <td class="text-end">
                                Rp {{ number_format($o->harga_jual, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                Rp {{ number_format($nilaiAsetObat, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                @if($o->total_stok <= 0)
                                    <span class="badge bg-danger-subtle text-danger">Habis</span>
                                @elseif($o->isStokMenipis())
                                    <span class="badge bg-warning-subtle text-warning">Menipis</span>
                                @else
                                    <span class="badge bg-success-subtle text-success">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-box2 fs-1 d-block mb-2 text-secondary"></i>
                                    Tidak ada data persediaan obat yang sesuai dengan filter pencarian.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($obats->count() > 0)
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="9" class="text-end">Total Nilai Aset Persediaan:</td>
                            <td class="text-end text-success fs-6">
                                Rp {{ number_format($grandTotalNilai, 0, ',', '.') }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
