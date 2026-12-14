@extends('layouts.app')

@section('title', 'Catat Penerimaan Obat')
@section('page_title', 'Penerimaan Obat')
@section('page_subtitle', 'Pencatatan faktur pemasok, nomor batch, dan tanggal kedaluwarsa barang masuk')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi -->
    <div class="azka-page-header">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('penerimaan.index') }}" class="btn-azka-icon" title="Kembali ke Riwayat Penerimaan">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h2 class="azka-page-header-title">Catat Penerimaan Obat dari Pemasok</h2>
                <p class="azka-page-header-desc">Input penerimaan obat berdasarkan faktur pemasok, nomor batch, dan tanggal kedaluwarsa.</p>
            </div>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('penerimaan.index') }}" class="btn btn-azka-secondary">
                <i class="bi bi-receipt text-azka"></i>
                <span>Riwayat Penerimaan</span>
            </a>
        </div>
    </div>

    <!-- Alert Info Integrasi Otomatis -->
    <div class="azka-alert azka-alert-info d-flex align-items-start gap-2 mb-4" role="alert">
        <i class="bi bi-info-circle-fill fs-5 mt-1 flex-shrink-0"></i>
        <div class="small">
            <strong>Integrasi Otomatis:</strong> Setelah penerimaan obat disimpan, stok batch dan total persediaan obat otomatis bertambah, riwayat mutasi tercatat, dan transaksi lunas langsung tercatat pada pengeluaran kas. Transaksi tempo (belum lunas) dicatat sebagai utang pemasok tanpa memotong kas hingga dilunasi.
        </div>
    </div>

    <form action="{{ route('penerimaan.store') }}" method="POST" id="formPembelian">
        @csrf

        <!-- Rincian Identitas Faktur Pembelian -->
        <div class="azka-card mb-4">
            <div class="azka-panel-header">
                <div class="azka-panel-header-title">
                    <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <h6>1. Informasi Faktur &amp; Distributor</h6>
                </div>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-3">
                        <label for="nomor_faktur" class="form-label">
                            Nomor Faktur <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            name="nomor_faktur"
                            id="nomor_faktur"
                            class="form-control font-monospace fw-bold @error('nomor_faktur') is-invalid @enderror"
                            value="{{ old('nomor_faktur', $nextFaktur) }}"
                            required
                        >
                        @error('nomor_faktur')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="pemasok_id" class="form-label mb-0">
                                Pemasok / PBF <span class="text-danger">*</span>
                            </label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-azka" data-bs-toggle="modal" data-bs-target="#modalTambahPemasokQuick">
                                <i class="bi bi-plus-circle me-1"></i>Pemasok Baru
                            </button>
                        </div>
                        <select name="pemasok_id" id="pemasok_id" class="form-select @error('pemasok_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Pemasok Resmi --</option>
                            @foreach($pemasoks as $p)
                                <option value="{{ $p->id }}" {{ (old('pemasok_id') == $p->id || request('pemasok_id') == $p->id) ? 'selected' : '' }}>
                                    [{{ $p->kode_pemasok }}] {{ $p->nama_pemasok }}
                                </option>
                            @endforeach
                        </select>
                        @error('pemasok_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-2">
                        <label for="tanggal_pembelian" class="form-label">
                            Tanggal Faktur <span class="text-danger">*</span>
                        </label>
                        <input
                            type="date"
                            name="tanggal_pembelian"
                            id="tanggal_pembelian"
                            class="form-control @error('tanggal_pembelian') is-invalid @enderror"
                            value="{{ old('tanggal_pembelian', date('Y-m-d')) }}"
                            required
                        >
                        @error('tanggal_pembelian')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label for="status_pembayaran" class="form-label">
                            Status Pembayaran <span class="text-danger">*</span>
                        </label>
                        <select name="status_pembayaran" id="status_pembayaran" class="form-select @error('status_pembayaran') is-invalid @enderror" required>
                            <option value="lunas" {{ old('status_pembayaran', 'lunas') === 'lunas' ? 'selected' : '' }}>Lunas (Bayar Langsung)</option>
                            <option value="belum_lunas" {{ old('status_pembayaran') === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas (Tempo / Hutang)</option>
                        </select>
                        @error('status_pembayaran')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Metode Pembayaran (Hanya tampil saat Status = Lunas) -->
                    <div class="col-12 col-md-3 {{ old('status_pembayaran', 'lunas') === 'belum_lunas' ? 'd-none' : '' }}" id="metode_pembayaran_wrapper">
                        <label for="metode_pembayaran" class="form-label">
                            Metode Pembayaran <span class="text-danger">*</span>
                        </label>
                        <select name="metode_pembayaran" id="metode_pembayaran" class="form-select @error('metode_pembayaran') is-invalid @enderror" {{ old('status_pembayaran', 'lunas') === 'belum_lunas' ? 'disabled' : 'required' }}>
                            <option value="">-- Pilih Metode Pembayaran --</option>
                            <option value="tunai" {{ old('metode_pembayaran', 'tunai') === 'tunai' ? 'selected' : '' }}>Tunai / Kas Kasir</option>
                            <option value="transfer" {{ old('metode_pembayaran') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                        </select>
                        @error('metode_pembayaran')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Tanggal Jatuh Tempo (Hanya tampil saat Status = Belum Lunas) -->
                    <div class="col-12 col-md-3 {{ old('status_pembayaran', 'lunas') === 'belum_lunas' ? '' : 'd-none' }}" id="jatuh_tempo_wrapper">
                        <label for="tanggal_jatuh_tempo" class="form-label">
                            Tanggal Jatuh Tempo <span class="text-danger">*</span>
                        </label>
                        <input
                            type="date"
                            name="tanggal_jatuh_tempo"
                            id="tanggal_jatuh_tempo"
                            class="form-control @error('tanggal_jatuh_tempo') is-invalid @enderror"
                            value="{{ old('tanggal_jatuh_tempo') }}"
                            min="{{ old('tanggal_pembelian', date('Y-m-d')) }}"
                            {{ old('status_pembayaran', 'lunas') === 'belum_lunas' ? 'required' : 'disabled' }}
                        >
                        <div class="form-text" style="font-size: 0.72rem;">
                            <i class="bi bi-bell me-1"></i>Pengingat aktif mulai {{ $dueReminderDays }} hari sebelum jatuh tempo.
                        </div>
                        @error('tanggal_jatuh_tempo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-9">
                        <label for="catatan" class="form-label">
                            Catatan Faktur / Nomor Surat Jalan PBF
                        </label>
                        <input
                            type="text"
                            name="catatan"
                            id="catatan"
                            class="form-control"
                            placeholder="Contoh: No. Surat Jalan SJ-10294, diskon faktur 5% tercakup"
                            value="{{ old('catatan') }}"
                        >
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Item Obat Pembelian -->
        <div class="azka-card mb-4">
            <div class="azka-panel-header flex-wrap">
                <div class="azka-panel-header-title">
                    <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                        <i class="bi bi-capsule-pill"></i>
                    </div>
                    <h6>2. Rincian Obat yang Diterima</h6>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-azka-outline" id="btnObatBaruHeader" onclick="openModalObatBaru(null)">
                        <i class="bi bi-plus-circle"></i>
                        <span>+ Obat Baru</span>
                    </button>
                    <button type="button" class="btn btn-azka-primary btn-sm" id="btnTambahBaris">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tambah Baris Obat</span>
                    </button>
                </div>
            </div>

            <div class="p-3 p-md-4">
                <!-- Notifikasi hasil tambah obat cepat tanpa reload -->
                <div class="azka-alert azka-alert-success py-2 px-3 small d-none mb-3" id="quickObatSuccessBanner">
                    <i class="bi bi-check-circle-fill me-1"></i> <span id="quickObatSuccessText"></span>
                </div>

                <div class="table-responsive">
                    <table class="table table-azka table-bordered align-middle mb-0" id="tableItems">
                        <thead>
                            <tr>
                                <th style="min-width: 260px;">Pilih Obat</th>
                                <th style="width: 165px;">Nomor Batch</th>
                                <th style="width: 155px;">Tanggal ED</th>
                                <th style="width: 115px;" class="text-center">Jumlah</th>
                                <th style="width: 165px;" class="text-end">Harga Beli (Rp)</th>
                                <th style="width: 165px;" class="text-end">Subtotal (Rp)</th>
                                <th style="width: 50px;" class="text-center">#</th>
                            </tr>
                        </thead>
                        <tbody id="itemsContainer">
                            <!-- Baris akan dimasukkan via JavaScript -->
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="5" class="text-end fw-bold">Total Nilai Tagihan Pembelian:</th>
                                <th class="text-end fw-bold text-azka fs-5 tabular-nums" id="grandTotalText">Rp 0</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @error('items')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <!-- Tombol Aksi Simpan -->
        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ route('penerimaan.index') }}" class="btn btn-azka-secondary px-4">
                Batal
            </a>
            <button type="submit" class="btn btn-azka-primary px-4">
                <i class="bi bi-check2-circle"></i>
                <span>Simpan Penerimaan &amp; Tambah Stok</span>
            </button>
        </div>
    </form>
</div>

<!-- Modal Tambah Pemasok Cepat (Quick Add) -->
<div class="modal fade" id="modalTambahPemasokQuick" tabindex="-1" aria-labelledby="modalTambahPemasokQuickLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form action="{{ route('pemasok.store') }}" method="POST">
                @csrf
                <input type="hidden" name="redirect_to" value="penerimaan.create">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2" id="modalTambahPemasokQuickLabel">
                        <i class="bi bi-truck text-azka"></i>
                        <span>Tambah Pemasok (PBF) Baru</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="azka-alert azka-alert-info py-2 px-3 small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Pemasok baru akan otomatis tersimpan ke direktori apotek dan langsung terpilih pada faktur ini.
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="quick_kode_pemasok" class="form-label">Kode Pemasok <span class="text-danger">*</span></label>
                            <input type="text" name="kode_pemasok" id="quick_kode_pemasok" class="form-control font-monospace" value="{{ old('kode_pemasok', $nextKodePemasok ?? 'PBF-0001') }}" required>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="quick_nama_pemasok" class="form-label">Nama Distributor / PBF <span class="text-danger">*</span></label>
                            <input type="text" name="nama_pemasok" id="quick_nama_pemasok" class="form-control" placeholder="Contoh: PT. Kimia Farma Trading & Distribution" value="{{ old('nama_pemasok') }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="quick_nama_kontak" class="form-label">Nama Kontak Person / Sales</label>
                            <input type="text" name="nama_kontak" id="quick_nama_kontak" class="form-control" placeholder="Contoh: Bpk. Hendra (Sales Area)" value="{{ old('nama_kontak') }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="quick_telepon" class="form-label">Nomor Telepon / WhatsApp</label>
                            <input type="text" name="telepon" id="quick_telepon" class="form-control" placeholder="Contoh: 0812-3456-7890" value="{{ old('telepon') }}">
                        </div>
                        <div class="col-12">
                            <label for="quick_email" class="form-label">Alamat Email Resmi</label>
                            <input type="email" name="email" id="quick_email" class="form-control" placeholder="Contoh: order@pbfdistributor.co.id" value="{{ old('email') }}">
                        </div>
                        <div class="col-12">
                            <label for="quick_alamat" class="form-label">Alamat Kantor / Gudang PBF</label>
                            <textarea name="alamat" id="quick_alamat" rows="2" class="form-control" placeholder="Alamat lengkap distributor farmasi...">{{ old('alamat') }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="quick_is_active" value="1" checked>
                                <label class="form-check-label fw-semibold small" for="quick_is_active">
                                    Status Aktif (Langsung dapat digunakan)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-azka-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4">
                        <i class="bi bi-check2-circle"></i>
                        <span>Simpan &amp; Gunakan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Obat Baru Cepat (AJAX Tanpa Reload Halaman) -->
<div class="modal fade" id="modalTambahObatQuick" tabindex="-1" aria-labelledby="modalTambahObatQuickLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="formQuickObat" onsubmit="submitQuickObat(event)">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title d-flex align-items-center gap-2" id="modalTambahObatQuickLabel">
                            <i class="bi bi-capsule-pill text-azka"></i>
                            <span>Tambah Master Obat Baru</span>
                        </h5>
                        <small class="text-muted">Daftarkan obat baru ke katalog master tanpa meninggalkan halaman penerimaan. Stok awal dimulai dari 0.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="azka-alert azka-alert-danger py-2 px-3 small d-none mb-3" id="quickObatErrorBox">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Gagal menyimpan data obat:</div>
                        <ul class="mb-0 ps-3" id="quickObatErrorList"></ul>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="quick_obat_kode" class="form-label">Kode Obat <span class="text-danger">*</span></label>
                            <input type="text" name="kode_obat" id="quick_obat_kode" class="form-control font-monospace" value="{{ $nextKodeObat }}" required>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="quick_obat_nama" class="form-label">Nama Obat &amp; Dosis <span class="text-danger">*</span></label>
                            <input type="text" name="nama_obat" id="quick_obat_nama" class="form-control" placeholder="Contoh: Paracetamol 500 mg Kaplet" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="quick_obat_golongan" class="form-label">Golongan Obat <span class="text-danger">*</span></label>
                            <select name="golongan_obat" id="quick_obat_golongan" class="form-select" required>
                                <option value="">-- Pilih Golongan Obat --</option>
                                @foreach($golongans as $gol)
                                    <option value="{{ $gol }}">{{ $gol }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="quick_obat_satuan" class="form-label">Satuan Terkecil / Jual <span class="text-danger">*</span></label>
                            <input type="text" name="satuan" id="quick_obat_satuan" class="form-control" value="Strip" placeholder="Strip, Botol, Tube, Tablet, Box..." required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="quick_obat_harga_beli" class="form-label">Harga Beli Satuan (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="harga_beli" id="quick_obat_harga_beli" class="form-control tabular-nums" value="0" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="quick_obat_harga_jual" class="form-label">Harga Jual Konsumen (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="harga_jual" id="quick_obat_harga_jual" class="form-control tabular-nums" value="0" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="quick_obat_stok_min" class="form-label">Batas Stok Minimum <span class="text-danger">*</span></label>
                            <input type="number" min="0" name="stok_minimum" id="quick_obat_stok_min" class="form-control tabular-nums" value="10" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="quick_obat_rak" class="form-label">Lokasi Rak / Lemari Penyimpanan</label>
                            <input type="text" name="lokasi_rak" id="quick_obat_rak" class="form-control" placeholder="Contoh: Rak A-02, Etalase Depan, Kulkas">
                        </div>
                        <div class="col-12">
                            <label for="quick_obat_deskripsi" class="form-label">Deskripsi / Indikasi Sediaan</label>
                            <textarea name="deskripsi" id="quick_obat_deskripsi" rows="2" class="form-control" placeholder="Catatan penggunaan, isi per kemasan, atau khasiat obat..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-azka-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4" id="btnSubmitQuickObat">
                        <i class="bi bi-check2-circle"></i>
                        <span>Simpan Obat Baru</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const katalogObat = @json($obats);
    const oldItems = @json(old('items', []));

    let rowIndex = 0;
    let targetObatRowIndex = null;

    function togglePaymentFields() {
        const statusSelect = document.getElementById('status_pembayaran');
        const metodeWrapper = document.getElementById('metode_pembayaran_wrapper');
        const metodeSelect = document.getElementById('metode_pembayaran');
        const jatuhTempoWrapper = document.getElementById('jatuh_tempo_wrapper');
        const jatuhTempoInput = document.getElementById('tanggal_jatuh_tempo');
        const tglPembelian = document.getElementById('tanggal_pembelian').value;

        if (tglPembelian) {
            jatuhTempoInput.min = tglPembelian;
        }

        if (statusSelect.value === 'belum_lunas') {
            metodeWrapper.classList.add('d-none');
            metodeSelect.disabled = true;
            metodeSelect.required = false;
            metodeSelect.value = '';

            jatuhTempoWrapper.classList.remove('d-none');
            jatuhTempoInput.disabled = false;
            jatuhTempoInput.required = true;
        } else {
            jatuhTempoWrapper.classList.add('d-none');
            jatuhTempoInput.disabled = true;
            jatuhTempoInput.required = false;
            jatuhTempoInput.value = '';

            metodeWrapper.classList.remove('d-none');
            metodeSelect.disabled = false;
            metodeSelect.required = true;
            if (!metodeSelect.value) {
                metodeSelect.value = 'tunai';
            }
        }
    }

    function buildObatOptionsHtml(selectedId = '') {
        let optionsHtml = '<option value="">-- Pilih Obat --</option>';
        katalogObat.forEach(obat => {
            const isSelected = (selectedId && String(selectedId) === String(obat.id)) ? 'selected' : '';
            optionsHtml += `<option value="${obat.id}" data-harga="${obat.harga_beli}" data-satuan="${obat.satuan}" ${isSelected}>[${obat.kode_obat}] ${obat.nama_obat} (${obat.satuan})</option>`;
        });
        return optionsHtml;
    }

    function refreshAllObatDropdowns(targetIndex = null, newObatId = null) {
        const selects = document.querySelectorAll('#itemsContainer .select-obat');
        let assigned = false;

        selects.forEach(select => {
            const rowIdx = select.getAttribute('data-row-index');
            let currentValue = select.value;

            if (!assigned && newObatId !== null) {
                if (targetIndex !== null && String(rowIdx) === String(targetIndex)) {
                    currentValue = String(newObatId);
                    assigned = true;
                } else if (targetIndex === null && !currentValue) {
                    currentValue = String(newObatId);
                    assigned = true;
                }
            }

            select.innerHTML = buildObatOptionsHtml(currentValue);

            if (newObatId !== null && String(select.value) === String(newObatId)) {
                handleObatSelect(select, rowIdx);
            }
        });

        if (!assigned && newObatId !== null) {
            createRow({ obat_id: newObatId });
        }
    }

    function createRow(data = {}) {
        const tbody = document.getElementById('itemsContainer');
        const idx = rowIndex;
        const tr = document.createElement('tr');
        tr.id = 'row-' + idx;

        const optionsHtml = buildObatOptionsHtml(data.obat_id || '');

        tr.innerHTML = `
            <td>
                <select name="items[${idx}][obat_id]" class="form-select form-select-sm select-obat" data-row-index="${idx}" required onchange="handleObatSelect(this, ${idx})">
                    ${optionsHtml}
                </select>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <div class="small text-muted satuan-label" id="satuan-label-${idx}"></div>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold text-azka" style="font-size: 0.74rem;" onclick="openModalObatBaru(${idx})">
                        <i class="bi bi-plus-circle me-1"></i>+ Obat Baru
                    </button>
                </div>
            </td>
            <td>
                <input type="text" name="items[${idx}][nomor_batch]" class="form-control form-control-sm font-monospace" placeholder="Nomor Batch" value="${data.nomor_batch || ''}" required>
            </td>
            <td>
                <input type="date" name="items[${idx}][tanggal_kedaluwarsa]" class="form-control form-control-sm" value="${data.tanggal_kedaluwarsa || ''}" required>
            </td>
            <td>
                <input type="number" name="items[${idx}][jumlah]" class="form-control form-control-sm input-jumlah text-center tabular-nums" min="1" value="${data.jumlah || 1}" required oninput="calculateSubtotal(${idx})">
            </td>
            <td>
                <input type="number" name="items[${idx}][harga_beli_satuan]" class="form-control form-control-sm input-harga text-end tabular-nums" min="0" step="0.01" value="${data.harga_beli_satuan ?? 0}" required oninput="calculateSubtotal(${idx})">
            </td>
            <td>
                <input type="text" class="form-control form-control-sm bg-light text-end fw-semibold text-dark input-subtotal tabular-nums" id="subtotal-${idx}" value="Rp 0" readonly>
            </td>
            <td class="text-center">
                <button type="button" class="btn-azka-icon icon-delete" title="Hapus Baris" onclick="removeRow(${idx})">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);

        if (data.obat_id) {
            const selectEl = tr.querySelector('.select-obat');
            if (data.harga_beli_satuan !== undefined) {
                const selectedOpt = selectEl.options[selectEl.selectedIndex];
                if (selectedOpt) {
                    const satuan = selectedOpt.getAttribute('data-satuan');
                    if (satuan) {
                        document.getElementById('satuan-label-' + idx).innerText = 'Satuan: ' + satuan;
                    }
                }
                calculateSubtotal(idx);
            } else {
                handleObatSelect(selectEl, idx);
            }
        }

        rowIndex++;
        calculateGrandTotal();
    }

    function handleObatSelect(selectElem, index) {
        const selected = selectElem.options[selectElem.selectedIndex];
        const row = document.getElementById('row-' + index);
        const hargaInput = row.querySelector('.input-harga');
        const satuanLabel = document.getElementById('satuan-label-' + index);

        if (selected && selected.value) {
            const defaultHarga = selected.getAttribute('data-harga');
            const satuan = selected.getAttribute('data-satuan');
            hargaInput.value = defaultHarga || 0;
            satuanLabel.innerText = 'Satuan: ' + satuan;
        } else {
            satuanLabel.innerText = '';
        }

        calculateSubtotal(index);
    }

    function calculateSubtotal(index) {
        const row = document.getElementById('row-' + index);
        if (!row) return;

        const jumlah = parseFloat(row.querySelector('.input-jumlah').value) || 0;
        const harga = parseFloat(row.querySelector('.input-harga').value) || 0;
        const subtotal = jumlah * harga;

        document.getElementById('subtotal-' + index).value = 'Rp ' + subtotal.toLocaleString('id-ID');
        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        const rows = document.querySelectorAll('#itemsContainer tr');
        let grandTotal = 0;

        rows.forEach(tr => {
            const jumlah = parseFloat(tr.querySelector('.input-jumlah').value) || 0;
            const harga = parseFloat(tr.querySelector('.input-harga').value) || 0;
            grandTotal += (jumlah * harga);
        });

        document.getElementById('grandTotalText').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
    }

    function removeRow(index) {
        const rows = document.querySelectorAll('#itemsContainer tr');
        if (rows.length <= 1) {
            alert('Minimal harus ada 1 baris item obat pada faktur pembelian.');
            return;
        }
        const row = document.getElementById('row-' + index);
        if (row) {
            row.remove();
            calculateGrandTotal();
        }
    }

    function openModalObatBaru(rowIdx = null) {
        targetObatRowIndex = rowIdx;
        const errBox = document.getElementById('quickObatErrorBox');
        const errList = document.getElementById('quickObatErrorList');
        errBox.classList.add('d-none');
        errList.innerHTML = '';

        const modalEl = document.getElementById('modalTambahObatQuick');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }

    async function submitQuickObat(event) {
        event.preventDefault();

        const form = document.getElementById('formQuickObat');
        const submitBtn = document.getElementById('btnSubmitQuickObat');
        const errBox = document.getElementById('quickObatErrorBox');
        const errList = document.getElementById('quickObatErrorList');

        errBox.classList.add('d-none');
        errList.innerHTML = '';
        submitBtn.disabled = true;
        const originalHtml = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';

        try {
            const formData = new FormData(form);
            const response = await fetch('{{ route('obat.store') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: formData
            });

            const data = await response.json();

            if (!response.ok) {
                errList.innerHTML = '';
                if (data.errors) {
                    Object.values(data.errors).forEach(messages => {
                        messages.forEach(msg => {
                            const li = document.createElement('li');
                            li.innerText = msg;
                            errList.appendChild(li);
                        });
                    });
                } else {
                    const li = document.createElement('li');
                    li.innerText = data.message || 'Terjadi kesalahan saat menyimpan data obat.';
                    errList.appendChild(li);
                }
                errBox.classList.remove('d-none');
                return;
            }

            katalogObat.push(data.obat);
            katalogObat.sort((a, b) => a.nama_obat.localeCompare(b.nama_obat));

            refreshAllObatDropdowns(targetObatRowIndex, data.obat.id);

            form.reset();
            if (data.next_kode_obat) {
                document.getElementById('quick_obat_kode').value = data.next_kode_obat;
            }
            document.getElementById('quick_obat_satuan').value = 'Strip';
            document.getElementById('quick_obat_harga_beli').value = 0;
            document.getElementById('quick_obat_harga_jual').value = 0;
            document.getElementById('quick_obat_stok_min').value = 10;

            const modalEl = document.getElementById('modalTambahObatQuick');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) {
                modal.hide();
            }

            const banner = document.getElementById('quickObatSuccessBanner');
            const bannerText = document.getElementById('quickObatSuccessText');
            bannerText.innerText = data.message + ' Obat langsung tersedia dan dipilih pada baris penerimaan.';
            banner.classList.remove('d-none');
        } catch (err) {
            errList.innerHTML = '<li>Gagal terhubung ke server. Silakan coba kembali.</li>';
            errBox.classList.remove('d-none');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHtml;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const statusSelect = document.getElementById('status_pembayaran');
        const tglPembelianInput = document.getElementById('tanggal_pembelian');

        statusSelect.addEventListener('change', togglePaymentFields);
        tglPembelianInput.addEventListener('change', togglePaymentFields);
        togglePaymentFields();

        document.getElementById('btnTambahBaris').addEventListener('click', function() {
            createRow();
        });

        if (Array.isArray(oldItems) && oldItems.length > 0) {
            oldItems.forEach(item => createRow(item));
        } else {
            createRow();
        }
    });
</script>
@endpush
