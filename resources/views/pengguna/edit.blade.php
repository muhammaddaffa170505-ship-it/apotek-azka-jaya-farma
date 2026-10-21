@extends('layouts.app')

@section('title', 'Ubah Pengguna')
@section('page_title', 'Ubah Pengguna')

@section('content')
<div class="container-fluid px-0" style="max-width: 800px;">
    <!-- Breadcrumb & Back button -->
    <div class="mb-3">
        <a href="{{ route('pengguna.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pengguna
        </a>
    </div>

    <div class="card-azka">
        <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-1 text-dark">Ubah Data Pengguna</h5>
                <p class="text-muted small mb-0">Perbarui rincian akun, hak akses role, atau status keaktifan pengguna.</p>
            </div>
            <div>
                <span class="badge {{ $user->role === 'pemilik' ? 'badge-role-pemilik' : 'badge-role-kasir' }}">
                    {{ ucfirst($user->role) }}
                </span>
            </div>
        </div>

        <form action="{{ route('pengguna.update', $user->id) }}" method="POST" class="p-4">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <!-- Nama Lengkap -->
                <div class="col-12 col-md-6">
                    <label for="name" class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input 
                        type="text" 
                        class="form-control @error('name') is-invalid @enderror" 
                        id="name" 
                        name="name" 
                        value="{{ old('name', $user->name) }}" 
                        required
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Username -->
                <div class="col-12 col-md-6">
                    <label for="username" class="form-label fw-semibold small">Username <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted">@</span>
                        <input 
                            type="text" 
                            class="form-control @error('username') is-invalid @enderror" 
                            id="username" 
                            name="username" 
                            value="{{ old('username', $user->username) }}" 
                            required
                        >
                    </div>
                    @error('username')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Email -->
                <div class="col-12 col-md-6">
                    <label for="email" class="form-label fw-semibold small">Alamat Email <span class="text-danger">*</span></label>
                    <input 
                        type="email" 
                        class="form-control @error('email') is-invalid @enderror" 
                        id="email" 
                        name="email" 
                        value="{{ old('email', $user->email) }}" 
                        required
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Nomor Telepon -->
                <div class="col-12 col-md-6">
                    <label for="phone" class="form-label fw-semibold small">Nomor Telepon / WhatsApp</label>
                    <input 
                        type="text" 
                        class="form-control @error('phone') is-invalid @enderror" 
                        id="phone" 
                        name="phone" 
                        value="{{ old('phone', $user->phone) }}"
                    >
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Kata Sandi Opsional -->
                <div class="col-12 col-md-6">
                    <label for="password" class="form-label fw-semibold small">
                        Ubah Kata Sandi <small class="text-muted fw-normal">(Kosongkan jika tidak ingin mengubah)</small>
                    </label>
                    <input 
                        type="password" 
                        class="form-control @error('password') is-invalid @enderror" 
                        id="password" 
                        name="password" 
                        placeholder="Minimal 6 karakter"
                    >
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Role Hak Akses -->
                <div class="col-12 col-md-6">
                    <label for="role" class="form-label fw-semibold small">Role / Hak Akses <span class="text-danger">*</span></label>
                    <select 
                        class="form-select @error('role') is-invalid @enderror" 
                        id="role" 
                        name="role" 
                        required 
                        {{ auth()->id() === $user->id ? 'disabled' : '' }}
                    >
                        <option value="kasir" {{ old('role', $user->role) === 'kasir' ? 'selected' : '' }}>Admin / Kasir (Operasional Apotek)</option>
                        <option value="pemilik" {{ old('role', $user->role) === 'pemilik' ? 'selected' : '' }}>Pemilik (Pengawasan & Hak Penuh)</option>
                    </select>
                    @if(auth()->id() === $user->id)
                        <input type="hidden" name="role" value="{{ $user->role }}">
                        <small class="text-muted" style="font-size: 0.75rem;">Anda tidak dapat mengubah role akun Anda sendiri.</small>
                    @endif
                    @error('role')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Status Aktif -->
                <div class="col-12 mt-4">
                    <div class="form-check form-switch">
                        <input 
                            class="form-check-input" 
                            type="checkbox" 
                            role="switch" 
                            id="is_active" 
                            name="is_active" 
                            value="1" 
                            {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                            {{ auth()->id() === $user->id ? 'disabled' : '' }}
                        >
                        <label class="form-check-label fw-semibold small" for="is_active">
                            Akun Pengguna Berstatus Aktif
                        </label>
                        @if(auth()->id() === $user->id)
                            <input type="hidden" name="is_active" value="1">
                            <div class="text-muted small">Anda tidak dapat menonaktifkan akun Anda yang sedang aktif.</div>
                        @else
                            <div class="text-muted small">Jika dimatikan, pengguna tidak akan dapat login ke sistem.</div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('pengguna.index') }}" class="btn btn-light border px-4">Batal</a>
                <button type="submit" class="btn btn-azka-primary px-4">
                    <i class="bi bi-save me-1"></i> Perbarui Pengguna
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
