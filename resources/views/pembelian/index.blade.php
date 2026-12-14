@extends('layouts.app')

@section('title', 'Penerimaan Obat')
@section('page_title', 'Penerimaan Obat')
@section('page_subtitle', 'Pencatatan faktur barang masuk dari pemasok (PBF), nomor batch, dan tanggal kedaluwarsa')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div>
            <h2 class="azka-page-header-title">Penerimaan Obat dari Pemasok</h2>
            <p class="azka-page-header-desc">Catat obat masuk berdasarkan faktur pemasok beserta nomor batch dan tanggal kedaluwarsa. Stok obat otomatis bertambah.</p>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('pemasok.index') }}" class="btn btn-azka-secondary">
                <i class="bi bi-truck text-azka"></i>
                <span>Kelola Pemasok</span>
            </a>
            <a href="{{ route('penerimaan.create') }}" class="btn btn-azka-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Catat Penerimaan Obat</span>
            </a>
        </div>
    </div>

    <!-- Metrik Ringkasan Pembelian -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Faktur Penerimaan Obat</div>
                    <div class="stat-value">{{ number_format($totalFaktur) }}</div>
                    <div class="stat-desc">Seluruh transaksi pengadaan</div>
                </div>
                <div class="stat-icon-box stat-info">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Total Nilai Pembelian</div>
                    <div class="stat-value stat-value-money text-azka">Rp {{ number_format($totalBiayaBeli, 0, ',', '.') }}</div>
                    <div class="stat-desc">Akumulasi belanja obat apotek</div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100 {{ $countHutang > 0 ? 'azka-kpi-accent-danger' : '' }}">
                <div>
                    <div class="stat-title">Hutang Belum Lunas</div>
                    <div class="stat-value stat-value-money" style="color: {{ $countHutang > 0 ? 'var(--danger-text)' : 'var(--text-heading)' }};">Rp {{ number_format($totalHutang, 0, ',', '.') }}</div>
                    <div class="stat-desc">{{ $countHutang }} faktur tempo belum lunas</div>
                </div>
                <div class="stat-icon-box stat-danger">
                    <i class="bi bi-exclamation-octagon"></i>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Faktur Lunas</div>
                    <div class="stat-value text-azka">{{ number_format($totalFaktur - $countHutang) }}</div>
                    <div class="stat-desc">Pembayaran tunai / transfer</div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-check2-all"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Peringatan Jatuh Tempo Utang Pemasok -->
    @if(isset($hutangJatuhTempo) && $hutangJatuhTempo->count() > 0)
        @php
            $jumlahTerlambat = $hutangJatuhTempo->filter(fn($h) => ($h->sisaHariJatuhTempo() ?? 0) < 0)->count();
            $jumlahHariIni = $hutangJatuhTempo->filter(fn($h) => $h->sisaHariJatuhTempo() === 0)->count();
            $jumlahMendekati = $hutangJatuhTempo->filter(fn($h) => ($h->sisaHariJatuhTempo() ?? 0) > 0)->count();
        @endphp
        <div class="azka-alert {{ ($jumlahTerlambat > 0 || $jumlahHariIni > 0) ? 'azka-alert-danger' : 'azka-alert-warning' }} mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-2">
                <div class="fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-bell-fill"></i>
                    <span>Pengingat Jatuh Tempo Pembayaran Faktur ({{ $hutangJatuhTempo->count() }} Faktur)</span>
                </div>
                <small class="fw-semibold">
                    Batas pengingat: H-{{ $dueReminderDays }} sebelum jatuh tempo
                </small>
            </div>
            <div class="small mb-2 d-flex flex-wrap gap-1">
                @if($jumlahTerlambat > 0)
                    <span class="badge bg-danger">{{ $jumlahTerlambat }} Melewati Jatuh Tempo</span>
                @endif
                @if($jumlahHariIni > 0)
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $jumlahHariIni }} Jatuh Tempo Hari Ini</span>
                @endif
                @if($jumlahMendekati > 0)
                    <span class="badge bg-warning text-dark">{{ $jumlahMendekati }} Mendekati Jatuh Tempo (&le; {{ $dueReminderDays }} Hari)</span>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                @foreach($hutangJatuhTempo->take(4) as $ht)
                    @php $st = $ht->statusJatuhTempo(); @endphp
                    <a href="{{ route('penerimaan.show', $ht->id) }}" class="badge text-decoration-none {{ $st['badge_class'] ?? 'bg-secondary' }} py-1 px-2">
                        #{{ $ht->nomor_faktur }} ({{ $ht->pemasok->nama_pemasok ?? '-' }}) &bull; {{ $st['label'] ?? '' }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Filter & Pencarian Faktur -->
    <div class="azka-filter-card">
        <form method="GET" action="{{ route('penerimaan.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label for="search_faktur" class="form-label">Cari No. Faktur</label>
                <div class="input-group">
                    <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                    <input
                        type="text"
                        id="search_faktur"
                        name="search"
                        class="form-control border-start-0"
                        placeholder="Contoh: FB-2026..."
                        value="{{ request('search') }}"
                    >
                </div>
            </div>
            <div class="col-12 col-md-3">
                <label for="filter_pemasok" class="form-label">Pemasok / PBF</label>
                <select id="filter_pemasok" name="pemasok_id" class="form-select">
                    <option value="">-- Semua Pemasok --</option>
                    @foreach($pemasoks as $p)
                        <option value="{{ $p->id }}" {{ request('pemasok_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->nama_pemasok }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter_status_bayar" class="form-label">Status Bayar</label>
                <select id="filter_status_bayar" name="status_pembayaran" class="form-select">
                    <option value="">-- Semua --</option>
                    <option value="lunas" {{ request('status_pembayaran') === 'lunas' ? 'selected' : '' }}>Lunas</option>
                    <option value="belum_lunas" {{ request('status_pembayaran') === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas (Hutang)</option>
                    <option value="mendekati_tempo" {{ request('status_pembayaran') === 'mendekati_tempo' ? 'selected' : '' }}>Mendekati Jatuh Tempo</option>
                    <option value="terlambat" {{ request('status_pembayaran') === 'terlambat' ? 'selected' : '' }}>Melewati Jatuh Tempo</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter_dari_tgl" class="form-label">Dari Tanggal</label>
                <input type="date" id="filter_dari_tgl" name="dari_tanggal" class="form-control" value="{{ request('dari_tanggal') }}">
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-azka-primary w-100" title="Terapkan Filter">
                    <i class="bi bi-funnel"></i>
                    <span>Cari</span>
                </button>
                @if(request()->hasAny(['search', 'pemasok_id', 'status_pembayaran', 'dari_tanggal']))
                    <a href="{{ route('penerimaan.index') }}" class="btn btn-azka-secondary px-2" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Faktur Pembelian -->
    <div class="azka-card">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-receipt"></i>
                </div>
                <h6>Daftar Faktur Penerimaan</h6>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $pembelians->total() }} Faktur</span>
        </div>

        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 155px;">No. Faktur</th>
                        <th style="width: 145px;">Waktu Transaksi</th>
                        <th>Pemasok / PBF</th>
                        <th class="text-center">Rincian Item</th>
                        <th class="text-end">Total Biaya</th>
                        <th class="text-center">Status Bayar</th>
                        <th>Metode</th>
                        <th>Petugas</th>
                        <th class="text-end" style="width: 105px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pembelians as $pembelian)
                        <tr>
                            <td>
                                <a href="{{ route('penerimaan.show', $pembelian->id) }}" class="fw-bold font-monospace text-dark text-decoration-none">
                                    {{ $pembelian->nomor_faktur }}
                                </a>
                            </td>
                            <td class="tabular-nums">
                                <div class="fw-semibold text-dark">{{ $pembelian->tanggal_pembelian->format('d/m/Y') }}</div>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i>{{ $pembelian->created_at->format('H:i') }} WIB</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $pembelian->pemasok->nama_pemasok ?? '-' }}</div>
                                @if($pembelian->pemasok && $pembelian->pemasok->telepon)
                                    <small class="text-muted tabular-nums">{{ $pembelian->pemasok->telepon }}</small>
                                @endif
                            </td>
                            <td class="text-center tabular-nums">
                                <span class="azka-badge azka-badge-neutral">
                                    {{ $pembelian->details->count() }} Jenis Obat
                                </span>
                                <div class="small text-muted mt-1">{{ $pembelian->details->sum('jumlah') }} unit total</div>
                            </td>
                            <td class="text-end fw-bold text-dark tabular-nums">
                                Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                @if($pembelian->status_pembayaran === 'lunas')
                                    <span class="azka-badge azka-badge-success">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>Lunas</span>
                                    </span>
                                @else
                                    @php $statusTempo = $pembelian->statusJatuhTempo(); @endphp
                                    <span class="azka-badge azka-badge-danger">
                                        <i class="bi bi-clock-history"></i>
                                        <span>Belum Lunas</span>
                                    </span>
                                    @if($statusTempo)
                                        <div class="mt-1">
                                            <span class="badge {{ $statusTempo['badge_class'] }}" style="font-size: 0.68rem;">
                                                <i class="bi {{ $statusTempo['icon'] }} me-1"></i>{{ $statusTempo['label'] }}
                                            </span>
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td>
                                @if($pembelian->metode_pembayaran)
                                    <span class="azka-badge azka-badge-neutral text-uppercase">
                                        {{ $pembelian->metode_pembayaran }}
                                    </span>
                                @else
                                    <span class="text-muted small">- (Tempo)</span>
                                @endif
                            </td>
                            <td class="small fw-semibold text-dark">
                                {{ $pembelian->user->name ?? '-' }}
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('penerimaan.show', $pembelian->id) }}" class="btn-azka-icon icon-view" title="Lihat Rincian Penerimaan">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('penerimaan.cetak', $pembelian->id) }}" class="btn-azka-icon" target="_blank" title="Cetak Bukti Penerimaan">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="azka-empty-state">
                                    <div class="azka-empty-state-icon"><i class="bi bi-receipt"></i></div>
                                    <div class="azka-empty-state-title">Belum Ada Faktur Penerimaan</div>
                                    <p class="azka-empty-state-desc">Belum ada transaksi faktur pembelian yang tercatat sesuai filter saat ini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pembelians->hasPages())
            <div class="azka-pagination-bar">
                <div class="small text-muted tabular-nums">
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
