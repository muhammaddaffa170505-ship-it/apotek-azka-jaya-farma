@extends('layouts.app')

@section('title', 'Tambah Obat Baru')
@section('page_title', 'Tambah Obat Baru')
@section('page_subtitle', 'Pendaftaran master sediaan obat baru ke katalog apotek')

@section('content')
<div class="container-fluid px-0" style="max-width: 900px;">
    <div class="mb-3">
        <a href="{{ route('obat.index') }}" class="btn btn-azka-secondary btn-sm">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Katalog Obat</span>
        </a>
    </div>

    <form action="{{ route('obat.store') }}" method="POST">
        @csrf

        <div class="azka-card mb-4">
            <div class="azka-panel-header">
                <div class="azka-panel-header-title">
                    <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                        <i class="bi bi-capsule"></i>
                    </div>
                    <div>
                        <h6>Informasi Master Obat</h6>
                        <div class="small text-muted">Lengkapi data pokok sediaan obat untuk katalog Apotek Azka Jaya Farma.</div>
                    </div>
                </div>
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
                            value="{{ old('kode_obat', $nextKode) }}"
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
                            value="{{ old('nama_obat') }}"
                            placeholder="Contoh: Paracetamol 500 mg Kaplet"
                            required
                        >
                        @error('nama_obat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Golongan Obat -->
                    <div class="col-12 col-md-6">
                        <label for="golongan_obat" class="form-label">Golongan Obat <span class="text-danger">*</span></label>
                        <select class="form-select @error('golongan_obat') is-invalid @enderror" id="golongan_obat" name="golongan_obat" required>
                            <option value="">-- Pilih Golongan Obat --</option>
                            @foreach($golongans as $gol)
                                <option value="{{ $gol }}" {{ old('golongan_obat') === $gol ? 'selected' : '' }}>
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
                            value="{{ old('satuan', 'Strip') }}"
                            placeholder="Strip, Botol, Tube, Tablet, Box..."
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
                            value="{{ old('harga_beli', 0) }}"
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
                            value="{{ old('harga_jual', 0) }}"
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
                            value="{{ old('stok_minimum', 10) }}"
                            required
                        >
                        <div class="form-text small">Sistem memunculkan peringatan jika persediaan mencapai atau di bawah angka ini.</div>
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
                            value="{{ old('lokasi_rak') }}"
                            placeholder="Contoh: Rak A-02, Etalase Depan, Kulkas"
                        >
                        @error('lokasi_rak')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Deskripsi / Khasiat Singkat -->
                    <div class="col-12">
                        <label for="deskripsi" class="form-label">Deskripsi / Indikasi Sediaan</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" placeholder="Catatan penggunaan, isi per kemasan, atau khasiat obat...">{{ old('deskripsi') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="azka-alert azka-alert-neutral d-flex align-items-start gap-2 mb-4">
            <i class="bi bi-info-circle-fill text-azka mt-1"></i>
            <div class="small">
                <strong>Catatan Stok:</strong> Stok awal obat tidak dimasukkan melalui master data obat. Penambahan stok dilakukan melalui menu <strong>Penerimaan Obat</strong> (dari pemasok) atau <strong>Penyesuaian Stok (Opname)</strong>.
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ route('obat.index') }}" class="btn btn-azka-secondary px-4">Batal</a>
            <button type="submit" class="btn btn-azka-primary px-4">
                <i class="bi bi-check2-circle"></i>
                <span>Simpan Data Obat</span>
            </button>
        </div>
    </form>
</div>
@endsection
