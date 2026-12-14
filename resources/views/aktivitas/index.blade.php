@extends('layouts.app')

@section('title', 'Riwayat Aktivitas & Audit Trail')
@section('page_title', 'Audit Trail & Aktivitas Sistem')
@section('page_subtitle', 'Rekam jejak operasi sistem, manipulasi data, dan keamanan autentikasi')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h2 class="azka-page-header-title mb-0">Riwayat Aktivitas &amp; Audit Trail</h2>
                <span class="azka-badge azka-badge-warning">
                    <i class="bi bi-shield-lock"></i>
                    <span>Khusus Pemilik</span>
                </span>
            </div>
            <p class="azka-page-header-desc mt-1">Menampilkan riwayat operasi sistem, perubahan persediaan, transaksi, dan aktivitas login pengguna.</p>
        </div>
    </div>

    <!-- Ringkasan Audit Trail -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Total Log Audit</div>
                    <div class="stat-value">{{ number_format($totalLogs) }}</div>
                    <div class="stat-desc">Seluruh catatan aktivitas terekam</div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-shield-check"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Aktivitas Hari Ini</div>
                    <div class="stat-value text-azka">{{ number_format($todayLogs) }}</div>
                    <div class="stat-desc">Log tercatat pada tanggal hari ini</div>
                </div>
                <div class="stat-icon-box stat-info">
                    <i class="bi bi-calendar-event"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Cakupan Modul</div>
                    <div class="stat-value">{{ $modulList->count() }} Modul</div>
                    <div class="stat-desc">Area operasional yang diaudit</div>
                </div>
                <div class="stat-icon-box stat-neutral">
                    <i class="bi bi-layers"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Pencarian Log -->
    <div class="azka-filter-card">
        <form action="{{ route('aktivitas.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label for="audit_q" class="form-label">Cari Kata Kunci</label>
                <div class="input-group">
                    <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" id="audit_q" name="q" class="form-control border-start-0" placeholder="Aktivitas, deskripsi, IP..." value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label for="audit_user" class="form-label">Pengguna</label>
                <select id="audit_user" name="user_id" class="form-select">
                    <option value="">-- Semua Pengguna --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ ucfirst($u->role) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="audit_modul" class="form-label">Modul</label>
                <select id="audit_modul" name="modul" class="form-select">
                    <option value="">-- Semua Modul --</option>
                    @foreach($modulList as $m)
                        <option value="{{ $m }}" {{ request('modul') == $m ? 'selected' : '' }}>
                            {{ $m }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="audit_dari" class="form-label">Dari Tanggal</label>
                <input type="date" id="audit_dari" name="tanggal_dari" class="form-control" value="{{ request('tanggal_dari') }}">
            </div>
            <div class="col-6 col-md-2">
                <label for="audit_sampai" class="form-label">Sampai Tanggal</label>
                <input type="date" id="audit_sampai" name="tanggal_sampai" class="form-control" value="{{ request('tanggal_sampai') }}">
            </div>
            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-azka-primary w-100" title="Terapkan Filter">
                    <i class="bi bi-funnel"></i>
                </button>
                @if(request()->hasAny(['q', 'user_id', 'modul', 'tanggal_dari', 'tanggal_sampai']))
                    <a href="{{ route('aktivitas.index') }}" class="btn btn-azka-secondary px-2" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Log Aktivitas -->
    <div class="azka-card">
        <div class="azka-panel-header flex-wrap">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <h6>Daftar Rekam Jejak Aktivitas</h6>
                    <div class="small text-muted">Menampilkan riwayat operasi sistem, manipulasi data, dan keamanan login</div>
                </div>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">
                Menampilkan {{ $logs->firstItem() ?? 0 }} - {{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} log
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 155px;">Waktu &amp; Tanggal</th>
                        <th style="width: 165px;">Pengguna</th>
                        <th style="width: 115px;">Modul</th>
                        <th style="width: 175px;">Aktivitas</th>
                        <th>Deskripsi Detail</th>
                        <th style="width: 125px;">IP Address</th>
                        <th style="width: 70px;" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $badgeClass = match(strtolower($log->modul)) {
                                'penjualan' => 'azka-badge-success',
                                'pembelian' => 'azka-badge-info',
                                'keuangan' => 'azka-badge-warning',
                                'obat', 'kategori' => 'azka-badge-info',
                                'stok' => 'azka-badge-warning',
                                'user', 'pengguna' => 'azka-badge-danger',
                                default => 'azka-badge-neutral'
                            };
                        @endphp
                        <tr>
                            <td class="tabular-nums">
                                <div class="fw-semibold text-dark">{{ $log->created_at->format('d/m/Y') }}</div>
                                <small class="text-muted font-monospace"><i class="bi bi-clock me-1"></i>{{ $log->created_at->format('H:i:s') }}</small>
                            </td>
                            <td>
                                @if($log->user)
                                    <div class="fw-semibold text-dark">{{ $log->user->name }}</div>
                                    <span class="azka-badge {{ $log->user->role === 'pemilik' ? 'badge-role-pemilik' : 'badge-role-kasir' }} mt-1" style="font-size: 0.66rem;">
                                        {{ ucfirst($log->user->role) }}
                                    </span>
                                @else
                                    <span class="text-muted fst-italic small">Sistem / Terhapus</span>
                                @endif
                            </td>
                            <td>
                                <span class="azka-badge {{ $badgeClass }}">
                                    {{ $log->modul }}
                                </span>
                            </td>
                            <td class="fw-semibold text-dark">
                                {{ $log->aktivitas }}
                            </td>
                            <td class="text-muted small">
                                {{ $log->deskripsi }}
                            </td>
                            <td>
                                <span class="azka-code-pill">{{ $log->ip_address ?: '-' }}</span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn-azka-icon icon-view" data-bs-toggle="modal" data-bs-target="#detailLogModal{{ $log->id }}" title="Lihat Detail Log">
                                    <i class="bi bi-info-circle"></i>
                                </button>

                                <!-- Modal Detail Log -->
                                <div class="modal fade text-start" id="detailLogModal{{ $log->id }}" tabindex="-1" aria-labelledby="modalLabel{{ $log->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title d-flex align-items-center gap-2" id="modalLabel{{ $log->id }}">
                                                    <i class="bi bi-shield-check text-azka"></i>
                                                    <span>Detail Log Audit #{{ $log->id }}</span>
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                            </div>
                                            <div class="modal-body">
                                                <table class="table table-sm table-borderless mb-0 small">
                                                    <tr>
                                                        <td class="text-muted" style="width: 130px;">Waktu Kejadian</td>
                                                        <td class="fw-semibold text-dark tabular-nums">{{ $log->created_at->format('d F Y, H:i:s') }} ({{ $log->created_at->diffForHumans() }})</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Pengguna</td>
                                                        <td>
                                                            @if($log->user)
                                                                <strong>{{ $log->user->name }}</strong> ({{ $log->user->username }}) &bull;
                                                                <span class="azka-badge {{ $log->user->role === 'pemilik' ? 'badge-role-pemilik' : 'badge-role-kasir' }}">{{ ucfirst($log->user->role) }}</span>
                                                            @else
                                                                <span class="text-muted fst-italic">Sistem Otomatis</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Modul</td>
                                                        <td><span class="azka-badge {{ $badgeClass }}">{{ $log->modul }}</span></td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Aktivitas</td>
                                                        <td class="fw-semibold text-dark">{{ $log->aktivitas }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Deskripsi</td>
                                                        <td class="text-body">{{ $log->deskripsi }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">IP Address</td>
                                                        <td><span class="azka-code-pill">{{ $log->ip_address ?: '-' }}</span></td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">User Agent</td>
                                                        <td><small class="text-muted font-monospace text-break">{{ $log->user_agent ?: '-' }}</small></td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-azka-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="azka-empty-state">
                                    <div class="azka-empty-state-icon"><i class="bi bi-inbox"></i></div>
                                    <div class="azka-empty-state-title">Belum Ada Log Aktivitas</div>
                                    <p class="azka-empty-state-desc">Tidak ada rekam jejak aktivitas yang sesuai dengan kriteria filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="azka-pagination-bar">
                <div class="small text-muted tabular-nums">
                    Menampilkan <strong>{{ $logs->firstItem() }}</strong> sampai <strong>{{ $logs->lastItem() }}</strong> dari <strong>{{ $logs->total() }}</strong> log
                </div>
                <div>
                    {{ $logs->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
