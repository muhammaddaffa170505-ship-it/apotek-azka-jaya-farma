@extends('layouts.app')

@section('title', 'Katalog Obat')
@section('page_title', 'Daftar Katalog Obat')
@section('page_subtitle', 'Kelola master data obat, golongan obat, harga acuan, dan batas stok minimum')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div>
            <h2 class="azka-page-header-title">Katalog Persediaan Obat</h2>
            <p class="azka-page-header-desc">Kelola master data obat, golongan obat, harga acuan, batas stok minimum, dan lokasi penyimpanan.</p>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('obat.create') }}" class="btn btn-azka-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Obat Baru</span>
            </a>
        </div>
    </div>

    <!-- Metric Cards Ringkasan Cepat -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Total Jenis Obat</div>
                    <div class="stat-value">{{ number_format($totalObat) }}</div>
                    <div class="stat-desc">Obat aktif terdaftar</div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-capsule"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-4">
            <div class="azka-card stat-widget h-100 {{ $totalMenipis > 0 ? 'azka-kpi-accent-warning' : '' }}">
                <div>
                    <div class="stat-title">Stok Menipis</div>
                    <div class="stat-value" style="color: {{ $totalMenipis > 0 ? 'var(--warning-text)' : 'var(--text-heading)' }};">{{ number_format($totalMenipis) }}</div>
                    <div class="stat-desc">Di bawah / sama stok minimum</div>
                </div>
                <div class="stat-icon-box stat-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-4">
            <div class="azka-card stat-widget h-100 {{ $totalHabis > 0 ? 'azka-kpi-accent-danger' : '' }}">
                <div>
                    <div class="stat-title">Stok Habis (Kosong)</div>
                    <div class="stat-value" style="color: {{ $totalHabis > 0 ? 'var(--danger-text)' : 'var(--text-heading)' }};">{{ number_format($totalHabis) }}</div>
                    <div class="stat-desc">Perlu segera restok pemasok</div>
                </div>
                <div class="stat-icon-box stat-danger">
                    <i class="bi bi-x-octagon"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="azka-filter-card">
        <form method="GET" action="{{ route('obat.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="search_obat" class="form-label">Pencarian Obat</label>
                <div class="input-group">
                    <span class="input-group-text border-end-0">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        id="search_obat"
                        name="search"
                        class="form-control border-start-0"
                        placeholder="Cari kode obat, nama, atau lokasi rak..."
                        value="{{ request('search') }}"
                    >
                </div>
            </div>
            <div class="col-12 col-md-2">
                <label for="filter_golongan" class="form-label">Golongan Obat</label>
                <select id="filter_golongan" name="golongan_obat" class="form-select">
                    <option value="">Semua Golongan</option>
                    @foreach($golongans as $gol)
                        <option value="{{ $gol }}" {{ request('golongan_obat') === $gol ? 'selected' : '' }}>
                            {{ $gol }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter_status_stok" class="form-label">Status Stok</label>
                <select id="filter_status_stok" name="status_stok" class="form-select">
                    <option value="">Semua Stok</option>
                    <option value="aman" {{ request('status_stok') === 'aman' ? 'selected' : '' }}>Stok Aman</option>
                    <option value="menipis" {{ request('status_stok') === 'menipis' ? 'selected' : '' }}>Stok Menipis</option>
                    <option value="habis" {{ request('status_stok') === 'habis' ? 'selected' : '' }}>Stok Habis</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter_is_active" class="form-label">Status Obat</label>
                <select id="filter_is_active" name="is_active" class="form-select">
                    <option value="1" {{ ($statusAktif ?? '1') === '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ ($statusAktif ?? '1') === '0' ? 'selected' : '' }}>Nonaktif</option>
                    <option value="all" {{ ($statusAktif ?? '1') === 'all' ? 'selected' : '' }}>Semua Status</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-azka-primary w-100">
                    <i class="bi bi-funnel"></i>
                    <span>Filter</span>
                </button>
                @if(request()->filled('search') || request()->filled('golongan_obat') || request()->filled('status_stok') || ($statusAktif ?? '1') !== '1')
                    <a href="{{ route('obat.index') }}" class="btn btn-azka-secondary px-2" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Katalog Obat -->
    <div class="azka-card">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-capsule"></i>
                </div>
                <h6>Daftar Master Obat</h6>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $obats->total() }} Obat</span>
        </div>

        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 48px;">#</th>
                        <th>Kode &amp; Nama Obat</th>
                        <th>Golongan Obat</th>
                        <th class="text-end">Harga Beli / Jual</th>
                        <th class="text-center">Sisa Stok</th>
                        <th>Lokasi Rak</th>
                        <th class="text-end" style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($obats as $index => $o)
                        <tr>
                            <td class="text-muted tabular-nums">{{ $obats->firstItem() + $index }}</td>
                            <td>
                                <a href="{{ route('obat.show', $o->id) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                    {{ $o->nama_obat }}
                                </a>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                    <span class="azka-code-pill">{{ $o->kode_obat }}</span>
                                    <span class="small text-muted">{{ $o->satuan }}</span>
                                    @if($o->is_active)
                                        <span class="azka-badge azka-badge-success">Aktif</span>
                                    @else
                                        <span class="azka-badge azka-badge-danger">Nonaktif</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @php
                                    $golonganTampil = \App\Models\Obat::normalizeGolongan($o->golongan_obat);
                                    $badgeClass = \App\Models\Obat::golonganBadgeClass($golonganTampil);
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ $golonganTampil }}</span>
                            </td>
                            <td class="text-end tabular-nums">
                                <div class="small text-muted">Beli: Rp {{ number_format($o->harga_beli, 0, ',', '.') }}</div>
                                <div class="fw-bold text-azka">Jual: Rp {{ number_format($o->harga_jual, 0, ',', '.') }}</div>
                            </td>
                            <td class="text-center tabular-nums">
                                <div class="fw-bold text-dark">{{ $o->total_stok }} <span class="fw-normal text-muted small">{{ $o->satuan }}</span></div>
                                <div class="mt-1">
                                    @if($o->total_stok <= 0)
                                        <span class="badge badge-stok-habis">Habis</span>
                                    @elseif($o->isStokMenipis())
                                        <span class="badge badge-stok-menipis">Min: {{ $o->stok_minimum }}</span>
                                    @else
                                        <span class="badge badge-stok-aman">Aman</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($o->lokasi_rak)
                                    <span class="azka-badge azka-badge-neutral">
                                        <i class="bi bi-geo-alt"></i>
                                        <span>{{ $o->lokasi_rak }}</span>
                                    </span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('obat.show', $o->id) }}" class="btn-azka-icon icon-view" title="Detail Obat & Batch">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('obat.edit', $o->id) }}" class="btn-azka-icon icon-edit" title="Ubah Obat">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    @php
                                        $stokTersediaRow = max((int) $o->total_stok, (int) ($o->batches_stok_sum ?? 0));
                                        $hasStockRow = ((int) $o->total_stok > 0) || ((int) ($o->batches_stok_sum ?? 0) > 0);
                                        $reasonsRow = [];
                                        if ($hasStockRow) {
                                            $reasonsRow[] = 'masih memiliki stok ' . $stokTersediaRow . ' ' . $o->satuan;
                                        }
                                        if ($o->detail_penjualans_exists) {
                                            $reasonsRow[] = 'riwayat transaksi penjualan';
                                        }
                                        if ($o->detail_pembelians_exists) {
                                            $reasonsRow[] = 'riwayat penerimaan obat';
                                        }
                                        if ($o->mutasi_stoks_exists) {
                                            $reasonsRow[] = 'riwayat mutasi stok';
                                        }
                                        if ($o->penyesuaian_stoks_exists) {
                                            $reasonsRow[] = 'riwayat penyesuaian stok (opname)';
                                        }
                                        if ($o->penggantian_obats_exists) {
                                            $reasonsRow[] = 'riwayat penggantian barang pemasok';
                                        }
                                        if ($o->batches_exists && !$hasStockRow) {
                                            $reasonsRow[] = 'data batch obat';
                                        }
                                        $canDeleteRow = !$hasStockRow && empty($reasonsRow);
                                    @endphp
                                    <button
                                        type="button"
                                        class="btn-azka-icon icon-delete js-obat-delete-btn"
                                        title="Hapus / Nonaktifkan"
                                        data-delete-url="{{ route('obat.destroy', $o->id) }}"
                                        data-delete-name="{{ $o->nama_obat }}"
                                        data-delete-kode="{{ $o->kode_obat }}"
                                        data-delete-active="{{ $o->is_active ? '1' : '0' }}"
                                        data-can-delete="{{ $canDeleteRow ? '1' : '0' }}"
                                        data-reasons="{{ implode(', ', $reasonsRow) }}"
                                    >
                                        <i class="bi {{ $canDeleteRow ? 'bi-trash' : ($o->is_active ? 'bi-slash-circle' : 'bi-info-circle') }}"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="azka-empty-state">
                                    <div class="azka-empty-state-icon">
                                        <i class="bi bi-capsule"></i>
                                    </div>
                                    <div class="azka-empty-state-title">Data Obat Tidak Ditemukan</div>
                                    <p class="azka-empty-state-desc">Tidak ada data obat yang sesuai dengan kriteria pencarian atau filter saat ini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($obats->hasPages())
            <div class="azka-pagination-bar">
                <div class="small text-muted tabular-nums">
                    Menampilkan <strong>{{ $obats->firstItem() }}</strong> sampai <strong>{{ $obats->lastItem() }}</strong> dari <strong>{{ $obats->total() }}</strong> obat
                </div>
                <div>
                    {{ $obats->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
