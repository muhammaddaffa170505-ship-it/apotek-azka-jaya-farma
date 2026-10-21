@extends('layouts.app')

@section('title', 'Tambah Pengguna Baru')
@section('page_title', 'Tambah Pengguna')

@section('content')
<div class="container-fluid px-0" style="max-width: 800px;">
    <!-- Breadcrumb & Back button -->
    <div class="mb-3">
        <a href="{{ route('pengguna.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pengguna
        </a>
    </div>

    <div class="card-azka">
        <div class="p-4 border-bottom">
            <h5 class="fw-bold mb-1 text-dark">Formulir Tambah Pengguna Baru</h5>
            <p class="text-muted small mb-0">Isi data akun secara lengkap untuk memberikan akses ke dalam sistem apotek.</p>
        </div>

        <form action="{{ route('pengguna.store') }}" method="POST" class="p-4">
            @csrf

            <div class="row g-3">
                <!-- Nama Lengkap -->
                <div class="col-12 col-md-6">
                    <label for="name" class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input 
                        type="text" 
                        class="form-control @error('name') is-invalid @enderror" 
                        id="name" 
                        name="name" 
                        value="{{ old('name') }}" 
                        placeholder="Contoh: Rian Anggara" 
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
                            value="{{ old('username') }}" 
                            placeholder="rian_kasir" 
                            required
                        >
                    </div>
                    <small class="text-muted" style="font-size: 0.75rem;">Gunakan huruf kecil, angka, atau underscore tanpa spasi.</small>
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
                        value="{{ old('email') }}" 
                        placeholder="rian@azka.com" 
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
                        value="{{ old('phone') }}" 
                        placeholder="Contoh: 08123456789"
                    >
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Kata Sandi -->
                <div class="col-12 col-md-6">
                    <label for="password" class="form-label fw-semibold small">Kata Sandi Awal <span class="text-danger">*</span></label>
                    <input 
                        type="password" 
                        class="form-control @error('password') is-invalid @enderror" 
                        id="password" 
                        name="password" 
                        placeholder="Minimal 6 karakter" 
                        required
                    >
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Role Hak Akses -->
                <div class="col-12 col-md-6">
                    <label for="role" class="form-label fw-semibold small">Role / Hak Akses <span class="text-danger">*</span></label>
                    <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                        <option value="">-- Pilih Role Pengguna --</option>
                        <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Admin / Kasir (Operasional Apotek)</option>
                        <option value="pemilik" {{ old('role') === 'pemilik' ? 'selected' : '' }}>Pemilik (Pengawasan & Hak Penuh)</option>
                    </select>
                    @error('role')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Status Aktif -->
                <div class="col-12 mt-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold small" for="is_active">
                            Aktifkan Akun Pengguna Ini
                        </label>
                        <div class="text-muted small">Jika dinonaktifkan, pengguna tidak dapat masuk ke sistem.</div>
                    </div>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('pengguna.index') }}" class="btn btn-light border px-4">Batal</a>
                <button type="submit" class="btn btn-azka-primary px-4">
                    <i class="bi bi-save me-1"></i> Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
