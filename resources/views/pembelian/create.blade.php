@extends('layouts.app')

@section('title', 'Buat Faktur Pembelian Baru')
@section('page_title', 'Pembelian Obat Baru')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div class="d-flex align-items-center">
            <a href="{{ route('pembelian.index') }}" class="btn btn-sm btn-light border me-3" title="Kembali ke Riwayat Pembelian">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h5 class="fw-bold mb-0 text-dark">Pencatatan Faktur Pembelian Obat</h5>
                <p class="text-muted small mb-0">Input penerimaan faktur pengadaan obat dari Pedagang Besar Farmasi (PBF).</p>
            </div>
        </div>
        <div>
            <a href="{{ route('pembelian.index') }}" class="btn btn-light border shadow-sm">
                <i class="bi bi-receipt me-1"></i> Riwayat Faktur
            </a>
        </div>
    </div>

    <!-- Alert Info Integrasi Otomatis -->
    <div class="alert alert-info border-0 shadow-sm d-flex align-items-start mb-4" role="alert">
        <i class="bi bi-info-circle-fill fs-5 me-3 mt-1 flex-shrink-0 text-info"></i>
        <div class="small">
            <strong>Otomasi Sistem:</strong> Setelah faktur ini disimpan, stok masing-masing batch obat akan langsung bertambah dan tercatat di buku kartu stok. Jika status pembayaran dipilih <strong>Lunas</strong>, pengeluaran kas akan otomatis dicatat pada modul keuangan.
        </div>
    </div>

    <form action="{{ route('pembelian.store') }}" method="POST" id="formPembelian">
        @csrf

        <!-- Rincian Identitas Faktur Pembelian -->
        <div class="card-azka p-4 mb-4">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                <i class="bi bi-receipt text-success me-2"></i> 1. Informasi Faktur & Distributor
            </h6>
            <div class="row g-3">
                <div class="col-12 col-md-3">
                    <label for="nomor_faktur" class="form-label fw-semibold text-dark">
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
                    <label for="pemasok_id" class="form-label fw-semibold text-dark">
                        Pemasok / PBF <span class="text-danger">*</span>
                    </label>
                    <select name="pemasok_id" id="pemasok_id" class="form-select @error('pemasok_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Pemasok Resmi --</option>
                        @foreach($pemasoks as $p)
                            <option value="{{ $p->id }}" {{ old('pemasok_id') == $p->id ? 'selected' : '' }}>
                                [{{ $p->kode_pemasok }}] {{ $p->nama_pemasok }}
                            </option>
                        @endforeach
                    </select>
                    @error('pemasok_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-2">
                    <label for="tanggal_pembelian" class="form-label fw-semibold text-dark">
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

                <div class="col-6 col-md-3">
                    <label for="status_pembayaran" class="form-label fw-semibold text-dark">
                        Status Pembayaran <span class="text-danger">*</span>
                    </label>
                    <select name="status_pembayaran" id="status_pembayaran" class="form-select @error('status_pembayaran') is-invalid @enderror" required>
                        <option value="lunas" {{ old('status_pembayaran') === 'lunas' ? 'selected' : '' }}>Lunas (Bayar Langsung)</option>
                        <option value="belum_lunas" {{ old('status_pembayaran') === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas (Tempo / Hutang)</option>
                    </select>
                    @error('status_pembayaran')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-6 col-md-3">
                    <label for="metode_pembayaran" class="form-label fw-semibold text-dark">
                        Metode Pembayaran <span class="text-danger">*</span>
                    </label>
                    <select name="metode_pembayaran" id="metode_pembayaran" class="form-select @error('metode_pembayaran') is-invalid @enderror" required>
                        <option value="tunai" {{ old('metode_pembayaran') === 'tunai' ? 'selected' : '' }}>Tunai / Kas Kasir</option>
                        <option value="transfer" {{ old('metode_pembayaran') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    </select>
                    @error('metode_pembayaran')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-9">
                    <label for="catatan" class="form-label fw-semibold text-dark">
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

        <!-- Daftar Item Obat Pembelian -->
        <div class="card-azka p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center">
                    <i class="bi bi-capsule-pill text-success me-2"></i> 2. Rincian Obat yang Diterima
                </h6>
                <button type="button" class="btn btn-sm btn-azka-primary" id="btnTambahBaris">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Baris Obat
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="tableItems">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 250px;">Pilih Obat</th>
                            <th style="width: 170px;">Nomor Batch</th>
                            <th style="width: 160px;">Tanggal ED</th>
                            <th style="width: 120px;">Jumlah Satuan</th>
                            <th style="width: 170px;">Harga Beli Satuan (Rp)</th>
                            <th style="width: 170px;">Subtotal (Rp)</th>
                            <th style="width: 50px;" class="text-center">#</th>
                        </tr>
                    </thead>
                    <tbody id="itemsContainer">
                        <!-- Baris akan dimasukkan via JavaScript -->
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="5" class="text-end fw-bold fs-6">Total Nilai Tagihan Pembelian:</th>
                            <th class="text-end fw-extrabold text-success fs-5" id="grandTotalText">Rp 0</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @error('items')
                <div class="text-danger small mt-2">{{ $message }}</div>
            @enderror
        </div>

        <!-- Tombol Aksi Simpan -->
        <div class="d-flex justify-content-end gap-2 mb-5">
            <a href="{{ route('pembelian.index') }}" class="btn btn-light border px-4 py-2">
                Batal
            </a>
            <button type="submit" class="btn btn-azka-primary px-4 py-2 fw-semibold">
                <i class="bi bi-check-circle-fill me-1"></i> Simpan Faktur & Tambah Stok
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    // Data katalog obat untuk pemilihan cepat
    const katalogObat = @json($obats);

    let rowIndex = 0;

    function createRow(data = {}) {
        const tbody = document.getElementById('itemsContainer');
        const tr = document.createElement('tr');
        tr.id = 'row-' + rowIndex;

        let optionsHtml = '<option value="">-- Pilih Obat --</option>';
        katalogObat.forEach(obat => {
            const isSelected = (data.obat_id && data.obat_id == obat.id) ? 'selected' : '';
            optionsHtml += `<option value="${obat.id}" data-harga="${obat.harga_beli}" data-satuan="${obat.satuan}" ${isSelected}>[${obat.kode_obat}] ${obat.nama_obat} (${obat.satuan})</option>`;
        });

        tr.innerHTML = `
            <td>
                <select name="items[${rowIndex}][obat_id]" class="form-select form-select-sm select-obat" required onchange="handleObatSelect(this, ${rowIndex})">
                    ${optionsHtml}
                </select>
                <div class="small text-muted satuan-label mt-1" id="satuan-label-${rowIndex}"></div>
            </td>
            <td>
                <input type="text" name="items[${rowIndex}][nomor_batch]" class="form-control form-control-sm font-monospace" placeholder="Nomor Batch" value="${data.nomor_batch || ''}" required>
            </td>
            <td>
                <input type="date" name="items[${rowIndex}][tanggal_kedaluwarsa]" class="form-control form-control-sm" value="${data.tanggal_kedaluwarsa || ''}" required>
            </td>
            <td>
                <input type="number" name="items[${rowIndex}][jumlah]" class="form-control form-control-sm input-jumlah text-center" min="1" value="${data.jumlah || 1}" required oninput="calculateSubtotal(${rowIndex})">
            </td>
            <td>
                <input type="number" name="items[${rowIndex}][harga_beli_satuan]" class="form-control form-control-sm input-harga text-end" min="0" value="${data.harga_beli_satuan || 0}" required oninput="calculateSubtotal(${rowIndex})">
            </td>
            <td>
                <input type="text" class="form-control form-control-sm bg-light text-end fw-semibold text-dark input-subtotal" id="subtotal-${rowIndex}" value="Rp 0" readonly>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-light border text-danger" title="Hapus Baris" onclick="removeRow(${rowIndex})">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);

        // Jika data sudah ada, hitung subtotal
        if (data.obat_id) {
            calculateSubtotal(rowIndex);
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

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('btnTambahBaris').addEventListener('click', function() {
            createRow();
        });

        // Buat baris pertama secara default
        createRow();
    });
</script>
@endpush
