@extends('layouts.app')

@section('title', 'Ubah Data Obat')
@section('page_title', 'Ubah Data Obat')
@section('page_subtitle', 'Perbarui spesifikasi harga acuan, golongan, lokasi rak, atau batas stok obat')

@section('content')
<div class="container-fluid px-0" style="max-width: 900px;">
    <div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="{{ route('obat.index') }}" class="btn btn-azka-secondary btn-sm">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Katalog Obat</span>
        </a>
        <a href="{{ route('obat.show', $obat->id) }}" class="btn btn-azka-outline">
            <i class="bi bi-eye"></i>
            <span>Lihat Detail &amp; Batch</span>
        </a>
    </div>

    <form action="{{ route('obat.update', $obat->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="azka-card mb-4">
            <div class="azka-panel-header">
                <div class="azka-panel-header-title">
                    <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div>
                        <h6>Ubah Informasi Master Obat</h6>
                        <div class="small text-muted">Perbarui spesifikasi harga acuan, lokasi rak, atau batas stok obat.</div>
                    </div>
                </div>
                <span class="azka-code-pill">{{ $obat->kode_obat }}</span>
            </div>

            <div class="p-4">
                <div class="row g-3">
                    <!-- Kode Obat -->
                    <div class="col-12 col-md-4">
                        <label for="kode_obat" class="form-label">Kode Obat <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control font-monospace @error('kode_obat') is-invalid @enderror"
                            id="kode_obat"
                            name="kode_obat"
                            value="{{ old('kode_obat', $obat->kode_obat) }}"
                            required
                        >
                        @error('kode_obat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Nama Obat -->
                    <div class="col-12 col-md-8">
                        <label for="nama_obat" class="form-label">Nama Obat &amp; Dosis <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control @error('nama_obat') is-invalid @enderror"
                            id="nama_obat"
                            name="nama_obat"
                            value="{{ old('nama_obat', $obat->nama_obat) }}"
                            required
                        >
                        @error('nama_obat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Golongan Obat -->
                    <div class="col-12 col-md-6">
                        <label for="golongan_obat" class="form-label">Golongan Obat <span class="text-danger">*</span></label>
                        @php
                            $currentGolongan = old('golongan_obat', $selectedGolongan ?? \App\Models\Obat::normalizeGolongan($obat->golongan_obat));
                        @endphp
                        <select class="form-select @error('golongan_obat') is-invalid @enderror" id="golongan_obat" name="golongan_obat" required>
                            <option value="">-- Pilih Golongan Obat --</option>
                            @foreach($golongans as $gol)
                                <option value="{{ $gol }}" {{ $currentGolongan === $gol ? 'selected' : '' }}>
                                    {{ $gol }}
                                </option>
                            @endforeach
                        </select>
                        @error('golongan_obat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Satuan Unit -->
                    <div class="col-12 col-md-6">
                        <label for="satuan" class="form-label">Satuan Terkecil / Jual <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control @error('satuan') is-invalid @enderror"
                            id="satuan"
                            name="satuan"
                            value="{{ old('satuan', $obat->satuan) }}"
                            required
                        >
                        @error('satuan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Harga Beli Acuan -->
                    <div class="col-12 col-md-6">
                        <label for="harga_beli" class="form-label">Harga Beli Satuan (Rp) <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            step="0.01"
                            class="form-control tabular-nums @error('harga_beli') is-invalid @enderror"
                            id="harga_beli"
                            name="harga_beli"
                            value="{{ old('harga_beli', $obat->harga_beli) }}"
                            required
                        >
                        @error('harga_beli')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Harga Jual Standar -->
                    <div class="col-12 col-md-6">
                        <label for="harga_jual" class="form-label">Harga Jual Konsumen (Rp) <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            step="0.01"
                            class="form-control tabular-nums @error('harga_jual') is-invalid @enderror"
                            id="harga_jual"
                            name="harga_jual"
                            value="{{ old('harga_jual', $obat->harga_jual) }}"
                            required
                        >
                        @error('harga_jual')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Stok Minimum Alert -->
                    <div class="col-12 col-md-6">
                        <label for="stok_minimum" class="form-label">Batas Stok Minimum <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            class="form-control tabular-nums @error('stok_minimum') is-invalid @enderror"
                            id="stok_minimum"
                            name="stok_minimum"
                            value="{{ old('stok_minimum', $obat->stok_minimum) }}"
                            required
                        >
                        @error('stok_minimum')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Lokasi Rak Penyimpanan -->
                    <div class="col-12 col-md-6">
                        <label for="lokasi_rak" class="form-label">Lokasi Rak / Lemari Penyimpanan</label>
                        <input
                            type="text"
                            class="form-control @error('lokasi_rak') is-invalid @enderror"
                            id="lokasi_rak"
                            name="lokasi_rak"
                            value="{{ old('lokasi_rak', $obat->lokasi_rak) }}"
                        >
                        @error('lokasi_rak')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Deskripsi / Khasiat Singkat -->
                    <div class="col-12">
                        <label for="deskripsi" class="form-label">Deskripsi / Indikasi Sediaan</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3">{{ old('deskripsi', $obat->deskripsi) }}</textarea>
                    </div>

                    <!-- Status Aktif Switch -->
                    <div class="col-12 pt-2">
                        <div class="form-check form-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="is_active"
                                name="is_active"
                                value="1"
                                {{ old('is_active', $obat->is_active) ? 'checked' : '' }}
                            >
                            <label class="form-check-label fw-semibold small" for="is_active">
                                Status Obat Aktif (Dapat dipilih pada Kasir &amp; Pembelian)
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-4 py-3 border-top bg-light d-flex justify-content-end gap-2">
                <a href="{{ route('obat.index') }}" class="btn btn-azka-secondary px-4">Batal</a>
                <button type="submit" class="btn btn-azka-primary px-4">
                    <i class="bi bi-check2-circle"></i>
                    <span>Perbarui Data Obat</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
