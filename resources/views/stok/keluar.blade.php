@extends('layouts.app')

@section('title', 'Catat Pengurangan Stok Manual')
@section('page_title', 'Stok Keluar Manual')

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
                    <h5 class="fw-bold mb-0 text-dark">Pencatatan Stok Keluar (Manual / Afkir)</h5>
                    <p class="text-muted small mb-0">Catat pengurangan persediaan akibat obat kedaluwarsa, rusak, selisih opname fisik, atau retur ke PBF.</p>
                </div>
            </div>
        </div>
        <div>
            <a href="{{ route('stok.riwayat') }}" class="btn btn-light border shadow-sm">
                <i class="bi bi-clock-history me-1"></i> Lihat Kartu Stok
            </a>
        </div>
    </div>

    <!-- Alert Peringatan Pengurangan Stok -->
    <div class="alert alert-warning border-0 shadow-sm d-flex align-items-start mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5 me-3 mt-1 flex-shrink-0 text-warning"></i>
        <div class="small">
            <strong>Peringatan Audit Stok:</strong> Setiap pengurangan stok akan langsung memotong saldo batch yang dipilih dan tercatat di buku kartu stok serta log aktivitas apotek. Sistem secara otomatis mencegah stok negatif.
        </div>
    </div>

    <form action="{{ route('stok.simpan-keluar') }}" method="POST" id="formStokKeluar">
        @csrf
        <div class="row g-4">
            <!-- Kolom Kiri: Pilihan Obat & Batch Sumber -->
            <div class="col-12 col-lg-7">
                <div class="card-azka p-4 mb-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                        <i class="bi bi-prescription2 text-danger me-2"></i> 1. Identitas Obat & Pemilihan Batch
                    </h6>

                    <!-- Dropdown Pilih Obat (Hanya yang bersisa stok) -->
                    <div class="mb-3">
                        <label for="obat_select" class="form-label fw-semibold text-dark">
                            Pilih Obat <span class="text-danger">*</span>
                        </label>
                        <select 
                            id="obat_select" 
                            name="obat_id" 
                            class="form-select @error('obat_id') is-invalid @enderror"
                            onchange="window.location.href = '{{ route('stok.keluar') }}?obat_id=' + this.value"
                            required
                        >
                            <option value="">-- Pilih Obat dengan Stok Tersedia --</option>
                            @foreach($obats as $o)
                                <option value="{{ $o->id }}" {{ (old('obat_id', $selectedObatId) == $o->id) ? 'selected' : '' }}>
                                    [{{ $o->kode_obat }}] {{ $o->nama_obat }} (Tersedia: {{ $o->total_stok }} {{ $o->satuan }})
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
                                    <div class="text-muted">Satuan Unit:</div>
                                    <span class="fw-semibold text-dark">{{ $selectedObat->satuan }}</span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Total Stok Tersedia:</div>
                                    <span class="fw-bold text-success fs-6">{{ $selectedObat->total_stok }} {{ $selectedObat->satuan }}</span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Batas Minimum:</div>
                                    <span class="fw-semibold text-muted">{{ $selectedObat->stok_minimum }} {{ $selectedObat->satuan }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Dropdown Batch dengan Prinsip FEFO -->
                        <div class="mb-3">
                            <label for="batch_obat_id" class="form-label fw-semibold text-dark">
                                Pilih Batch yang Akan Dikeluarkan (Urutan FEFO) <span class="text-danger">*</span>
                            </label>
                            @if($selectedObat->batches->count() > 0)
                                <select 
                                    name="batch_obat_id" 
                                    id="batch_obat_id" 
                                    class="form-select @error('batch_obat_id') is-invalid @enderror" 
                                    onchange="handleBatchChange(this)"
                                    required
                                >
                                    <option value="">-- Pilih Batch Obat --</option>
                                    @foreach($selectedObat->batches as $batch)
                                        @php
                                            $isExpired = \Carbon\Carbon::parse($batch->tanggal_kedaluwarsa)->isPast();
                                        @endphp
                                        <option 
                                            value="{{ $batch->id }}" 
                                            data-stok="{{ $batch->stok }}"
                                            {{ old('batch_obat_id') == $batch->id ? 'selected' : '' }}
                                        >
                                            Batch: {{ $batch->nomor_batch }} | ED: {{ \Carbon\Carbon::parse($batch->tanggal_kedaluwarsa)->format('d/m/Y') }} {{ $isExpired ? '[SUDAH ED]' : '' }} | Sisa: {{ $batch->stok }} {{ $selectedObat->satuan }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text small text-muted">
                                    Batch diurutkan berdasarkan tanggal kedaluwarsa paling awal (FEFO).
                                </div>
                            @else
                                <div class="alert alert-danger py-2 small mb-0">
                                    <i class="bi bi-x-circle me-1"></i> Seluruh batch untuk obat ini sudah kosong (0 unit).
                                </div>
                            @endif
                            @error('batch_obat_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div id="batchStockInfo" class="alert alert-info py-2 small d-none">
                            <i class="bi bi-box me-1"></i> Maksimal stok yang dapat dikeluarkan dari batch ini: <strong id="maxBatchStokText">0</strong> {{ $selectedObat->satuan }}
                        </div>
                    @else
                        <div class="p-4 text-center border rounded-3 bg-light text-muted">
                            <i class="bi bi-arrow-up-circle fs-3 text-secondary d-block mb-2"></i>
                            Pilih obat terlebih dahulu untuk melihat batch yang tersedia dan menentukan jumlah yang akan dikeluarkan.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kolom Kanan: Rincian Pengurangan & Alasan -->
            <div class="col-12 col-lg-5">
                <div class="card-azka p-4 mb-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                        <i class="bi bi-box-arrow-up text-danger me-2"></i> 2. Alasan & Jumlah Keluar
                    </h6>

                    <!-- Pilihan Alasan Mutasi Keluar -->
                    <div class="mb-3">
                        <label for="jenis_mutasi" class="form-label fw-semibold text-dark">
                            Alasan Pengeluaran Stok <span class="text-danger">*</span>
                        </label>
                        <select 
                            name="jenis_mutasi" 
                            id="jenis_mutasi" 
                            class="form-select @error('jenis_mutasi') is-invalid @enderror"
                            required
                            {{ !$selectedObat ? 'disabled' : '' }}
                        >
                            <option value="">-- Pilih Jenis Pengeluaran --</option>
                            <option value="kedaluwarsa" {{ old('jenis_mutasi') === 'kedaluwarsa' ? 'selected' : '' }}>Kedaluwarsa (Expired Date Lewat)</option>
                            <option value="rusak" {{ old('jenis_mutasi') === 'rusak' ? 'selected' : '' }}>Rusak / Kemasan Pecah / Cacat</option>
                            <option value="penyesuaian" {{ old('jenis_mutasi') === 'penyesuaian' ? 'selected' : '' }}>Penyesuaian Opname (Selisih Kurang)</option>
                            <option value="keluar" {{ old('jenis_mutasi') === 'keluar' ? 'selected' : '' }}>Pengeluaran Operasional Lainnya</option>
                        </select>
                        @error('jenis_mutasi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Input Jumlah -->
                    <div class="mb-3">
                        <label for="jumlah" class="form-label fw-semibold text-dark">
                            Jumlah Unit Keluar <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input 
                                type="number" 
                                name="jumlah" 
                                id="jumlah" 
                                class="form-control form-control-lg fw-bold text-danger @error('jumlah') is-invalid @enderror" 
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
                        <small class="text-muted" id="jumlahHelpText">Masukkan jumlah unit yang akan dipotong dari saldo persediaan.</small>
                    </div>

                    <!-- Keterangan / Berita Acara -->
                    <div class="mb-4">
                        <label for="keterangan" class="form-label fw-semibold text-dark">
                            Keterangan / Berita Acara <span class="text-danger">*</span>
                        </label>
                        <textarea 
                            name="keterangan" 
                            id="keterangan" 
                            rows="3" 
                            class="form-control @error('keterangan') is-invalid @enderror" 
                            placeholder="Contoh: Pemusnahan obat expired disaksikan petugas apotek"
                            required
                            {{ !$selectedObat ? 'disabled' : '' }}
                        >{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setKeterangan('Pemusnahan obat kedaluwarsa')">+ Expired</button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setKeterangan('Kemasan botol sirup pecah saat penataan rak')">+ Pecah/Rusak</button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setKeterangan('Selisih kurang hasil pencocokan opname fisik')">+ Selisih Opname</button>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-danger py-2 fw-semibold" {{ !$selectedObat ? 'disabled' : '' }}>
                            <i class="bi bi-box-arrow-up me-1"></i> Simpan Stok Keluar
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
    let currentBatchMax = 0;

    function handleBatchChange(selectElement) {
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        const stokInfo = document.getElementById('batchStockInfo');
        const maxText = document.getElementById('maxBatchStokText');
        const jumlahInput = document.getElementById('jumlah');

        if (selectedOption && selectedOption.dataset.stok) {
            currentBatchMax = parseInt(selectedOption.dataset.stok, 10);
            maxText.innerText = currentBatchMax;
            stokInfo.classList.remove('d-none');
            jumlahInput.max = currentBatchMax;
        } else {
            currentBatchMax = 0;
            stokInfo.classList.add('d-none');
            jumlahInput.removeAttribute('max');
        }
    }

    function setKeterangan(teks) {
        document.getElementById('keterangan').value = teks;
    }

    document.addEventListener('DOMContentLoaded', function() {
        const batchSelect = document.getElementById('batch_obat_id');
        if (batchSelect) {
            handleBatchChange(batchSelect);
        }

        const form = document.getElementById('formStokKeluar');
        if (form) {
            form.addEventListener('submit', function(e) {
                const jumlahInput = document.getElementById('jumlah');
                const val = parseInt(jumlahInput.value, 10);
                if (currentBatchMax > 0 && val > currentBatchMax) {
                    e.preventDefault();
                    alert('Jumlah pengeluaran (' + val + ') tidak boleh melebihi sisa stok batch (' + currentBatchMax + ')!');
                    jumlahInput.focus();
                }
            });
        }
    });
</script>
@endpush
