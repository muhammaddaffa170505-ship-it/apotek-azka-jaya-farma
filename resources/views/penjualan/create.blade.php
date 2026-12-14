@extends('layouts.app')

@section('title', 'Kasir Penjualan Baru (POS)')
@section('page_title', 'Kasir Penjualan (Point of Sale)')
@section('page_subtitle', 'Transaksi penjualan kasir dengan alokasi otomatis stok FEFO')

@push('styles')
<style>
    .pos-search-group .input-group-text,
    .pos-search-group .form-control,
    .pos-filter-group .input-group-text,
    .pos-filter-select {
        height: 40px;
        border-color: var(--border-input);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .pos-search-group .input-group-text,
    .pos-filter-group .input-group-text {
        background-color: var(--mint-soft);
        color: var(--teal-primary);
        border-color: var(--mint-border);
    }

    .pos-filter-select {
        font-weight: 500;
        cursor: pointer;
        text-overflow: ellipsis;
    }

    .pos-method-btn {
        border: 1px solid var(--border-input);
        background-color: var(--pure-white);
        color: var(--text-body);
        font-weight: 600;
        font-size: 0.8rem;
        padding: 0.45rem 0.65rem;
        border-radius: var(--radius-md);
        transition: all 0.15s ease;
    }

    .btn-check:checked + .pos-method-btn {
        background-color: var(--mint-soft);
        border-color: var(--teal-primary);
        color: var(--teal-dark);
    }

    .pos-quick-cash-btn {
        background-color: var(--pure-white);
        border: 1px solid var(--border-input);
        color: var(--text-body);
        font-size: 0.74rem;
        font-weight: 600;
        padding: 0.25rem 0.55rem;
        border-radius: var(--radius-sm);
    }

    .pos-quick-cash-btn:hover {
        background-color: var(--mint-soft);
        border-color: var(--teal-primary);
        color: var(--teal-dark);
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <!-- Header Kasir -->
    <div class="azka-page-header mb-3">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('penjualan.index') }}" class="btn-azka-icon" title="Kembali ke Riwayat">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h2 class="azka-page-header-title">Kasir Apotek Azka Jaya Farma</h2>
                <p class="azka-page-header-desc">
                    No. Invoice: <span class="azka-code-pill">{{ $nextInvoice }}</span> &bull;
                    Petugas Kasir: <span class="fw-semibold text-dark">{{ auth()->user()->name }}</span>
                </p>
            </div>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('penjualan.index') }}" class="btn btn-azka-secondary btn-sm">
                <i class="bi bi-receipt text-azka"></i>
                <span>Riwayat Penjualan</span>
            </a>
        </div>
    </div>

    <form action="{{ route('penjualan.store') }}" method="POST" id="formPenjualan">
        @csrf
        <input type="hidden" name="nomor_invoice" value="{{ $nextInvoice }}">

        <div class="row g-3 align-items-start">
            <!-- PANEL KIRI: KATALOG OBAT & PENCARIAN CEPAT -->
            <div class="col-12 col-xl-7">
                <div class="azka-card p-3">
                    <!-- Pencarian & Filter Golongan Obat -->
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-md-7">
                            <label for="posSearchInput" class="form-label">Pencarian Obat</label>
                            <div class="input-group pos-search-group">
                                <span class="input-group-text border-end-0">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input
                                    type="text"
                                    id="posSearchInput"
                                    class="form-control border-start-0"
                                    placeholder="Cari nama obat, kode [OBT-xxxx], atau rak..."
                                    autofocus
                                >
                            </div>
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="posGolonganFilter" class="form-label">Filter Golongan Obat</label>
                            <div class="input-group pos-filter-group">
                                <span class="input-group-text border-end-0">
                                    <i class="bi bi-funnel"></i>
                                </span>
                                <select id="posGolonganFilter" class="form-select border-start-0 pos-filter-select" aria-label="Filter Golongan Obat" title="Semua Golongan">
                                    <option value="all" selected>Semua Golongan</option>
                                    @foreach($golongans as $gol)
                                        <option value="{{ $gol }}">{{ $gol }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Grid Kartu Obat -->
                    <div class="row g-2 azka-pos-grid" id="medicineGrid">
                        @forelse($obats as $o)
                            @php
                                $earliestBatch = $o->usableBatches->first();
                                $stokLayak = (int) ($o->stok_layak_jual ?? $o->usableBatches->sum('stok'));
                                $golonganObat = \App\Models\Obat::normalizeGolongan($o->golongan_obat);
                            @endphp
                            <div class="col-12 col-sm-6 col-md-4 medicine-item" data-golongan="{{ $golonganObat }}" data-name="{{ strtolower($o->nama_obat) }}" data-code="{{ strtolower($o->kode_obat) }}" data-rak="{{ strtolower($o->lokasi_rak ?? '') }}">
                                <div class="azka-pos-card h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center gap-1 mb-2">
                                            <span class="azka-code-pill" style="font-size: 0.66rem;">{{ $o->kode_obat }}</span>
                                            <span class="badge {{ $stokLayak <= $o->stok_minimum ? 'badge-stok-menipis' : 'badge-stok-aman' }}" style="font-size: 0.66rem;">
                                                Stok: {{ $stokLayak }} {{ $o->satuan }}
                                            </span>
                                        </div>
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 0.85rem;" title="{{ $o->nama_obat }}">
                                            {{ $o->nama_obat }}
                                        </div>
                                        <div class="text-muted text-truncate mt-1" style="font-size: 0.71rem;" title="{{ $golonganObat }}">
                                            {{ $golonganObat }}
                                        </div>
                                        @if($earliestBatch)
                                            <div class="text-muted font-monospace mt-1 tabular-nums" style="font-size: 0.68rem;" title="Prioritas FEFO">
                                                <i class="bi bi-clock-history me-1"></i>FEFO ED: {{ \Carbon\Carbon::parse($earliestBatch->tanggal_kedaluwarsa)->format('d/m/Y') }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top" style="border-color: var(--border-light) !important;">
                                        <div class="fw-bold text-azka tabular-nums" style="font-size: 0.86rem;">
                                            Rp {{ number_format($o->harga_jual, 0, ',', '.') }}
                                        </div>
                                        <button
                                            type="button"
                                            class="btn btn-azka-primary btn-sm py-1 px-2"
                                            style="font-size: 0.75rem;"
                                            onclick="addToCart({{ json_encode([
                                                'id' => $o->id,
                                                'nama_obat' => $o->nama_obat,
                                                'kode_obat' => $o->kode_obat,
                                                'satuan' => $o->satuan,
                                                'harga_jual' => (float)$o->harga_jual,
                                                'total_stok' => $stokLayak,
                                                'earliest_batch' => $earliestBatch ? $earliestBatch->nomor_batch : '-'
                                            ]) }})"
                                        >
                                            <i class="bi bi-plus-lg"></i>
                                            <span>Tambah</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="azka-empty-state">
                                    <div class="azka-empty-state-icon"><i class="bi bi-capsule-pill"></i></div>
                                    <div class="azka-empty-state-title">Stok Layak Jual Kosong</div>
                                    <p class="azka-empty-state-desc">Tidak ada persediaan obat layak jual saat ini.</p>
                                </div>
                            </div>
                        @endforelse
                        <div class="col-12 d-none" id="posEmptyFilterState">
                            <div class="azka-empty-state py-4">
                                <div class="azka-empty-state-icon"><i class="bi bi-search"></i></div>
                                <div class="azka-empty-state-title">Obat Tidak Ditemukan</div>
                                <p class="azka-empty-state-desc">Tidak ada obat yang cocok dengan pencarian atau filter golongan yang dipilih.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PANEL KANAN: KERANJANG KASIR & CHECKOUT PEMBAYARAN -->
            <div class="col-12 col-xl-5">
                <div class="azka-card">
                    <div class="azka-panel-header">
                        <div class="azka-panel-header-title">
                            <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                                <i class="bi bi-cart3"></i>
                            </div>
                            <h6>Keranjang Penjualan</h6>
                        </div>
                        <span class="azka-badge azka-badge-success tabular-nums" id="itemCountBadge">0 Item</span>
                    </div>

                    <div class="p-3">
                        <!-- Identitas Pelanggan -->
                        <div class="mb-3">
                            <label for="nama_pelanggan" class="form-label">Nama Pelanggan (Pasien / Pembeli)</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input
                                    type="text"
                                    name="nama_pelanggan"
                                    id="nama_pelanggan"
                                    class="form-control"
                                    placeholder="Pelanggan Umum / Resep Dr. ..."
                                    value="{{ old('nama_pelanggan', 'Pelanggan Umum') }}"
                                >
                            </div>
                        </div>

                        <!-- Tabel Item Keranjang -->
                        <div class="table-responsive border rounded-3 mb-3 azka-pos-cart-scroll" style="max-height: 245px; overflow-y: auto;">
                            <table class="table table-azka table-sm align-middle mb-0" id="cartTable">
                                <thead>
                                    <tr>
                                        <th>Obat</th>
                                        <th style="width: 100px;" class="text-center">Qty</th>
                                        <th style="width: 110px;" class="text-end">Subtotal</th>
                                        <th style="width: 36px;" class="text-center">#</th>
                                    </tr>
                                </thead>
                                <tbody id="cartTableBody">
                                    <tr id="emptyCartRow">
                                        <td colspan="4" class="text-center py-4 text-muted small">
                                            <i class="bi bi-cart-x fs-4 d-block mb-1 text-secondary"></i>
                                            Keranjang masih kosong. Pilih obat di sebelah kiri.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Hidden Inputs for Form Submission -->
                        <div id="hiddenInputsContainer"></div>

                        <!-- Rincian Biaya & Perhitungan Kembalian -->
                        <div class="p-3 rounded-3 border bg-light mb-3">
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">Subtotal Belanja</span>
                                <span class="fw-bold text-dark tabular-nums" id="subtotalDisplay">Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 small">
                                <span class="text-muted">Potongan Diskon (Rp)</span>
                                <input
                                    type="number"
                                    name="diskon"
                                    id="diskonInput"
                                    class="form-control form-control-sm text-end tabular-nums"
                                    style="max-width: 130px;"
                                    min="0"
                                    value="0"
                                    oninput="updatePaymentCalculation()"
                                >
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                                <span class="fw-bold text-dark">Total Tagihan</span>
                                <span class="fw-bold text-azka fs-5 tabular-nums" id="totalBayarDisplay">Rp 0</span>
                            </div>
                        </div>

                        <!-- Metode Pembayaran -->
                        <div class="mb-3">
                            <label class="form-label">Metode Pembayaran</label>
                            <div class="d-flex gap-2">
                                <input type="radio" class="btn-check" name="metode_pembayaran" id="payTunai" value="tunai" checked onchange="handlePaymentMethodChange()">
                                <label class="btn pos-method-btn flex-fill text-center" for="payTunai">
                                    <i class="bi bi-cash me-1"></i> Tunai
                                </label>

                                <input type="radio" class="btn-check" name="metode_pembayaran" id="payTransfer" value="transfer" onchange="handlePaymentMethodChange()">
                                <label class="btn pos-method-btn flex-fill text-center" for="payTransfer">
                                    <i class="bi bi-bank me-1"></i> Transfer
                                </label>

                                <input type="radio" class="btn-check" name="metode_pembayaran" id="payQris" value="qris" onchange="handlePaymentMethodChange()">
                                <label class="btn pos-method-btn flex-fill text-center" for="payQris">
                                    <i class="bi bi-qr-code-scan me-1"></i> QRIS
                                </label>
                            </div>
                        </div>

                        <!-- Panel Pembayaran Tunai (Nominal Diterima & Kembalian) -->
                        <div id="tunaiPaymentSection" class="mb-3">
                            <label for="jumlahDiterimaInput" class="form-label">
                                Uang Diterima dari Pembeli (Rp) <span class="text-danger">*</span>
                            </label>
                            <input
                                type="number"
                                name="jumlah_diterima"
                                id="jumlahDiterimaInput"
                                class="form-control form-control-lg fw-bold text-dark tabular-nums mb-2"
                                placeholder="0"
                                min="0"
                                required
                                oninput="updatePaymentCalculation()"
                            >
                            <!-- Quick Cash Buttons -->
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <button type="button" class="pos-quick-cash-btn" onclick="setUangPas()">Uang Pas</button>
                                <button type="button" class="pos-quick-cash-btn" onclick="setNominalDiterima(10000)">10rb</button>
                                <button type="button" class="pos-quick-cash-btn" onclick="setNominalDiterima(20000)">20rb</button>
                                <button type="button" class="pos-quick-cash-btn" onclick="setNominalDiterima(50000)">50rb</button>
                                <button type="button" class="pos-quick-cash-btn" onclick="setNominalDiterima(100000)">100rb</button>
                            </div>
                            <div class="p-2 rounded-3 d-flex justify-content-between align-items-center" style="background-color: var(--mint-soft); border: 1px solid var(--mint-border);">
                                <span class="small fw-semibold text-azka">Kembalian</span>
                                <span class="fw-bold text-azka fs-6 tabular-nums" id="kembalianDisplay">Rp 0</span>
                            </div>
                        </div>

                        <!-- Catatan Transaksi -->
                        <div class="mb-3">
                            <input
                                type="text"
                                name="catatan"
                                class="form-control form-control-sm"
                                placeholder="Catatan transaksi (opsional)..."
                            >
                        </div>

                        <!-- Tombol Selesaikan Transaksi -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-azka-primary py-2" id="btnSubmitPenjualan" disabled>
                                <i class="bi bi-check2-circle"></i>
                                <span>Selesaikan Transaksi &amp; Cetak Struk</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    let cart = [];

    function applyMedicineFilters() {
        const query = document.getElementById('posSearchInput').value.toLowerCase().trim();
        const golonganSelect = document.getElementById('posGolonganFilter');
        const selectedGolongan = golonganSelect ? golonganSelect.value : 'all';
        const items = document.querySelectorAll('.medicine-item');
        let visibleCount = 0;

        if (golonganSelect) {
            const selectedText = golonganSelect.options[golonganSelect.selectedIndex]?.text || 'Semua Golongan';
            golonganSelect.title = selectedText;
        }

        items.forEach(item => {
            const name = item.dataset.name || '';
            const code = item.dataset.code || '';
            const rak = item.dataset.rak || '';
            const golMatch = (selectedGolongan === 'all' || item.dataset.golongan === selectedGolongan);
            const searchMatch = (!query || name.includes(query) || code.includes(query) || rak.includes(query));
            const isVisible = (golMatch && searchMatch);
            item.style.display = isVisible ? 'block' : 'none';
            if (isVisible) visibleCount++;
        });

        const emptyState = document.getElementById('posEmptyFilterState');
        if (emptyState && items.length > 0) {
            emptyState.classList.toggle('d-none', visibleCount > 0);
        }
    }

    document.getElementById('posSearchInput').addEventListener('input', applyMedicineFilters);
    document.getElementById('posGolonganFilter').addEventListener('change', applyMedicineFilters);

    function addToCart(obat) {
        const existing = cart.find(i => i.id === obat.id);

        if (existing) {
            if (existing.qty + 1 > obat.total_stok) {
                alert('Jumlah melebihi stok yang tersedia (' + obat.total_stok + ' ' + obat.satuan + ')!');
                return;
            }
            existing.qty += 1;
        } else {
            cart.push({
                id: obat.id,
                nama_obat: obat.nama_obat,
                satuan: obat.satuan,
                harga_jual: obat.harga_jual,
                total_stok: obat.total_stok,
                earliest_batch: obat.earliest_batch,
                qty: 1
            });
        }

        renderCart();
    }

    function updateQty(id, newQty) {
        const item = cart.find(i => i.id === id);
        if (!item) return;

        newQty = parseInt(newQty, 10);
        if (isNaN(newQty) || newQty <= 0) {
            removeFromCart(id);
            return;
        }

        if (newQty > item.total_stok) {
            alert('Stok tidak mencukupi! Maksimal tersedia: ' + item.total_stok + ' ' + item.satuan);
            item.qty = item.total_stok;
        } else {
            item.qty = newQty;
        }

        renderCart();
    }

    function removeFromCart(id) {
        cart = cart.filter(i => i.id !== id);
        renderCart();
    }

    function renderCart() {
        const tbody = document.getElementById('cartTableBody');
        const hiddenContainer = document.getElementById('hiddenInputsContainer');
        const badge = document.getElementById('itemCountBadge');
        const submitBtn = document.getElementById('btnSubmitPenjualan');

        tbody.innerHTML = '';
        hiddenContainer.innerHTML = '';

        if (cart.length === 0) {
            tbody.innerHTML = `
                <tr id="emptyCartRow">
                    <td colspan="4" class="text-center py-4 text-muted small">
                        <i class="bi bi-cart-x fs-4 d-block mb-1 text-secondary"></i>
                        Keranjang masih kosong. Pilih obat di sebelah kiri.
                    </td>
                </tr>
            `;
            badge.innerText = '0 Item';
            submitBtn.disabled = true;
            updatePaymentCalculation();
            return;
        }

        let totalQty = 0;

        cart.forEach((item, index) => {
            totalQty += item.qty;
            const subtotal = item.qty * item.harga_jual;

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <div class="fw-semibold text-dark small text-truncate" style="max-width: 145px;">${item.nama_obat}</div>
                    <div class="text-muted tabular-nums" style="font-size: 0.68rem;">@ Rp ${item.harga_jual.toLocaleString('id-ID')} &bull; FEFO</div>
                </td>
                <td class="text-center">
                    <div class="input-group input-group-sm justify-content-center" style="width: 82px; margin: 0 auto;">
                        <button type="button" class="btn btn-outline-secondary px-1 py-0" onclick="updateQty(${item.id}, ${item.qty - 1})">-</button>
                        <input type="text" class="form-control text-center p-0 tabular-nums" value="${item.qty}" onchange="updateQty(${item.id}, this.value)" style="max-width: 34px; font-size: 0.8rem;">
                        <button type="button" class="btn btn-outline-secondary px-1 py-0" onclick="updateQty(${item.id}, ${item.qty + 1})">+</button>
                    </div>
                </td>
                <td class="text-end fw-semibold text-dark small tabular-nums">
                    Rp ${subtotal.toLocaleString('id-ID')}
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeFromCart(${item.id})" title="Hapus">
                        <i class="bi bi-x-circle"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);

            hiddenContainer.innerHTML += `
                <input type="hidden" name="items[${index}][obat_id]" value="${item.id}">
                <input type="hidden" name="items[${index}][jumlah]" value="${item.qty}">
                <input type="hidden" name="items[${index}][harga_satuan]" value="${item.harga_jual}">
                <input type="hidden" name="items[${index}][batch_obat_id]" value="auto">
            `;
        });

        badge.innerText = totalQty + ' Unit';
        submitBtn.disabled = false;
        updatePaymentCalculation();
    }

    function updatePaymentCalculation() {
        let subtotal = 0;
        cart.forEach(item => {
            subtotal += (item.qty * item.harga_jual);
        });

        const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
        const totalBayar = Math.max(0, subtotal - diskon);

        document.getElementById('subtotalDisplay').innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
        document.getElementById('totalBayarDisplay').innerText = 'Rp ' + totalBayar.toLocaleString('id-ID');

        const isTunai = document.getElementById('payTunai').checked;
        const inputDiterima = document.getElementById('jumlahDiterimaInput');
        let diterima = parseFloat(inputDiterima.value) || 0;

        if (!isTunai) {
            diterima = totalBayar;
            inputDiterima.value = totalBayar;
        }

        const kembalian = Math.max(0, diterima - totalBayar);
        document.getElementById('kembalianDisplay').innerText = 'Rp ' + kembalian.toLocaleString('id-ID');
    }

    function handlePaymentMethodChange() {
        const isTunai = document.getElementById('payTunai').checked;
        const section = document.getElementById('tunaiPaymentSection');
        if (isTunai) {
            section.style.display = 'block';
            document.getElementById('jumlahDiterimaInput').value = '';
        } else {
            section.style.display = 'none';
        }
        updatePaymentCalculation();
    }

    function setUangPas() {
        let subtotal = 0;
        cart.forEach(item => subtotal += (item.qty * item.harga_jual));
        const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
        const total = Math.max(0, subtotal - diskon);
        document.getElementById('jumlahDiterimaInput').value = total;
        updatePaymentCalculation();
    }

    function setNominalDiterima(nominal) {
        document.getElementById('jumlahDiterimaInput').value = nominal;
        updatePaymentCalculation();
    }

    document.getElementById('formPenjualan').addEventListener('submit', function(e) {
        if (cart.length === 0) {
            e.preventDefault();
            alert('Keranjang belanja kosong! Pilih minimal 1 item obat.');
            return;
        }

        const isTunai = document.getElementById('payTunai').checked;
        if (isTunai) {
            let subtotal = 0;
            cart.forEach(item => subtotal += (item.qty * item.harga_jual));
            const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
            const total = Math.max(0, subtotal - diskon);
            const diterima = parseFloat(document.getElementById('jumlahDiterimaInput').value) || 0;

            if (diterima < total) {
                e.preventDefault();
                alert('Nominal uang diterima (Rp ' + diterima.toLocaleString('id-ID') + ') kurang dari total tagihan (Rp ' + total.toLocaleString('id-ID') + ')!');
                document.getElementById('jumlahDiterimaInput').focus();
            }
        }
    });
</script>
@endpush
