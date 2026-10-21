@extends('layouts.app')

@section('title', 'Catat Stok Masuk Manual')
@section('page_title', 'Stok Masuk Persediaan')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <div class="d-flex align-items-center">
                <a href="{{ route('stok.riwayat') }}" class="btn btn-sm btn-light border me-3" title="Kembali ke Riwayat Stok">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">Pencatatan Stok Masuk (Manual / Koreksi)</h5>
                    <p class="text-muted small mb-0">Tambah stok persediaan untuk penyesuaian opname fisik, bonus pabrik, atau sampel obat.</p>
                </div>
            </div>
        </div>
        <div>
            <a href="{{ route('stok.riwayat') }}" class="btn btn-light border shadow-sm">
                <i class="bi bi-clock-history me-1"></i> Lihat Kartu Stok
            </a>
        </div>
    </div>

    <!-- Alert Info Kebutuhan Pembelian -->
    <div class="alert alert-info border-0 shadow-sm d-flex align-items-start mb-4" role="alert">
        <i class="bi bi-info-circle-fill fs-5 me-3 mt-1 flex-shrink-0 text-info"></i>
        <div class="small">
            <strong>Catatan Operasional:</strong> Form ini ditujukan untuk penambahan stok manual seperti penyesuaian opname fisik obat atau bonus distributor. Untuk penerimaan pesanan dari Faktur Pembelian PBF, gunakan menu <strong>Transaksi Pembelian</strong> agar otomatis terintegrasi ke buku kas dan hutang apotek.
        </div>
    </div>

    <form action="{{ route('stok.simpan-masuk') }}" method="POST" id="formStokMasuk">
        @csrf
        <div class="row g-4">
            <!-- Kolom Kiri: Pilihan Obat & Batch -->
            <div class="col-12 col-lg-7">
                <div class="card-azka p-4 mb-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                        <i class="bi bi-prescription2 text-success me-2"></i> 1. Identitas Obat & Sumber Batch
                    </h6>

                    <!-- Dropdown Pilih Obat -->
                    <div class="mb-3">
                        <label for="obat_select" class="form-label fw-semibold text-dark">
                            Pilih Obat <span class="text-danger">*</span>
                        </label>
                        <select 
                            id="obat_select" 
                            name="obat_id" 
                            class="form-select @error('obat_id') is-invalid @enderror"
                            onchange="window.location.href = '{{ route('stok.masuk') }}?obat_id=' + this.value"
                            required
                        >
                            <option value="">-- Pilih Obat dari Katalog --</option>
                            @foreach($obats as $o)
                                <option value="{{ $o->id }}" {{ (old('obat_id', $selectedObatId) == $o->id) ? 'selected' : '' }}>
                                    [{{ $o->kode_obat }}] {{ $o->nama_obat }} (Total Stok: {{ $o->total_stok }} {{ $o->satuan }})
                                </option>
                            @endforeach
                        </select>
                        @error('obat_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if($selectedObat)
                        <!-- Kartu Informasi Obat Terpilih -->
                        <div class="p-3 bg-light rounded-3 border mb-4">
                            <div class="row g-2 small">
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Kode Obat:</div>
                                    <span class="badge bg-secondary-subtle text-dark fw-bold font-monospace">{{ $selectedObat->kode_obat }}</span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Golongan:</div>
                                    <span class="badge bg-info-subtle text-info fw-semibold">{{ $selectedObat->golongan_obat }}</span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Stok Saat Ini:</div>
                                    <span class="fw-bold fs-6 text-{{ $selectedObat->total_stok <= $selectedObat->stok_minimum ? 'danger' : 'success' }}">
                                        {{ $selectedObat->total_stok }} {{ $selectedObat->satuan }}
                                    </span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Harga Beli Acuan:</div>
                                    <span class="fw-semibold text-dark">Rp {{ number_format($selectedObat->harga_beli, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Pilihan Batch: Existing vs New -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-2">
                                Tipe Penambahan Batch <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input 
                                        class="form-check-input" 
                                        type="radio" 
                                        name="batch_tipe" 
                                        id="batchTipeExisting" 
                                        value="existing" 
                                        {{ old('batch_tipe', 'existing') === 'existing' ? 'checked' : '' }}
                                        onchange="toggleBatchMode()"
                                    >
                                    <label class="form-check-label fw-semibold" for="batchTipeExisting">
                                        Pilih Batch yang Sudah Ada
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input 
                                        class="form-check-input" 
                                        type="radio" 
                                        name="batch_tipe" 
                                        id="batchTipeNew" 
                                        value="new" 
                                        {{ old('batch_tipe') === 'new' ? 'checked' : '' }}
                                        onchange="toggleBatchMode()"
                                    >
                                    <label class="form-check-label fw-semibold" for="batchTipeNew">
                                        Buat Nomor Batch Baru
                                    </label>
                                </div>
                            </div>
                            @error('batch_tipe')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Opsi 1: Dropdown Batch yang Ada -->
                        <div id="sectionBatchExisting" class="mb-3">
                            <label for="batch_obat_id" class="form-label fw-semibold text-dark">
                                Nomor Batch Persediaan <span class="text-danger">*</span>
                            </label>
                            @if($selectedObat->batches->count() > 0)
                                <select name="batch_obat_id" id="batch_obat_id" class="form-select @error('batch_obat_id') is-invalid @enderror">
                                    <option value="">-- Pilih Batch Obat --</option>
                                    @foreach($selectedObat->batches as $batch)
                                        <option value="{{ $batch->id }}" {{ old('batch_obat_id') == $batch->id ? 'selected' : '' }}>
                                            Batch: {{ $batch->nomor_batch }} | ED: {{ \Carbon\Carbon::parse($batch->tanggal_kedaluwarsa)->format('d/m/Y') }} (Sisa Stok: {{ $batch->stok }} {{ $selectedObat->satuan }})
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <div class="alert alert-warning py-2 small mb-0">
                                    <i class="bi bi-exclamation-circle me-1"></i> Belum ada batch terdaftar untuk obat ini. Silakan pilih opsi <strong>"Buat Nomor Batch Baru"</strong> di atas.
                                </div>
                            @endif
                            @error('batch_obat_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Opsi 2: Input Batch Baru -->
                        <div id="sectionBatchNew" class="p-3 bg-light rounded-3 border mb-3" style="display: none;">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="nomor_batch" class="form-label fw-semibold text-dark">
                                        Nomor Batch Baru <span class="text-danger">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="nomor_batch" 
                                        id="nomor_batch" 
                                        class="form-control @error('nomor_batch') is-invalid @enderror"
                                        placeholder="Contoh: BTC-2026-001" 
                                        value="{{ old('nomor_batch') }}"
                                    >
                                    @error('nomor_batch')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="tanggal_kedaluwarsa" class="form-label fw-semibold text-dark">
                                        Tanggal Kedaluwarsa (ED) <span class="text-danger">*</span>
                                    </label>
                                    <input 
                                        type="date" 
                                        name="tanggal_kedaluwarsa" 
                                        id="tanggal_kedaluwarsa" 
                                        class="form-control @error('tanggal_kedaluwarsa') is-invalid @enderror"
                                        value="{{ old('tanggal_kedaluwarsa') }}"
                                    >
                                    @error('tanggal_kedaluwarsa')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-4 text-center border rounded-3 bg-light text-muted">
                            <i class="bi bi-arrow-up-circle fs-3 text-secondary d-block mb-2"></i>
                            Pilih obat terlebih dahulu untuk menentukan nomor batch dan perincian stok masuk.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kolom Kanan: Rincian Jumlah & Alasan Masuk -->
            <div class="col-12 col-lg-5">
                <div class="card-azka p-4 mb-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                        <i class="bi bi-box-arrow-in-down text-success me-2"></i> 2. Rincian Penambahan
                    </h6>

                    <!-- Input Jumlah -->
                    <div class="mb-3">
                        <label for="jumlah" class="form-label fw-semibold text-dark">
                            Jumlah Satuan Masuk <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input 
                                type="number" 
                                name="jumlah" 
                                id="jumlah" 
                                class="form-control form-control-lg fw-bold text-success @error('jumlah') is-invalid @enderror" 
                                placeholder="0" 
                                min="1" 
                                value="{{ old('jumlah', 1) }}"
                                required
                                {{ !$selectedObat ? 'disabled' : '' }}
                            >
                            <span class="input-group-text bg-light fw-semibold text-dark">
                                {{ $selectedObat->satuan ?? 'Unit' }}
                            </span>
                            @error('jumlah')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <small class="text-muted">Masukkan jumlah unit fisik obat yang ditambahkan.</small>
                    </div>

                    <!-- Input Keterangan / Alasan -->
                    <div class="mb-4">
                        <label for="keterangan" class="form-label fw-semibold text-dark">
                            Alasan / Keterangan Masuk <span class="text-danger">*</span>
                        </label>
                        <textarea 
                            name="keterangan" 
                            id="keterangan" 
                            rows="3" 
                            class="form-control @error('keterangan') is-invalid @enderror" 
                            placeholder="Contoh: Koreksi selisih lebih hasil stok opname fisik triwulan"
                            required
                            {{ !$selectedObat ? 'disabled' : '' }}
                        >{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setKeterangan('Koreksi selisih lebih stok opname')">+ Stok Opname</button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setKeterangan('Bonus / Sampel cuma-cuma dari distributor')">+ Bonus Pabrik</button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setKeterangan('Retur penerimaan barang dari pelanggan')">+ Retur Konsumen</button>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-azka-primary py-2 fw-semibold" {{ !$selectedObat ? 'disabled' : '' }}>
                            <i class="bi bi-check-circle-fill me-1"></i> Simpan Stok Masuk
                        </button>
                        <a href="{{ route('stok.riwayat') }}" class="btn btn-light border py-2">
                            Batal
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function toggleBatchMode() {
        const isNew = document.getElementById('batchTipeNew').checked;
        const sectionExisting = document.getElementById('sectionBatchExisting');
        const sectionNew = document.getElementById('sectionBatchNew');

        if (isNew) {
            sectionExisting.style.display = 'none';
            sectionNew.style.display = 'block';
            document.getElementById('nomor_batch').focus();
        } else {
            sectionExisting.style.display = 'block';
            sectionNew.style.display = 'none';
        }
    }

    function setKeterangan(teks) {
        document.getElementById('keterangan').value = teks;
    }

    document.addEventListener('DOMContentLoaded', function() {
        toggleBatchMode();
    });
</script>
@endpush
