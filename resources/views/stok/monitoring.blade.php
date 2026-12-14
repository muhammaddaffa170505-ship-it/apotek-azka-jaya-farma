@extends('layouts.app')

@section('title', 'Monitoring Stok & FEFO')
@section('page_title', 'Monitoring Stok & FEFO')
@section('page_subtitle', 'Pantauan persediaan layak jual, prioritas pengeluaran FEFO, dan kartu mutasi stok')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div>
            <h2 class="azka-page-header-title">Monitoring Persediaan Obat &amp; Prioritas FEFO</h2>
            <p class="azka-page-header-desc">Pantau stok aktual, batas minimum, nomor batch, tanggal kedaluwarsa, serta urutan prioritas First Expired First Out.</p>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('penerimaan.create') }}" class="btn btn-azka-secondary">
                <i class="bi bi-box-arrow-in-down text-azka"></i>
                <span>Penerimaan Obat</span>
            </a>
            <a href="{{ route('stok.opname') }}" class="btn btn-azka-primary">
                <i class="bi bi-clipboard2-check"></i>
                <span>Penyesuaian Stok (Opname)</span>
            </a>
        </div>
    </div>

    <!-- Metrik Statistik Ringkas -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Total Persediaan</div>
                    <div class="stat-value">{{ number_format($totalStokFisik) }}</div>
                    <div class="stat-desc tabular-nums">
                        Layak jual: <strong class="text-azka">{{ number_format($totalStokLayak) }}</strong>
                        @if($totalStokKedaluwarsa > 0)
                            &bull; ED: <strong class="text-danger">{{ number_format($totalStokKedaluwarsa) }}</strong>
                        @endif
                    </div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-boxes"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100 {{ ($totalStokMenipis + $totalStokHabis) > 0 ? 'azka-kpi-accent-warning' : '' }}">
                <div>
                    <div class="stat-title">Stok Menipis / Habis</div>
                    <div class="stat-value" style="color: {{ ($totalStokMenipis + $totalStokHabis) > 0 ? 'var(--warning-text)' : 'var(--text-heading)' }};">{{ number_format($totalStokMenipis + $totalStokHabis) }}</div>
                    <div class="stat-desc tabular-nums">
                        Menipis: <strong class="text-dark">{{ $totalStokMenipis }}</strong> &bull; Habis: <strong class="text-danger">{{ $totalStokHabis }}</strong>
                    </div>
                </div>
                <div class="stat-icon-box stat-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Mendekati ED (&le;90 Hari)</div>
                    <div class="stat-value" style="color: var(--info-text);">{{ number_format($countKritis30 + $countWaspada90) }}</div>
                    <div class="stat-desc tabular-nums">
                        Kritis &le;30h: <strong style="color: var(--warning-text);">{{ $countKritis30 }}</strong> &bull; Waspada: <strong class="text-dark">{{ $countWaspada90 }}</strong>
                    </div>
                </div>
                <div class="stat-icon-box stat-info">
                    <i class="bi bi-calendar-event"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100 {{ $countSudahEd > 0 ? 'azka-kpi-accent-danger' : '' }}">
                <div>
                    <div class="stat-title">Sudah Kedaluwarsa</div>
                    <div class="stat-value" style="color: {{ $countSudahEd > 0 ? 'var(--danger-text)' : 'var(--text-heading)' }};">{{ number_format($countSudahEd) }}</div>
                    <div class="stat-desc">Diblokir otomatis dari kasir</div>
                </div>
                <div class="stat-icon-box stat-danger">
                    <i class="bi bi-x-octagon"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigasi Tab Terpadu -->
    <div class="mb-3">
        <ul class="nav nav-pills azka-nav-pills">
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'stok' ? 'active' : '' }}"
                   href="{{ route('stok.monitoring', ['tab' => 'stok']) }}">
                    <i class="bi bi-capsule"></i>
                    <span>Ringkasan Stok per Obat</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'batch' ? 'active' : '' }}"
                   href="{{ route('stok.monitoring', ['tab' => 'batch']) }}">
                    <i class="bi bi-layers"></i>
                    <span>Detail Batch &amp; FEFO</span>
                    @if(($countSudahEd + $countKritis30) > 0)
                        <span class="badge bg-danger ms-1">{{ $countSudahEd + $countKritis30 }}</span>
                    @endif
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'riwayat' ? 'active' : '' }}"
                   href="{{ route('stok.monitoring', ['tab' => 'riwayat']) }}">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat Mutasi Stok</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- TAB 1: RINGKASAN STOK PER OBAT -->
    @if($activeTab === 'stok')
        <div class="azka-filter-card">
            <form method="GET" action="{{ route('stok.monitoring') }}" class="row g-2 align-items-end">
                <input type="hidden" name="tab" value="stok">
                <div class="col-12 col-md-6">
                    <label for="search_stok_input" class="form-label">Pencarian Obat</label>
                    <div class="input-group">
                        <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" id="search_stok_input" name="search_stok" class="form-control border-start-0" placeholder="Cari nama obat, kode, atau lokasi rak..." value="{{ request('search_stok') }}">
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <label for="status_stok_select" class="form-label">Status Stok</label>
                    <select id="status_stok_select" name="status_stok" class="form-select">
                        <option value="">-- Semua Status Stok --</option>
                        <option value="aman" {{ request('status_stok') === 'aman' ? 'selected' : '' }}>Stok Aman</option>
                        <option value="menipis" {{ request('status_stok') === 'menipis' ? 'selected' : '' }}>Stok Menipis</option>
                        <option value="habis" {{ request('status_stok') === 'habis' ? 'selected' : '' }}>Stok Habis</option>
                        <option value="ada_ed" {{ request('status_stok') === 'ada_ed' ? 'selected' : '' }}>Memiliki Batch Kedaluwarsa</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-azka-primary w-100">
                        <i class="bi bi-funnel"></i>
                        <span>Filter</span>
                    </button>
                    @if(request()->hasAny(['search_stok', 'status_stok']))
                        <a href="{{ route('stok.monitoring', ['tab' => 'stok']) }}" class="btn btn-azka-secondary px-2" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <div class="azka-card">
            <div class="table-responsive">
                <table class="table table-azka">
                    <thead>
                        <tr>
                            <th>Kode &amp; Nama Obat</th>
                            <th class="text-center">Stok Aktual</th>
                            <th class="text-center">Layak Jual</th>
                            <th class="text-center">Stok Min.</th>
                            <th class="text-center">Status Stok</th>
                            <th>Prioritas Batch FEFO</th>
                            <th class="text-end" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($obats as $o)
                            @php
                                $layak = $o->activeBatches->filter(fn($b) => !$b->isExpired())->sum('stok');
                                $sudahEd = $o->activeBatches->filter(fn($b) => $b->isExpired())->sum('stok');
                                $nextFefo = $o->activeBatches->first(fn($b) => !$b->isExpired());
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('obat.show', $o->id) }}" class="fw-semibold text-dark text-decoration-none">{{ $o->nama_obat }}</a>
                                    @if(!$o->is_active)
                                        <span class="azka-badge azka-badge-danger ms-1">Nonaktif</span>
                                    @endif
                                    <div class="small text-muted mt-1">
                                        <span class="azka-code-pill">{{ $o->kode_obat }}</span>
                                        <span class="ms-1">{{ \App\Models\Obat::normalizeGolongan($o->golongan_obat) }} &bull; {{ $o->satuan }}</span>
                                    </div>
                                </td>
                                <td class="text-center fw-bold tabular-nums">
                                    {{ $o->total_stok }} {{ $o->satuan }}
                                    @if($sudahEd > 0)
                                        <div class="small text-danger">({{ $sudahEd }} ED)</div>
                                    @endif
                                </td>
                                <td class="text-center fw-bold text-azka tabular-nums">
                                    {{ $layak }} {{ $o->satuan }}
                                </td>
                                <td class="text-center text-muted tabular-nums">{{ $o->stok_minimum }} {{ $o->satuan }}</td>
                                <td class="text-center">
                                    @if($o->total_stok <= 0)
                                        <span class="badge badge-stok-habis">Habis</span>
                                    @elseif($o->isStokMenipis())
                                        <span class="badge badge-stok-menipis">Menipis</span>
                                    @else
                                        <span class="badge badge-stok-aman">Aman</span>
                                    @endif
                                </td>
                                <td>
                                    @if($nextFefo)
                                        <div class="mb-1"><span class="azka-code-pill">{{ $nextFefo->nomor_batch }}</span></div>
                                        <div class="small text-muted tabular-nums">
                                            ED: {{ $nextFefo->tanggal_kedaluwarsa->format('d/m/Y') }} ({{ $nextFefo->sisaHari() }} hari)
                                        </div>
                                    @else
                                        <span class="text-muted small">Tidak ada batch layak jual</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('obat.show', $o->id) }}" class="btn-azka-icon icon-view" title="Lihat Detail & Batch">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('stok.opname', ['obat_id' => $o->id]) }}" class="btn-azka-icon icon-edit" title="Opname Obat Ini">
                                            <i class="bi bi-clipboard2-check"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="azka-empty-state">
                                        <div class="azka-empty-state-icon"><i class="bi bi-capsule"></i></div>
                                        <div class="azka-empty-state-title">Data Stok Tidak Ditemukan</div>
                                        <p class="azka-empty-state-desc">Tidak ada data obat yang sesuai filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($obats->hasPages())
                <div class="azka-pagination-bar">
                    <div class="small text-muted tabular-nums">Menampilkan {{ $obats->firstItem() }}–{{ $obats->lastItem() }} dari {{ $obats->total() }} obat</div>
                    <div>{{ $obats->links() }}</div>
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 2: DETAIL BATCH & FEFO -->
    @if($activeTab === 'batch')
        <div class="azka-filter-card">
            <form method="GET" action="{{ route('stok.monitoring') }}" class="row g-2 align-items-center">
                <input type="hidden" name="tab" value="batch">
                <input type="hidden" name="status_batch" value="{{ $statusBatch }}">
                <div class="col-12 col-lg-8">
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('stok.monitoring', ['tab' => 'batch', 'status_batch' => 'semua_aktif', 'search_batch' => request('search_batch')]) }}"
                           class="btn btn-sm {{ $statusBatch === 'semua_aktif' ? 'btn-azka-primary' : 'btn-azka-secondary' }}">Semua Batch Aktif</a>
                        <a href="{{ route('stok.monitoring', ['tab' => 'batch', 'status_batch' => 'waspada_90', 'search_batch' => request('search_batch')]) }}"
                           class="btn btn-sm {{ $statusBatch === 'waspada_90' ? 'btn-info text-white' : 'btn-azka-secondary' }}">Waspada (&le; 90 Hari)</a>
                        <a href="{{ route('stok.monitoring', ['tab' => 'batch', 'status_batch' => 'kritis_30', 'search_batch' => request('search_batch')]) }}"
                           class="btn btn-sm {{ $statusBatch === 'kritis_30' ? 'btn-warning text-dark' : 'btn-azka-secondary' }}">Kritis (&le; 30 Hari)</a>
                        <a href="{{ route('stok.monitoring', ['tab' => 'batch', 'status_batch' => 'sudah_ed', 'search_batch' => request('search_batch')]) }}"
                           class="btn btn-sm {{ $statusBatch === 'sudah_ed' ? 'btn-azka-danger' : 'btn-azka-secondary' }}">Sudah Kedaluwarsa</a>
                        <a href="{{ route('stok.monitoring', ['tab' => 'batch', 'status_batch' => 'habis', 'search_batch' => request('search_batch')]) }}"
                           class="btn btn-sm {{ $statusBatch === 'habis' ? 'btn-dark' : 'btn-azka-secondary' }}">Batch Kosong</a>
                    </div>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="input-group">
                        <input type="text" name="search_batch" class="form-control" placeholder="Cari nomor batch atau nama obat..." value="{{ request('search_batch') }}">
                        <button type="submit" class="btn btn-azka-primary"><i class="bi bi-search"></i></button>
                        @if(request('search_batch'))
                            <a href="{{ route('stok.monitoring', ['tab' => 'batch', 'status_batch' => $statusBatch]) }}" class="btn btn-azka-secondary px-2"><i class="bi bi-arrow-counterclockwise"></i></a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="azka-card">
            <div class="table-responsive">
                <table class="table table-azka">
                    <thead>
                        <tr>
                            <th>Urutan FEFO</th>
                            <th>Nomor Batch</th>
                            <th>Nama Obat</th>
                            <th>Tanggal Kedaluwarsa</th>
                            <th>Status Masa Berlaku</th>
                            <th class="text-center">Stok Batch</th>
                            <th class="text-end" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $idx => $batch)
                            @php
                                $sisaHari = $batch->sisaHari();
                                $isExpired = $sisaHari <= 0;
                                $isCritical = $sisaHari > 0 && $sisaHari <= 30;
                                $isWarning = $sisaHari > 30 && $sisaHari <= 90;
                            @endphp
                            <tr class="{{ $isExpired && $batch->stok > 0 ? 'table-danger' : ($isCritical && $batch->stok > 0 ? 'table-warning' : '') }}">
                                <td class="text-muted fw-semibold tabular-nums">#{{ $batches->firstItem() + $idx }}</td>
                                <td><span class="azka-code-pill">{{ $batch->nomor_batch }}</span></td>
                                <td>
                                    <a href="{{ route('obat.show', $batch->obat_id) }}" class="fw-semibold text-dark text-decoration-none">{{ $batch->obat->nama_obat ?? '-' }}</a>
                                    @if($batch->obat && !$batch->obat->is_active)
                                        <span class="azka-badge azka-badge-danger ms-1">Nonaktif</span>
                                    @endif
                                    <div class="small text-muted">{{ $batch->obat->kode_obat ?? '-' }} &bull; {{ $batch->obat->satuan ?? '-' }}</div>
                                </td>
                                <td class="fw-semibold tabular-nums {{ $isExpired ? 'text-danger' : 'text-dark' }}">
                                    {{ $batch->tanggal_kedaluwarsa->format('d/m/Y') }}
                                </td>
                                <td>
                                    @if($isExpired)
                                        <span class="badge badge-ed-danger">Kedaluwarsa ({{ $sisaHari === 0 ? 'Hari ini' : 'Lewat ' . abs($sisaHari) . ' hari' }})</span>
                                    @elseif($isCritical)
                                        <span class="badge badge-ed-warning">Kritis: {{ $sisaHari }} hari lagi</span>
                                    @elseif($isWarning)
                                        <span class="azka-badge azka-badge-info">Waspada: {{ $sisaHari }} hari lagi</span>
                                    @else
                                        <span class="badge badge-stok-aman">Aman ({{ $sisaHari }} hari)</span>
                                    @endif
                                </td>
                                <td class="text-center fw-bold tabular-nums">{{ $batch->stok }} {{ $batch->obat->satuan ?? '' }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('obat.show', $batch->obat_id) }}" class="btn-azka-icon icon-view" title="Detail Obat">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        @if($batch->stok > 0)
                                            <a href="{{ route('stok.opname', ['obat_id' => $batch->obat_id, 'batch_id' => $batch->id]) }}" class="btn-azka-icon icon-delete" title="Penyesuaian / Afkir Batch">
                                                <i class="bi bi-clipboard2-check"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="azka-empty-state">
                                        <div class="azka-empty-state-icon"><i class="bi bi-layers"></i></div>
                                        <div class="azka-empty-state-title">Data Batch Kosong</div>
                                        <p class="azka-empty-state-desc">Tidak ada data batch pada kategori filter ini.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($batches->hasPages())
                <div class="azka-pagination-bar">
                    <div class="small text-muted tabular-nums">Menampilkan {{ $batches->firstItem() }}–{{ $batches->lastItem() }} dari {{ $batches->total() }} batch</div>
                    <div>{{ $batches->links() }}</div>
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 3: RIWAYAT MUTASI STOK -->
    @if($activeTab === 'riwayat')
        <div class="azka-filter-card">
            <form method="GET" action="{{ route('stok.monitoring') }}" class="row g-2 align-items-end">
                <input type="hidden" name="tab" value="riwayat">
                <div class="col-12 col-md-4">
                    <label for="mutasi_obat_id" class="form-label">Obat</label>
                    <select id="mutasi_obat_id" name="obat_id" class="form-select">
                        <option value="">-- Seluruh Obat --</option>
                        @foreach($allObats as $o)
                            <option value="{{ $o->id }}" {{ request('obat_id') == $o->id ? 'selected' : '' }}>
                                [{{ $o->kode_obat }}] {{ $o->nama_obat }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="mutasi_jenis" class="form-label">Jenis Mutasi</label>
                    <select id="mutasi_jenis" name="jenis_mutasi" class="form-select">
                        <option value="">-- Semua Jenis --</option>
                        <option value="pembelian" {{ request('jenis_mutasi') === 'pembelian' ? 'selected' : '' }}>Penerimaan Obat</option>
                        <option value="penjualan" {{ request('jenis_mutasi') === 'penjualan' ? 'selected' : '' }}>Penjualan Kasir</option>
                        <option value="penyesuaian" {{ request('jenis_mutasi') === 'penyesuaian' ? 'selected' : '' }}>Penyesuaian Opname / Batal</option>
                        <option value="kedaluwarsa" {{ request('jenis_mutasi') === 'kedaluwarsa' ? 'selected' : '' }}>Kedaluwarsa (Opname)</option>
                        <option value="rusak" {{ request('jenis_mutasi') === 'rusak' ? 'selected' : '' }}>Rusak (Opname)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="mutasi_dari" class="form-label">Dari Tanggal</label>
                    <input type="date" id="mutasi_dari" name="dari_tanggal" class="form-control" value="{{ request('dari_tanggal') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label for="mutasi_sampai" class="form-label">Sampai Tanggal</label>
                    <input type="date" id="mutasi_sampai" name="sampai_tanggal" class="form-control" value="{{ request('sampai_tanggal') }}">
                </div>
                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100" title="Filter"><i class="bi bi-funnel"></i></button>
                    @if(request()->hasAny(['obat_id', 'jenis_mutasi', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('stok.monitoring', ['tab' => 'riwayat']) }}" class="btn btn-azka-secondary px-2" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                    @endif
                </div>
            </form>
        </div>

        <div class="azka-card">
            <div class="table-responsive">
                <table class="table table-azka">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Obat &amp; Batch</th>
                            <th>Jenis Mutasi</th>
                            <th class="text-center">Perubahan</th>
                            <th class="text-center">Saldo Batch</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mutasis as $m)
                            <tr>
                                <td class="small tabular-nums">
                                    <div class="fw-semibold text-dark">{{ $m->created_at->format('d/m/Y') }}</div>
                                    <div class="text-muted">{{ $m->created_at->format('H:i') }} WIB</div>
                                </td>
                                <td>
                                    <a href="{{ route('obat.show', $m->obat_id) }}" class="fw-semibold text-dark text-decoration-none">{{ $m->obat->nama_obat ?? '-' }}</a>
                                    <div class="small text-muted font-monospace mt-1">Batch: {{ $m->batch->nomor_batch ?? '-' }}</div>
                                </td>
                                <td>
                                    @if(in_array($m->jenis_mutasi, ['masuk', 'pembelian']))
                                        <span class="azka-badge azka-badge-success">{{ $m->jenis_mutasi === 'pembelian' ? 'Penerimaan' : 'Masuk' }}</span>
                                    @elseif($m->jenis_mutasi === 'penjualan')
                                        <span class="azka-badge azka-badge-info">Penjualan</span>
                                    @elseif(in_array($m->jenis_mutasi, ['kedaluwarsa', 'rusak']))
                                        <span class="azka-badge azka-badge-danger">{{ ucfirst($m->jenis_mutasi) }}</span>
                                    @else
                                        <span class="azka-badge azka-badge-warning">{{ ucfirst($m->jenis_mutasi) }}</span>
                                    @endif
                                </td>
                                <td class="text-center fw-bold tabular-nums {{ $m->jumlah >= 0 ? 'text-azka' : 'text-danger' }}">
                                    {{ $m->jumlah > 0 ? '+' . $m->jumlah : $m->jumlah }}
                                </td>
                                <td class="text-center small font-monospace tabular-nums">
                                    {{ $m->stok_sebelum }} &rarr; <strong>{{ $m->stok_sesudah }}</strong>
                                </td>
                                <td class="small">{{ $m->keterangan ?: '-' }}</td>
                                <td class="small fw-semibold">{{ $m->user->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="azka-empty-state">
                                        <div class="azka-empty-state-icon"><i class="bi bi-clock-history"></i></div>
                                        <div class="azka-empty-state-title">Belum Ada Mutasi Stok</div>
                                        <p class="azka-empty-state-desc">Belum ada catatan mutasi stok yang tercatat.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($mutasis->hasPages())
                <div class="azka-pagination-bar">
                    <div class="small text-muted tabular-nums">Menampilkan {{ $mutasis->firstItem() }}–{{ $mutasis->lastItem() }} dari {{ $mutasis->total() }} mutasi</div>
                    <div>{{ $mutasis->links() }}</div>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
