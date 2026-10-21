@extends('layouts.app')

@section('title', 'Ubah Data Obat')
@section('page_title', 'Ubah Data Obat')

@section('content')
<div class="container-fluid px-0" style="max-width: 900px;">
    <!-- Breadcrumb & Back button -->
    <div class="mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('obat.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog Obat
        </a>
        <a href="{{ route('obat.show', $obat->id) }}" class="btn btn-sm btn-light border text-info">
            <i class="bi bi-eye me-1"></i> Lihat Detail & Batch
        </a>
    </div>

    <form action="{{ route('obat.update', $obat->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="card-azka mb-4">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold mb-1 text-dark">Ubah Informasi Master Obat</h5>
                    <p class="text-muted small mb-0">Perbarui spesifikasi harga acuan, lokasi rak, atau batas stok obat.</p>
                </div>
                <div>
                    <span class="badge bg-light text-dark border fs-6"><code>{{ $obat->kode_obat }}</code></span>
                </div>
            </div>

            <div class="p-4">
                <div class="row g-3">
                    <!-- Kode Obat -->
                    <div class="col-12 col-md-4">
                        <label for="kode_obat" class="form-label fw-semibold small">Kode Obat <span class="text-danger">*</span></label>
                        <input 
                            type="text" 
                            class="form-control @error('kode_obat') is-invalid @enderror" 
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
                        <label for="nama_obat" class="form-label fw-semibold small">Nama Obat & Dosis <span class="text-danger">*</span></label>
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

                    <!-- Kategori Obat -->
                    <div class="col-12 col-md-6">
                        <label for="kategori_id" class="form-label fw-semibold small">Kategori Sediaan <span class="text-danger">*</span></label>
                        <select class="form-select @error('kategori_id') is-invalid @enderror" id="kategori_id" name="kategori_id" required>
                            @foreach($kategoris as $k)
                                <option value="{{ $k->id }}" {{ old('kategori_id', $obat->kategori_id) == $k->id ? 'selected' : '' }}>
                                    {{ $k->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                        @error('kategori_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Golongan Obat -->
                    <div class="col-12 col-md-6">
                        <label for="golongan_obat" class="form-label fw-semibold small">Golongan Obat <span class="text-danger">*</span></label>
                        <select class="form-select @error('golongan_obat') is-invalid @enderror" id="golongan_obat" name="golongan_obat" required>
                            <option value="Bebas" {{ old('golongan_obat', $obat->golongan_obat) === 'Bebas' ? 'selected' : '' }}>Obat Bebas (Lingkaran Hijau)</option>
                            <option value="Bebas Terbatas" {{ old('golongan_obat', $obat->golongan_obat) === 'Bebas Terbatas' ? 'selected' : '' }}>Obat Bebas Terbatas (Lingkaran Biru)</option>
                            <option value="Keras" {{ old('golongan_obat', $obat->golongan_obat) === 'Keras' ? 'selected' : '' }}>Obat Keras (Lingkaran Merah / K)</option>
                            <option value="Herbal" {{ old('golongan_obat', $obat->golongan_obat) === 'Herbal' ? 'selected' : '' }}>Herbal / Jamu / Fitofarmaka</option>
                            <option value="Alkes" {{ old('golongan_obat', $obat->golongan_obat) === 'Alkes' ? 'selected' : '' }}>Alat Kesehatan & Medis</option>
                        </select>
                        @error('golongan_obat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Satuan Unit -->
                    <div class="col-12 col-md-4">
                        <label for="satuan" class="form-label fw-semibold small">Satuan Terkecil / Jual <span class="text-danger">*</span></label>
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
                    <div class="col-12 col-md-4">
                        <label for="harga_beli" class="form-label fw-semibold small">Harga Beli Satuan (Rp) <span class="text-danger">*</span></label>
                        <input 
                            type="number" 
                            step="0.01" 
                            class="form-control @error('harga_beli') is-invalid @enderror" 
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
                    <div class="col-12 col-md-4">
                        <label for="harga_jual" class="form-label fw-semibold small">Harga Jual Konsumen (Rp) <span class="text-danger">*</span></label>
                        <input 
                            type="number" 
                            step="0.01" 
                            class="form-control @error('harga_jual') is-invalid @enderror" 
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
                        <label for="stok_minimum" class="form-label fw-semibold small">Batas Stok Minimum <span class="text-danger">*</span></label>
                        <input 
                            type="number" 
                            class="form-control @error('stok_minimum') is-invalid @enderror" 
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
                        <label for="lokasi_rak" class="form-label fw-semibold small">Lokasi Rak / Lemari Penyimpanan</label>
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
                        <label for="deskripsi" class="form-label fw-semibold small">Deskripsi / Indikasi Sediaan</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="2">{{ old('deskripsi', $obat->deskripsi) }}</textarea>
                    </div>

                    <!-- Status Aktif Switch -->
                    <div class="col-12 mt-4">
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
                                Status Obat Aktif (Dapat dipilih pada Kasir & Pembelian)
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tombol Submit -->
            <div class="d-flex justify-content-end gap-2 p-4 pt-0 border-top mt-3">
                <a href="{{ route('obat.index') }}" class="btn btn-light border px-4">Batal</a>
                <button type="submit" class="btn btn-azka-primary px-5 shadow-sm">
                    <i class="bi bi-save me-1"></i> Perbarui Data Obat
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
