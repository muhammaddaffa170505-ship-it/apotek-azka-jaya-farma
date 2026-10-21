@extends('layouts.app')

@section('title', 'Katalog Obat')
@section('page_title', 'Daftar Katalog Obat')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi & Tombol Tambah -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Katalog Persediaan Obat</h5>
            <p class="text-muted small mb-0">Kelola master data obat, harga acuan, batas stok minimum, dan lokasi penyimpanan.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('kategori-obat.index') }}" class="btn btn-light border shadow-sm">
                <i class="bi bi-tags me-1 text-success"></i> Kelola Kategori
            </a>
            <a href="{{ route('obat.create') }}" class="btn btn-azka-primary shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> Tambah Obat Baru
            </a>
        </div>
    </div>

    <!-- Metric Cards Ringkasan Cepat -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Jenis Obat</div>
                        <div class="stat-value text-dark">{{ $totalObat }}</div>
                        <div class="stat-desc text-muted">Obat aktif terdaftar</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-capsule-pill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-4">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Stok Menipis</div>
                        <div class="stat-value text-warning">{{ $totalMenipis }}</div>
                        <div class="stat-desc text-warning fw-semibold">Di bawah stok minimum</div>
                    </div>
                    <div class="stat-icon-wrapper bg-warning-subtle text-warning">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-4">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Stok Habis (Kosong)</div>
                        <div class="stat-value text-danger">{{ $totalHabis }}</div>
                        <div class="stat-desc text-danger fw-semibold">Perlu segera restock</div>
                    </div>
                    <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                        <i class="bi bi-x-octagon-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('obat.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control border-start-0" 
                            placeholder="Cari kode obat, nama, atau rak..." 
                            value="{{ request('search') }}"
                        >
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <select name="kategori_id" class="form-select">
                        <option value="">Semua Kategori</option>
                        @foreach($kategoris as $k)
                            <option value="{{ $k->id }}" {{ request('kategori_id') == $k->id ? 'selected' : '' }}>
                                {{ $k->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="golongan_obat" class="form-select">
                        <option value="">Semua Golongan</option>
                        <option value="Bebas" {{ request('golongan_obat') === 'Bebas' ? 'selected' : '' }}>Bebas (Hijau)</option>
                        <option value="Bebas Terbatas" {{ request('golongan_obat') === 'Bebas Terbatas' ? 'selected' : '' }}>Bebas Terbatas (Biru)</option>
                        <option value="Keras" {{ request('golongan_obat') === 'Keras' ? 'selected' : '' }}>Keras (Merah / K)</option>
                        <option value="Herbal" {{ request('golongan_obat') === 'Herbal' ? 'selected' : '' }}>Herbal / Jamu</option>
                        <option value="Alkes" {{ request('golongan_obat') === 'Alkes' ? 'selected' : '' }}>Alat Kesehatan</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status_stok" class="form-select">
                        <option value="">Semua Stok</option>
                        <option value="aman" {{ request('status_stok') === 'aman' ? 'selected' : '' }}>Stok Aman</option>
                        <option value="menipis" {{ request('status_stok') === 'menipis' ? 'selected' : '' }}>Stok Menipis</option>
                        <option value="habis" {{ request('status_stok') === 'habis' ? 'selected' : '' }}>Stok Habis</option>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'kategori_id', 'golongan_obat', 'status_stok', 'is_active']))
                        <a href="{{ route('obat.index') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Katalog Obat -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Kode & Nama Obat</th>
                        <th>Kategori & Golongan</th>
                        <th>Harga Beli / Jual</th>
                        <th class="text-center">Sisa Stok</th>
                        <th>Lokasi Rak</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($obats as $index => $o)
                        <tr>
                            <td class="text-muted">{{ $obats->firstItem() + $index }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="me-2">
                                        <a href="{{ route('obat.show', $o->id) }}" class="fw-bold text-dark text-decoration-none">
                                            {{ $o->nama_obat }}
                                        </a>
                                        <div class="small text-muted">
                                            <code>{{ $o->kode_obat }}</code> &bull; {{ $o->satuan }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div><span class="badge bg-light text-dark border">{{ $o->kategori->nama_kategori ?? '-' }}</span></div>
                                <small class="text-muted">{{ $o->golongan_obat }}</small>
                            </td>
                            <td>
                                <div class="small text-muted">Beli: Rp {{ number_format($o->harga_beli, 0, ',', '.') }}</div>
                                <div class="fw-bold text-success">Jual: Rp {{ number_format($o->harga_jual, 0, ',', '.') }}</div>
                            </td>
                            <td class="text-center">
                                <div class="fw-bold fs-6">{{ $o->total_stok }} {{ $o->satuan }}</div>
                                @if($o->total_stok <= 0)
                                    <span class="badge badge-stok-habis">Habis</span>
                                @elseif($o->isStokMenipis())
                                    <span class="badge badge-stok-menipis">Min: {{ $o->stok_minimum }}</span>
                                @else
                                    <span class="badge badge-stok-aman">Aman</span>
                                @endif
                            </td>
                            <td>
                                @if($o->lokasi_rak)
                                    <span class="badge bg-light text-secondary border">
                                        <i class="bi bi-geo-alt me-1"></i>{{ $o->lokasi_rak }}
                                    </span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('obat.show', $o->id) }}" class="btn btn-light border text-info" title="Detail Obat & Batch">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('obat.edit', $o->id) }}" class="btn btn-light border text-primary" title="Ubah Obat">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <button 
                                        type="button" 
                                        class="btn btn-light border text-danger" 
                                        title="Hapus / Nonaktifkan"
                                        onclick="openConfirmDelete('{{ route('obat.destroy', $o->id) }}', 'Apakah Anda yakin ingin menghapus atau menonaktifkan obat {{ $o->nama_obat }}?')"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-capsule text-muted fs-2 d-block mb-2"></i>
                                Tidak ada data obat yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($obats->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Menampilkan {{ $obats->firstItem() }} sampai {{ $obats->lastItem() }} dari {{ $obats->total() }} obat
                </div>
                <div>
                    {{ $obats->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
