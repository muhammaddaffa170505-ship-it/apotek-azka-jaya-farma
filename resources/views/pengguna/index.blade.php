@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Daftar Akun Pengguna</h5>
            <p class="text-muted small mb-0">Kelola akun staf kasir dan pemilik yang memiliki hak akses ke sistem.</p>
        </div>
        <div>
            <a href="{{ route('pengguna.create') }}" class="btn btn-azka-primary shadow-sm">
                <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna Baru
            </a>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('pengguna.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control border-start-0" 
                            placeholder="Cari nama, username, email..." 
                            value="{{ request('search') }}"
                        >
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select name="role" class="form-select">
                        <option value="">Semua Role</option>
                        <option value="pemilik" {{ request('role') === 'pemilik' ? 'selected' : '' }}>Pemilik</option>
                        <option value="kasir" {{ request('role') === 'kasir' ? 'selected' : '' }}>Admin / Kasir</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'role', 'status']))
                        <a href="{{ route('pengguna.index') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Pengguna -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Nama & Username</th>
                        <th>Kontak & Email</th>
                        <th>Role Akses</th>
                        <th class="text-center">Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $u)
                        <tr>
                            <td class="text-muted">{{ $users->firstItem() + $index }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center me-3" style="width: 38px; height: 38px; font-size: 0.95rem;">
                                        {{ strtoupper(substr($u->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">{{ $u->name }}</div>
                                        <small class="text-muted"><code>{{ '@' . $u->username }}</code></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div><i class="bi bi-envelope text-muted me-1"></i> {{ $u->email }}</div>
                                @if($u->phone)
                                    <small class="text-muted"><i class="bi bi-telephone text-muted me-1"></i> {{ $u->phone }}</small>
                                @endif
                            </td>
                            <td>
                                @if($u->role === 'pemilik')
                                    <span class="badge badge-role badge-role-pemilik">
                                        <i class="bi bi-shield-shaded me-1"></i> Pemilik
                                    </span>
                                @else
                                    <span class="badge badge-role badge-role-kasir">
                                        <i class="bi bi-person-badge me-1"></i> Admin / Kasir
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($u->is_active)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        <i class="bi bi-check-circle-fill me-1"></i> Aktif
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                        <i class="bi bi-x-circle-fill me-1"></i> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('pengguna.edit', $u->id) }}" class="btn btn-light border text-primary" title="Ubah Pengguna">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    @if(auth()->id() !== $u->id)
                                        <button 
                                            type="button" 
                                            class="btn btn-light border text-danger" 
                                            title="Hapus / Nonaktifkan"
                                            onclick="openConfirmDelete('{{ route('pengguna.destroy', $u->id) }}', 'Apakah Anda yakin ingin menghapus atau menonaktifkan pengguna {{ $u->name }}?')"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-people text-muted fs-2 d-block mb-2"></i>
                                Tidak ada data pengguna yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($users->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Menampilkan {{ $users->firstItem() }} sampai {{ $users->lastItem() }} dari {{ $users->total() }} pengguna
                </div>
                <div>
                    {{ $users->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
