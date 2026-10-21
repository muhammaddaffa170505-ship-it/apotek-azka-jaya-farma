@extends('layouts.auth')

@section('title', 'Masuk ke Sistem')

@section('content')
<form method="POST" action="{{ route('login') }}" class="needs-validation">
    @csrf

    <!-- Input Username / Email -->
    <div class="mb-3">
        <label for="login" class="form-label fw-semibold small text-dark">Username atau Email</label>
        <div class="input-group">
            <span class="input-group-text bg-light text-muted border-end-0">
                <i class="bi bi-person-fill"></i>
            </span>
            <input 
                type="text" 
                class="form-control border-start-0 ps-0 @error('login') is-invalid @enderror" 
                id="login" 
                name="login" 
                value="{{ old('login') }}" 
                placeholder="Masukkan username atau email" 
                required 
                autofocus
            >
        </div>
        @error('login')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Input Password -->
    <div class="mb-3">
        <label for="password" class="form-label fw-semibold small text-dark">Kata Sandi</label>
        <div class="input-group">
            <span class="input-group-text bg-light text-muted border-end-0">
                <i class="bi bi-lock-fill"></i>
            </span>
            <input 
                type="password" 
                class="form-control border-start-0 border-end-0 ps-0 @error('password') is-invalid @enderror" 
                id="password" 
                name="password" 
                placeholder="Masukkan kata sandi" 
                required
            >
            <button class="btn btn-light border border-start-0 text-muted" type="button" id="togglePasswordBtn">
                <i class="bi bi-eye" id="togglePasswordIcon"></i>
            </button>
        </div>
        @error('password')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
    </div>

    <!-- Remember Me -->
    <div class="mb-4 d-flex justify-content-between align-items-center">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small text-muted" for="remember">
                Ingat saya di perangkat ini
            </label>
        </div>
    </div>

    <!-- Submit Button -->
    <div class="d-grid mb-3">
        <button type="submit" class="btn btn-azka-primary py-2 fw-bold">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
        </button>
    </div>

    <!-- Info Akun Bawaan untuk Pengujian -->
    <div class="mt-4 p-3 bg-light rounded-3 border">
        <div class="small fw-bold text-muted mb-2 d-flex align-items-center">
            <i class="bi bi-info-circle-fill text-success me-1"></i> Akun Bawaan Sistem:
        </div>
        <div class="d-flex flex-column gap-1 small text-muted">
            <div>
                <strong>Pemilik:</strong> <code>pemilik</code> / <code>password123</code>
            </div>
            <div>
                <strong>Kasir:</strong> <code>kasir</code> / <code>password123</code>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const passInput = document.getElementById('password');
        const passIcon = document.getElementById('togglePasswordIcon');

        if (toggleBtn && passInput && passIcon) {
            toggleBtn.addEventListener('click', function () {
                if (passInput.type === 'password') {
                    passInput.type = 'text';
                    passIcon.classList.replace('bi-eye', 'bi-eye-slash');
                } else {
                    passInput.type = 'password';
                    passIcon.classList.replace('bi-eye-slash', 'bi-eye');
                }
            });
        }
    });
</script>
@endpush
@endsection
