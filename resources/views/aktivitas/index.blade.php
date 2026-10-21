@extends('layouts.app')

@section('title', 'Riwayat Aktivitas & Audit Trail')
@section('page_title', 'Audit Trail & Aktivitas Sistem')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="azka-card p-3 border-start border-primary border-4">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
                    <i class="bi bi-shield-check fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Total Log Audit</div>
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($totalLogs) }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="azka-card p-3 border-start border-success border-4">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
                    <i class="bi bi-calendar-event fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Aktivitas Hari Ini</div>
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($todayLogs) }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="azka-card p-3 border-start border-info border-4">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-info bg-opacity-10 p-3 text-info me-3">
                    <i class="bi bi-layers fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Cakupan Modul</div>
                    <h3 class="fw-bold mb-0 text-dark">{{ $modulList->count() }} Modul</h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Pencarian Log -->
<div class="azka-card p-3 mb-4">
    <form action="{{ route('aktivitas.index') }}" method="GET">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold text-muted mb-1">Cari Kata Kunci</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Aktivitas, deskripsi, IP..." value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Pengguna</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">-- Semua Pengguna --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ ucfirst($u->role) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Modul</label>
                <select name="modul" class="form-select form-select-sm">
                    <option value="">-- Semua Modul --</option>
                    @foreach($modulList as $m)
                        <option value="{{ $m }}" {{ request('modul') == $m ? 'selected' : '' }}>
                            {{ $m }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
                <input type="date" name="tanggal_dari" class="form-control form-control-sm" value="{{ request('tanggal_dari') }}">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
                <input type="date" name="tanggal_sampai" class="form-control form-control-sm" value="{{ request('tanggal_sampai') }}">
            </div>
            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100" title="Terapkan Filter">
                    <i class="bi bi-funnel-fill"></i>
                </button>
                <a href="{{ route('aktivitas.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Tabel Log Aktivitas -->
<div class="azka-card">
    <div class="azka-card-header d-flex justify-content-between align-items-center">
        <div>
            <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-primary"></i>Daftar Rekam Jejak Aktivitas</h6>
            <span class="text-muted small">Menampilkan riwayat operasi sistem, manipulasi data, dan keamanan login</span>
        </div>
        <span class="badge bg-light text-dark border">
            Menampilkan {{ $logs->firstItem() ?? 0 }} - {{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} log
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 170px;">Waktu & Tanggal</th>
                    <th style="width: 160px;">Pengguna</th>
                    <th style="width: 120px;">Modul</th>
                    <th style="width: 180px;">Aktivitas</th>
                    <th>Deskripsi Detail</th>
                    <th style="width: 130px;">IP Address</th>
                    <th style="width: 70px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $badgeColor = match(strtolower($log->modul)) {
                            'auth' => 'bg-secondary',
                            'penjualan' => 'bg-success',
                            'pembelian' => 'bg-primary',
                            'keuangan' => 'bg-warning text-dark',
                            'obat' => 'bg-info text-dark',
                            'kategori' => 'bg-info text-dark',
                            'stok' => 'bg-purple text-white',
                            'pemasok' => 'bg-dark',
                            'user', 'pengguna' => 'bg-danger',
                            default => 'bg-secondary'
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">{{ $log->created_at->format('d/m/Y') }}</div>
                            <small class="text-muted font-monospace"><i class="bi bi-clock me-1"></i>{{ $log->created_at->format('H:i:s') }}</small>
                        </td>
                        <td>
                            @if($log->user)
                                <div class="fw-bold text-dark">{{ $log->user->name }}</div>
                                <span class="badge {{ $log->user->role === 'pemilik' ? 'bg-primary' : 'bg-info text-dark' }} py-0 px-2" style="font-size: 0.72rem;">
                                    {{ ucfirst($log->user->role) }}
                                </span>
                            @else
                                <span class="text-muted fst-italic">Sistem / Terhapus</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $badgeColor }} px-2 py-1">
                                {{ $log->modul }}
                            </span>
                        </td>
                        <td class="fw-semibold text-dark">
                            {{ $log->aktivitas }}
                        </td>
                        <td class="text-secondary small">
                            {{ $log->deskripsi }}
                        </td>
                        <td>
                            <code class="text-muted small">{{ $log->ip_address ?: '-' }}</code>
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#detailLogModal{{ $log->id }}" title="Lihat Detail Log">
                                <i class="bi bi-info-circle"></i>
                            </button>

                            <!-- Modal Detail Log -->
                            <div class="modal fade text-start" id="detailLogModal{{ $log->id }}" tabindex="-1" aria-labelledby="modalLabel{{ $log->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fs-6 fw-bold" id="modalLabel{{ $log->id }}">
                                                <i class="bi bi-shield-check text-primary me-2"></i>Detail Log Audit #{{ $log->id }}
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <table class="table table-sm table-borderless mb-0">
                                                <tr>
                                                    <td class="text-muted" style="width: 130px;">Waktu Kejadian:</td>
                                                    <td class="fw-bold">{{ $log->created_at->format('d F Y, H:i:s') }} ({{ $log->created_at->diffForHumans() }})</td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted">Pengguna:</td>
                                                    <td>
                                                        @if($log->user)
                                                            <strong>{{ $log->user->name }}</strong> ({{ $log->user->username }}) - <span class="badge bg-secondary">{{ ucfirst($log->user->role) }}</span>
                                                        @else
                                                            <span class="text-muted fst-italic">Sistem Otomatis</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted">Modul:</td>
                                                    <td><span class="badge {{ $badgeColor }}">{{ $log->modul }}</span></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted">Aktivitas:</td>
                                                    <td class="fw-semibold text-dark">{{ $log->aktivitas }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted">Deskripsi:</td>
                                                    <td>{{ $log->deskripsi }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted">IP Address:</td>
                                                    <td><code>{{ $log->ip_address ?: '-' }}</code></td>
                                                </tr>
                                                <tr>
                                                    <td class="text-muted">User Agent:</td>
                                                    <td><small class="text-muted font-monospace text-break">{{ $log->user_agent ?: '-' }}</small></td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="modal-footer py-2">
                                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                            Tidak ada rekam jejak aktivitas yang sesuai dengan kriteria filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="p-3 border-top d-flex justify-content-end">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
