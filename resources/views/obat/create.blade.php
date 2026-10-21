@extends('layouts.app')

@section('title', 'Tambah Obat Baru')
@section('page_title', 'Tambah Obat Baru')

@section('content')
<div class="container-fluid px-0" style="max-width: 900px;">
    <!-- Breadcrumb & Back button -->
    <div class="mb-3">
        <a href="{{ route('obat.index') }}" class="btn btn-sm btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog Obat
        </a>
    </div>

    <form action="{{ route('obat.store') }}" method="POST">
        @csrf

        <!-- Informasi Utama Obat -->
        <div class="card-azka mb-4">
            <div class="p-4 border-bottom">
                <h5 class="fw-bold mb-1 text-dark">Informasi Master Obat</h5>
                <p class="text-muted small mb-0">Lengkapi data pokok sediaan obat untuk katalog Apotek Azka Jaya Farma.</p>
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
                            value="{{ old('kode_obat', $nextKode) }}" 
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
                            value="{{ old('nama_obat') }}" 
                            placeholder="Contoh: Paracetamol 500 mg Kaplet" 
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
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($kategoris as $k)
                                <option value="{{ $k->id }}" {{ old('kategori_id') == $k->id ? 'selected' : '' }}>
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
                            <option value="Bebas" {{ old('golongan_obat') === 'Bebas' ? 'selected' : '' }}>Obat Bebas (Lingkaran Hijau)</option>
                            <option value="Bebas Terbatas" {{ old('golongan_obat') === 'Bebas Terbatas' ? 'selected' : '' }}>Obat Bebas Terbatas (Lingkaran Biru)</option>
                            <option value="Keras" {{ old('golongan_obat') === 'Keras' ? 'selected' : '' }}>Obat Keras (Lingkaran Merah / K)</option>
                            <option value="Herbal" {{ old('golongan_obat') === 'Herbal' ? 'selected' : '' }}>Herbal / Jamu / Fitofarmaka</option>
                            <option value="Alkes" {{ old('golongan_obat') === 'Alkes' ? 'selected' : '' }}>Alat Kesehatan & Medis</option>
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
                            value="{{ old('satuan', 'Strip') }}" 
                            placeholder="Strip, Botol, Tube, Tablet, Box..." 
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
                            value="{{ old('harga_beli', 0) }}" 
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
                            value="{{ old('harga_jual', 0) }}" 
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
                            value="{{ old('stok_minimum', 10) }}" 
                            required
                        >
                        <small class="text-muted" style="font-size: 0.75rem;">Sistem akan memunculkan peringatan jika persediaan mencapai/di bawah angka ini.</small>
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
                            value="{{ old('lokasi_rak') }}" 
                            placeholder="Contoh: Rak A-02, Etalase Depan, Kulkas"
                        >
                        @error('lokasi_rak')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Deskripsi / Khasiat Singkat -->
                    <div class="col-12">
                        <label for="deskripsi" class="form-label fw-semibold small">Deskripsi / Indikasi Sediaan</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="2" placeholder="Catatan penggunaan, isi per kemasan, atau khasiat obat...">{{ old('deskripsi') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Batch Saldo Awal (Opsional) -->
        <div class="card-azka mb-4">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold mb-1 text-dark">
                        <i class="bi bi-box-seam text-success me-1"></i> Input Batch Saldo Awal (Opsional)
                    </h5>
                    <p class="text-muted small mb-0">Isi bagian ini jika obat sudah tersedia di apotek dan ingin langsung dicatatkan batch perdananya.</p>
                </div>
                <span class="badge bg-light text-muted border">Opsional</span>
            </div>

            <div class="p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="nomor_batch" class="form-label fw-semibold small">Nomor Batch Pabrik</label>
                        <input 
                            type="text" 
                            class="form-control @error('nomor_batch') is-invalid @enderror" 
                            id="nomor_batch" 
                            name="nomor_batch" 
                            value="{{ old('nomor_batch') }}" 
                            placeholder="Contoh: BATCH-2026-001"
                        >
                        @error('nomor_batch')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="tanggal_kedaluwarsa" class="form-label fw-semibold small">Tanggal Kedaluwarsa (ED)</label>
                        <input 
                            type="date" 
                            class="form-control @error('tanggal_kedaluwarsa') is-invalid @enderror" 
                            id="tanggal_kedaluwarsa" 
                            name="tanggal_kedaluwarsa" 
                            value="{{ old('tanggal_kedaluwarsa') }}"
                        >
                        @error('tanggal_kedaluwarsa')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="stok_awal" class="form-label fw-semibold small">Jumlah Stok Saldo Awal</label>
                        <input 
                            type="number" 
                            class="form-control @error('stok_awal') is-invalid @enderror" 
                            id="stok_awal" 
                            name="stok_awal" 
                            value="{{ old('stok_awal', 0) }}" 
                            min="0"
                        >
                        @error('stok_awal')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Tombol Submit -->
        <div class="d-flex justify-content-end gap-2 mb-5">
            <a href="{{ route('obat.index') }}" class="btn btn-light border px-4">Batal</a>
            <button type="submit" class="btn btn-azka-primary px-5 shadow-sm">
                <i class="bi bi-save me-1"></i> Simpan Data Obat
            </button>
        </div>
    </form>
</div>
@endsection
