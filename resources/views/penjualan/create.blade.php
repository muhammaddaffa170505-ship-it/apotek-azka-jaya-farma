@extends('layouts.app')

@section('title', 'Kasir Penjualan Baru (POS)')
@section('page_title', 'Kasir Penjualan (Point of Sale)')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Kasir -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
        <div class="d-flex align-items-center">
            <a href="{{ route('penjualan.index') }}" class="btn btn-sm btn-light border me-3" title="Kembali ke Riwayat">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h5 class="fw-bold mb-0 text-dark">Kasir Apotek Azka Jaya Farma</h5>
                <small class="text-muted">
                    No. Invoice: <span class="font-monospace fw-bold text-dark">{{ $nextInvoice }}</span> &bull; 
                    Petugas Kasir: <span class="fw-semibold text-dark">{{ auth()->user()->name }}</span>
                </small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('penjualan.index') }}" class="btn btn-light btn-sm border shadow-sm">
                <i class="bi bi-receipt me-1"></i> Riwayat Penjualan
            </a>
        </div>
    </div>

    <form action="{{ route('penjualan.store') }}" method="POST" id="formPenjualan">
        @csrf
        <input type="hidden" name="nomor_invoice" value="{{ $nextInvoice }}">

        <div class="row g-3">
            <!-- PANEL KIRI: KATALOG OBAT & PENCARIAN CEPAT -->
            <div class="col-12 col-xl-7">
                <div class="card-azka p-3 mb-3">
                    <!-- Search Input & Kategori -->
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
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

                    <!-- Filter Kategori Pill -->
                    <div class="d-flex flex-wrap gap-1 mb-3" id="categoryFilterContainer">
                        <button type="button" class="btn btn-sm btn-azka-primary active-category-btn" data-category="all" onclick="filterByCategory('all', this)">
                            Semua Sediaan
                        </button>
                        @foreach($kategoris as $k)
                            <button type="button" class="btn btn-sm btn-light border" data-category="{{ $k->id }}" onclick="filterByCategory('{{ $k->id }}', this)">
                                {{ $k->nama_kategori }}
                            </button>
                        @endforeach
                    </div>

                    <!-- Grid Kartu Obat -->
                    <div class="row g-2" id="medicineGrid" style="max-height: 580px; overflow-y: auto;">
                        @forelse($obats as $o)
                            @php
                                $earliestBatch = $o->batches->first();
                            @endphp
                            <div class="col-12 col-sm-6 col-md-4 medicine-item" data-category="{{ $o->kategori_id }}" data-name="{{ strtolower($o->nama_obat) }}" data-code="{{ strtolower($o->kode_obat) }}">
                                <div class="card h-100 border shadow-sm p-2 d-flex flex-column justify-content-between" style="border-radius: 8px; transition: transform 0.15s, box-shadow 0.15s;">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <span class="badge bg-secondary-subtle text-dark font-monospace" style="font-size: 0.65rem;">
                                                {{ $o->kode_obat }}
                                            </span>
                                            <span class="badge bg-{{ $o->total_stok <= $o->stok_minimum ? 'warning' : 'success' }}-subtle text-{{ $o->total_stok <= $o->stok_minimum ? 'warning' : 'success' }}" style="font-size: 0.65rem;">
                                                Stok: {{ $o->total_stok }} {{ $o->satuan }}
                                            </span>
                                        </div>
                                        <div class="fw-bold text-dark text-truncate small" title="{{ $o->nama_obat }}">
                                            {{ $o->nama_obat }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.7rem;">
                                            {{ $o->kategori->nama_kategori ?? '-' }} &bull; {{ $o->golongan_obat }}
                                        </div>
                                        @if($earliestBatch)
                                            <div class="text-secondary font-monospace" style="font-size: 0.65rem;" title="Alokasi FEFO">
                                                <i class="bi bi-clock-history me-1"></i>ED: {{ \Carbon\Carbon::parse($earliestBatch->tanggal_kedaluwarsa)->format('d/m/Y') }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                        <div class="fw-bold text-success" style="font-size: 0.85rem;">
                                            Rp {{ number_format($o->harga_jual, 0, ',', '.') }}
                                        </div>
                                        <button 
                                            type="button" 
                                            class="btn btn-sm btn-azka-primary py-1 px-2" 
                                            style="font-size: 0.75rem;"
                                            onclick="addToCart({{ json_encode([
                                                'id' => $o->id,
                                                'nama_obat' => $o->nama_obat,
                                                'kode_obat' => $o->kode_obat,
                                                'satuan' => $o->satuan,
                                                'harga_jual' => (float)$o->harga_jual,
                                                'total_stok' => (int)$o->total_stok,
                                                'earliest_batch' => $earliestBatch ? $earliestBatch->nomor_batch : '-'
                                            ]) }})"
                                        >
                                            <i class="bi bi-plus-lg"></i> Tambah
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-center py-5 text-muted">
                                <i class="bi bi-capsule-pill fs-1 d-block mb-2 text-secondary"></i>
                                Tidak ada persediaan obat dengan stok aktif saat ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- PANEL KANAN: KERANJANG KASIR & CHECKOUT PEMBAYARAN -->
            <div class="col-12 col-xl-5">
                <div class="card-azka p-3 mb-3">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-cart3 text-success me-2"></i> Keranjang Penjualan</span>
                        <span class="badge bg-light text-dark border" id="itemCountBadge">0 Item</span>
                    </h6>

                    <!-- Identitas Pelanggan -->
                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label small fw-semibold text-dark mb-1">
                            Nama Pelanggan (Pasien / Pembeli)
                        </label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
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
                    <div class="table-responsive mb-3" style="max-height: 250px; overflow-y: auto;">
                        <table class="table table-sm table-bordered align-middle mb-0" id="cartTable">
                            <thead class="table-light small">
                                <tr>
                                    <th>Obat</th>
                                    <th style="width: 100px;" class="text-center">Qty</th>
                                    <th style="width: 110px;" class="text-end">Subtotal</th>
                                    <th style="width: 35px;" class="text-center">#</th>
                                </tr>
                            </thead>
                            <tbody id="cartTableBody">
                                <tr id="emptyCartRow">
                                    <td colspan="4" class="text-center py-4 text-muted small">
                                        <i class="bi bi-cart-x fs-3 d-block mb-1 text-secondary"></i>
                                        Keranjang masih kosong. Pilih obat di sebelah kiri.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Hidden Inputs for Form Submission -->
                    <div id="hiddenInputsContainer"></div>

                    <!-- Rincian Biaya & Perhitungan Kembalian -->
                    <div class="bg-light p-3 rounded-3 border mb-3">
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">Subtotal Belanja:</span>
                            <span class="fw-bold text-dark" id="subtotalDisplay">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span class="text-muted">Potongan Diskon (Rp):</span>
                            <input 
                                type="number" 
                                name="diskon" 
                                id="diskonInput" 
                                class="form-control form-control-sm text-end" 
                                style="max-width: 130px;" 
                                min="0" 
                                value="0"
                                oninput="updatePaymentCalculation()"
                            >
                        </div>
                        <div class="d-flex justify-content-between border-top pt-2 mt-2">
                            <span class="fw-bold text-dark fs-6">Total Tagihan:</span>
                            <span class="fw-extrabold text-success fs-5" id="totalBayarDisplay">Rp 0</span>
                        </div>
                    </div>

                    <!-- Metode Pembayaran -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Metode Pembayaran</label>
                        <div class="d-flex gap-2">
                            <input type="radio" class="btn-check" name="metode_pembayaran" id="payTunai" value="tunai" checked onchange="handlePaymentMethodChange()">
                            <label class="btn btn-sm btn-outline-success flex-fill" for="payTunai">
                                <i class="bi bi-cash me-1"></i> Tunai (Cash)
                            </label>

                            <input type="radio" class="btn-check" name="metode_pembayaran" id="payTransfer" value="transfer" onchange="handlePaymentMethodChange()">
                            <label class="btn btn-sm btn-outline-primary flex-fill" for="payTransfer">
                                <i class="bi bi-bank me-1"></i> Transfer
                            </label>

                            <input type="radio" class="btn-check" name="metode_pembayaran" id="payQris" value="qris" onchange="handlePaymentMethodChange()">
                            <label class="btn btn-sm btn-outline-info flex-fill" for="payQris">
                                <i class="bi bi-qr-code-scan me-1"></i> QRIS
                            </label>
                        </div>
                    </div>

                    <!-- Panel Pembayaran Tunai (Nominal Diterima & Kembalian) -->
                    <div id="tunaiPaymentSection" class="mb-3">
                        <label for="jumlah_diterima" class="form-label small fw-semibold text-dark mb-1">
                            Uang Diterima dari Pembeli (Rp) <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="number" 
                            name="jumlah_diterima" 
                            id="jumlahDiterimaInput" 
                            class="form-control form-control-lg fw-bold text-dark mb-2" 
                            placeholder="0" 
                            min="0"
                            required
                            oninput="updatePaymentCalculation()"
                        >
                        <!-- Quick Cash Buttons -->
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setUangPas()">Uang Pas</button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setNominalDiterima(10000)">10rb</button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setNominalDiterima(20000)">20rb</button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setNominalDiterima(50000)">50rb</button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.75rem;" onclick="setNominalDiterima(100000)">100rb</button>
                        </div>
                        <div class="p-2 bg-success-subtle rounded border border-success-subtle d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold text-success">Kembalian:</span>
                            <span class="fw-extrabold text-success fs-6" id="kembalianDisplay">Rp 0</span>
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
                        <button type="submit" class="btn btn-azka-primary py-2 fw-semibold" id="btnSubmitPenjualan" disabled>
                            <i class="bi bi-check2-circle me-1"></i> Selesaikan Transaksi & Cetak Struk
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    // State Keranjang Belanja
    let cart = [];

    // Filter Pencarian Obat
    document.getElementById('posSearchInput').addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        const items = document.querySelectorAll('.medicine-item');

        items.forEach(item => {
            const name = item.dataset.name;
            const code = item.dataset.code;
            if (name.includes(query) || code.includes(query)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    });

    // Filter Kategori
    function filterByCategory(catId, btn) {
        document.querySelectorAll('#categoryFilterContainer button').forEach(b => {
            b.classList.remove('btn-azka-primary');
            b.classList.add('btn-light');
        });
        btn.classList.remove('btn-light');
        btn.classList.add('btn-azka-primary');

        const items = document.querySelectorAll('.medicine-item');
        items.forEach(item => {
            if (catId === 'all' || item.dataset.category === catId) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }

    // Tambah ke Keranjang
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

    // Update Kuantitas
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

    // Hapus dari Keranjang
    function removeFromCart(id) {
        cart = cart.filter(i => i.id !== id);
        renderCart();
    }

    // Render Tabel Keranjang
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
                        <i class="bi bi-cart-x fs-3 d-block mb-1 text-secondary"></i>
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
                    <div class="fw-semibold text-dark small text-truncate" style="max-width: 140px;">${item.nama_obat}</div>
                    <div class="text-muted" style="font-size: 0.65rem;">@ Rp ${item.harga_jual.toLocaleString('id-ID')} &bull; FEFO</div>
                </td>
                <td class="text-center">
                    <div class="input-group input-group-sm justify-content-center" style="width: 80px; margin: 0 auto;">
                        <button type="button" class="btn btn-outline-secondary px-1 py-0" onclick="updateQty(${item.id}, ${item.qty - 1})">-</button>
                        <input type="text" class="form-control text-center p-0" value="${item.qty}" onchange="updateQty(${item.id}, this.value)" style="max-width: 35px; font-size: 0.8rem;">
                        <button type="button" class="btn btn-outline-secondary px-1 py-0" onclick="updateQty(${item.id}, ${item.qty + 1})">+</button>
                    </div>
                </td>
                <td class="text-end fw-semibold text-dark small">
                    Rp ${subtotal.toLocaleString('id-ID')}
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeFromCart(${item.id})">
                        <i class="bi bi-x-circle"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);

            // Generate Hidden Inputs for POST submission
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

    // Kalkulasi Total & Kembalian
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

    // Ganti Metode Pembayaran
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

    // Shortcut Uang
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

    // Validasi Submit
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
