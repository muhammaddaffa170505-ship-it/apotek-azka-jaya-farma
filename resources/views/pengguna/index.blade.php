@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')
@section('page_subtitle', 'Kelola akun pemilik dan staf admin/kasir serta hak akses sistem')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div>
            <h2 class="azka-page-header-title">Daftar Akun Pengguna</h2>
            <p class="azka-page-header-desc">Kelola akun staf kasir dan pemilik yang memiliki hak akses ke sistem.</p>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('pengguna.create') }}" class="btn btn-azka-primary">
                <i class="bi bi-person-plus"></i>
                <span>Tambah Pengguna Baru</span>
            </a>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="azka-filter-card">
        <form method="GET" action="{{ route('pengguna.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="search_user" class="form-label">Pencarian Pengguna</label>
                <div class="input-group">
                    <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                    <input
                        type="text"
                        id="search_user"
                        name="search"
                        class="form-control border-start-0"
                        placeholder="Cari nama, username, email..."
                        value="{{ request('search') }}"
                    >
                </div>
            </div>
            <div class="col-6 col-md-3">
                <label for="filter_role" class="form-label">Role Akses</label>
                <select id="filter_role" name="role" class="form-select">
                    <option value="">Semua Role</option>
                    <option value="pemilik" {{ request('role') === 'pemilik' ? 'selected' : '' }}>Pemilik</option>
                    <option value="kasir" {{ request('role') === 'kasir' ? 'selected' : '' }}>Admin / Kasir</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter_status_user" class="form-label">Status</label>
                <select id="filter_status_user" name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-azka-primary w-100">
                    <i class="bi bi-funnel"></i>
                    <span>Filter</span>
                </button>
                @if(request()->hasAny(['search', 'role', 'status']))
                    <a href="{{ route('pengguna.index') }}" class="btn btn-azka-secondary px-2" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Pengguna -->
    <div class="azka-card">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-people"></i>
                </div>
                <h6>Akun Terdaftar</h6>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $users->total() }} Pengguna</span>
        </div>

        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Nama &amp; Username</th>
                        <th>Kontak &amp; Email</th>
                        <th>Role Akses</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 110px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $u)
                        <tr>
                            <td class="text-muted tabular-nums">{{ $users->firstItem() + $index }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="azka-avatar-circle" style="width: 36px; height: 36px; font-size: 0.9rem;">
                                        {{ strtoupper(substr($u->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">{{ $u->name }}</div>
                                        <span class="azka-code-pill mt-1">{{ '@' . $u->username }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small text-dark"><i class="bi bi-envelope text-muted me-1"></i> {{ $u->email }}</div>
                                @if($u->phone)
                                    <div class="small text-muted tabular-nums"><i class="bi bi-telephone text-muted me-1"></i> {{ $u->phone }}</div>
                                @endif
                            </td>
                            <td>
                                @if($u->role === 'pemilik')
                                    <span class="azka-badge badge-role-pemilik">
                                        <i class="bi bi-shield-shaded"></i>
                                        <span>Pemilik</span>
                                    </span>
                                @else
                                    <span class="azka-badge badge-role-kasir">
                                        <i class="bi bi-person-badge"></i>
                                        <span>Admin / Kasir</span>
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($u->is_active)
                                    <span class="azka-badge azka-badge-success">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="azka-badge azka-badge-danger">
                                        <i class="bi bi-x-circle-fill"></i>
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('pengguna.edit', $u->id) }}" class="btn-azka-icon icon-edit" title="Ubah Pengguna">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    @if(auth()->id() !== $u->id)
                                        <button
                                            type="button"
                                            class="btn-azka-icon icon-delete"
                                            title="Hapus / Nonaktifkan"
                                            onclick="openConfirmDelete('{{ route('pengguna.destroy', $u->id) }}', 'Apakah Anda yakin ingin menghapus atau menonaktifkan pengguna {{ addslashes($u->name) }}?')"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="azka-empty-state">
                                    <div class="azka-empty-state-icon"><i class="bi bi-people"></i></div>
                                    <div class="azka-empty-state-title">Data Pengguna Tidak Ditemukan</div>
                                    <p class="azka-empty-state-desc">Tidak ada data pengguna yang sesuai dengan filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="azka-pagination-bar">
                <div class="small text-muted tabular-nums">
                    Menampilkan <strong>{{ $users->firstItem() }}</strong> sampai <strong>{{ $users->lastItem() }}</strong> dari <strong>{{ $users->total() }}</strong> pengguna
                </div>
                <div>
                    {{ $users->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
