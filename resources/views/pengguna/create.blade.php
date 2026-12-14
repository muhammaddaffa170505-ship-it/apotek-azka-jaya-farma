@extends('layouts.app')

@section('title', 'Tambah Pengguna Baru')
@section('page_title', 'Tambah Pengguna')
@section('page_subtitle', 'Pendaftaran akun baru untuk pemilik atau staf admin/kasir')

@section('content')
<div class="container-fluid px-0" style="max-width: 820px;">
    <div class="mb-3">
        <a href="{{ route('pengguna.index') }}" class="btn btn-azka-secondary btn-sm">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Pengguna</span>
        </a>
    </div>

    <div class="azka-card">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-person-plus"></i>
                </div>
                <div>
                    <h6>Formulir Tambah Pengguna Baru</h6>
                    <div class="small text-muted">Isi data akun secara lengkap untuk memberikan akses ke dalam sistem apotek.</div>
                </div>
            </div>
        </div>

        <form action="{{ route('pengguna.store') }}" method="POST" class="p-4">
            @csrf

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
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

                <div class="col-12 col-md-6">
                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">@</span>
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
                    <div class="form-text small">Gunakan huruf kecil, angka, atau underscore tanpa spasi.</div>
                    @error('username')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="email" class="form-label">Alamat Email <span class="text-danger">*</span></label>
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

                <div class="col-12 col-md-6">
                    <label for="phone" class="form-label">Nomor Telepon / WhatsApp</label>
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

                <div class="col-12 col-md-6">
                    <label for="password" class="form-label">Kata Sandi Awal <span class="text-danger">*</span></label>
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

                <div class="col-12 col-md-6">
                    <label for="role" class="form-label">Role / Hak Akses <span class="text-danger">*</span></label>
                    <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                        <option value="">-- Pilih Role Pengguna --</option>
                        <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Admin / Kasir (Operasional Apotek)</option>
                        <option value="pemilik" {{ old('role') === 'pemilik' ? 'selected' : '' }}>Pemilik (Pengawasan &amp; Hak Penuh)</option>
                    </select>
                    @error('role')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 pt-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold small" for="is_active">
                            Aktifkan Akun Pengguna Ini
                        </label>
                        <div class="text-muted small">Jika dinonaktifkan, pengguna tidak dapat masuk ke sistem.</div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('pengguna.index') }}" class="btn btn-azka-secondary px-4">Batal</a>
                <button type="submit" class="btn btn-azka-primary px-4">
                    <i class="bi bi-check2-circle"></i>
                    <span>Simpan Pengguna</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
