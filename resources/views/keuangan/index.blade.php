@extends('layouts.app')

@section('title', 'Manajemen Keuangan & Arus Kas')
@section('page_title', 'Buku Kas & Keuangan Apotek')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Manajemen Arus Kas & Keuangan</h5>
            <p class="text-muted small mb-0">Buku kas besar apotek, rekapitulasi penerimaan penjualan, pembayaran faktur PBF, dan beban operasional toko.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-azka-primary shadow-sm" onclick="openCreateModal('pemasukan')">
                <i class="bi bi-plus-circle me-1"></i> Catat Pemasukan Kas
            </button>
            <button type="button" class="btn btn-light border shadow-sm text-danger" onclick="openCreateModal('pengeluaran')">
                <i class="bi bi-dash-circle me-1"></i> Catat Pengeluaran Kas
            </button>
            <a href="{{ route('keuangan.cetak', request()->query()) }}" target="_blank" class="btn btn-light border shadow-sm">
                <i class="bi bi-printer me-1"></i> Cetak Rekap Kas
            </a>
        </div>
    </div>

    <!-- Metrik Keuangan Ringkas -->
    <div class="row g-3 mb-4">
        <!-- Total Pemasukan -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-success border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-success fw-bold">Total Pemasukan Kas</div>
                        <div class="stat-value text-success fs-5">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Penjualan & pendapatan lain</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-arrow-down-left-circle-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Pengeluaran -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget border-start border-danger border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title text-danger fw-bold">Total Pengeluaran Kas</div>
                        <div class="stat-value text-danger fs-5">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</div>
                        <div class="stat-desc text-muted small">Faktur PBF & beban operasional</div>
                    </div>
                    <div class="stat-icon-wrapper bg-danger-subtle text-danger">
                        <i class="bi bi-arrow-up-right-circle-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Saldo Bersih (Net Cash Flow) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Arus Kas Bersih (Net)</div>
                        <div class="stat-value {{ $saldoBersih >= 0 ? 'text-success' : 'text-danger' }} fs-5">
                            Rp {{ number_format($saldoBersih, 0, ',', '.') }}
                        </div>
                        <div class="stat-desc text-muted small">Pemasukan dikurangi pengeluaran</div>
                    </div>
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Saldo Kas Fisik vs Bank -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Alokasi Saldo Kas</div>
                        <div class="small fw-bold text-dark mt-1">
                            Kas Tunai: <span class="text-success">Rp {{ number_format($saldoTunai, 0, ',', '.') }}</span>
                        </div>
                        <div class="small fw-bold text-dark">
                            Bank / TF: <span class="text-primary">Rp {{ number_format($saldoTransfer, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="stat-icon-wrapper bg-info-subtle text-info">
                        <i class="bi bi-bank"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian Arus Kas -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('keuangan.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Cari Kode / Keterangan</label>
                    <input 
                        type="text" 
                        name="search" 
                        class="form-control" 
                        placeholder="Contoh: KAS-IN, Listrik, Sewa..." 
                        value="{{ request('search') }}"
                    >
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Jenis Kas</label>
                    <select name="jenis" class="form-select">
                        <option value="">-- Semua Jenis --</option>
                        <option value="pemasukan" {{ request('jenis') === 'pemasukan' ? 'selected' : '' }}>Pemasukan (+)</option>
                        <option value="pengeluaran" {{ request('jenis') === 'pengeluaran' ? 'selected' : '' }}>Pengeluaran (-)</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Metode Bayar</label>
                    <select name="metode_pembayaran" class="form-select">
                        <option value="">-- Semua Metode --</option>
                        <option value="tunai" {{ request('metode_pembayaran') === 'tunai' ? 'selected' : '' }}>Tunai (Cash)</option>
                        <option value="transfer" {{ request('metode_pembayaran') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control" value="{{ request('dari_tanggal') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control" value="{{ request('sampai_tanggal') }}">
                </div>
                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100" title="Terapkan Filter">
                        <i class="bi bi-funnel"></i>
                    </button>
                    @if(request()->hasAny(['search', 'jenis', 'metode_pembayaran', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('keuangan.index') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Buku Kas Besar -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 140px;">Waktu & Tanggal</th>
                        <th style="width: 170px;">Kode Transaksi</th>
                        <th>Kategori Kas</th>
                        <th>Keterangan / Deskripsi</th>
                        <th>Metode</th>
                        <th class="text-end">Pemasukan (+)</th>
                        <th class="text-end">Pengeluaran (-)</th>
                        <th>Petugas</th>
                        <th class="text-center" style="width: 90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksis as $t)
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark">{{ $t->tanggal->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $t->created_at->format('H:i') }} WIB</small>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-dark font-monospace" style="font-size: 0.75rem;">
                                    {{ $t->kode_transaksi }}
                                </span>
                                @if($t->referensi_tipe === 'penjualan')
                                    <div><a href="{{ route('penjualan.show', $t->referensi_id) }}" class="small text-decoration-none text-primary"><i class="bi bi-cart me-1"></i>POS #{{ $t->referensi_id }}</a></div>
                                @elseif($t->referensi_tipe === 'pembelian')
                                    <div><a href="{{ route('pembelian.show', $t->referensi_id) }}" class="small text-decoration-none text-info"><i class="bi bi-bag me-1"></i>Faktur #{{ $t->referensi_id }}</a></div>
                                @else
                                    <div class="text-muted" style="font-size: 0.7rem;">Operasional Manual</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light border text-dark">
                                    {{ ucwords(str_replace('_', ' ', $t->kategori)) }}
                                </span>
                            </td>
                            <td>
                                <div class="text-dark small" style="max-width: 250px;">{{ $t->keterangan }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light border text-uppercase" style="font-size: 0.7rem;">
                                    {{ $t->metode_pembayaran }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($t->jenis === 'pemasukan')
                                    <span class="fw-bold text-success fs-6">
                                        +Rp {{ number_format($t->nominal, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($t->jenis === 'pengeluaran')
                                    <span class="fw-bold text-danger fs-6">
                                        -Rp {{ number_format($t->nominal, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">{{ $t->user->name ?? 'Sistem' }}</div>
                                <span class="badge {{ ($t->user->role ?? '') === 'pemilik' ? 'badge-role-pemilik' : 'badge-role-kasir' }}" style="font-size: 0.65rem;">
                                    {{ ucfirst($t->user->role ?? 'Sistem') }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($t->referensi_tipe === 'manual')
                                    <div class="btn-group btn-group-sm">
                                        <button 
                                            type="button" 
                                            class="btn btn-light border text-primary" 
                                            title="Ubah Transaksi Kas"
                                            onclick="openEditModal({{ json_encode($t) }})"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        @if(auth()->user()->role === 'pemilik')
                                            <button 
                                                type="button" 
                                                class="btn btn-light border text-danger" 
                                                title="Hapus Transaksi Kas"
                                                onclick="openConfirmDelete('{{ route('keuangan.destroy', $t->id) }}', 'Apakah Anda yakin ingin menghapus catatan transaksi kas {{ $t->kode_transaksi }} sebesar Rp {{ number_format($t->nominal, 0, ',', '.') }}?')"
                                            >
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <span class="badge bg-light text-muted border" title="Terkunci otomatis dari modul transaksi">
                                        <i class="bi bi-lock-fill"></i> Otomatis
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-wallet2 fs-1 d-block mb-2 text-secondary"></i>
                                    Tidak ada catatan arus kas keuangan yang sesuai dengan filter pencarian.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transaksis->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $transaksis->firstItem() }}</strong> sampai <strong>{{ $transaksis->lastItem() }}</strong> dari <strong>{{ $transaksis->total() }}</strong> catatan kas
                </div>
                <div>
                    {{ $transaksis->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Modal Tambah Arus Kas Manual -->
<div class="modal fade" id="modalTambahKeuangan" tabindex="-1" aria-labelledby="modalTambahKeuanganLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('keuangan.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="modalTambahKeuanganLabel">
                        <i class="bi bi-wallet2 text-success me-2"></i> <span id="modalTitleText">Catat Transaksi Kas</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Jenis Transaksi (Hidden / Radio) -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Jenis Transaksi Kas <span class="text-danger">*</span></label>
                        <div class="d-flex gap-2">
                            <input type="radio" class="btn-check" name="jenis" id="modalJenisMasuk" value="pemasukan" onchange="updateKategoriOptions()">
                            <label class="btn btn-outline-success flex-fill" for="modalJenisMasuk">
                                <i class="bi bi-plus-circle me-1"></i> Pemasukan (+)
                            </label>

                            <input type="radio" class="btn-check" name="jenis" id="modalJenisKeluar" value="pengeluaran" onchange="updateKategoriOptions()">
                            <label class="btn btn-outline-danger flex-fill" for="modalJenisKeluar">
                                <i class="bi bi-dash-circle me-1"></i> Pengeluaran (-)
                            </label>
                        </div>
                    </div>

                    <!-- Kategori Transaksi -->
                    <div class="mb-3">
                        <label for="create_kategori" class="form-label fw-semibold text-dark">
                            Kategori Kas <span class="text-danger">*</span>
                        </label>
                        <select name="kategori" id="create_kategori" class="form-select" required>
                            <!-- Opsi diisi via JS -->
                        </select>
                    </div>

                    <!-- Nominal Uang -->
                    <div class="mb-3">
                        <label for="create_nominal" class="form-label fw-semibold text-dark">
                            Nominal (Rp) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold">Rp</span>
                            <input 
                                type="number" 
                                name="nominal" 
                                id="create_nominal" 
                                class="form-control form-control-lg fw-bold" 
                                placeholder="0" 
                                min="100" 
                                required
                            >
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="create_tanggal" class="form-label fw-semibold text-dark">
                                Tanggal <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="date" 
                                name="tanggal" 
                                id="create_tanggal" 
                                class="form-control" 
                                value="{{ date('Y-m-d') }}" 
                                required
                            >
                        </div>
                        <div class="col-6">
                            <label for="create_metode" class="form-label fw-semibold text-dark">
                                Metode Kas <span class="text-danger">*</span>
                            </label>
                            <select name="metode_pembayaran" id="create_metode" class="form-select" required>
                                <option value="tunai">Tunai (Cash)</option>
                                <option value="transfer">Transfer Bank</option>
                            </select>
                        </div>
                    </div>

                    <!-- Keterangan -->
                    <div class="mb-3">
                        <label for="create_keterangan" class="form-label fw-semibold text-dark">
                            Keterangan / Keperluan Transaksi <span class="text-danger">*</span>
                        </label>
                        <textarea 
                            name="keterangan" 
                            id="create_keterangan" 
                            rows="3" 
                            class="form-control" 
                            placeholder="Contoh: Pembayaran tagihan listrik & air bulan berjalan..." 
                            required
                        ></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4">
                        <i class="bi bi-check-circle-fill me-1"></i> Simpan Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Arus Kas Manual -->
<div class="modal fade" id="modalEditKeuangan" tabindex="-1" aria-labelledby="modalEditKeuanganLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="formEditKeuangan" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="modalEditKeuanganLabel">
                        <i class="bi bi-pencil-square text-primary me-2"></i> Ubah Transaksi Kas Manual
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_kategori" class="form-label fw-semibold text-dark">
                            Kategori Kas <span class="text-danger">*</span>
                        </label>
                        <select name="kategori" id="edit_kategori" class="form-select" required>
                            <!-- Diisi via JS -->
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit_nominal" class="form-label fw-semibold text-dark">
                            Nominal (Rp) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold">Rp</span>
                            <input 
                                type="number" 
                                name="nominal" 
                                id="edit_nominal" 
                                class="form-control form-control-lg fw-bold" 
                                min="100" 
                                required
                            >
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="edit_tanggal" class="form-label fw-semibold text-dark">
                                Tanggal <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="date" 
                                name="tanggal" 
                                id="edit_tanggal" 
                                class="form-control" 
                                required
                            >
                        </div>
                        <div class="col-6">
                            <label for="edit_metode" class="form-label fw-semibold text-dark">
                                Metode Kas <span class="text-danger">*</span>
                            </label>
                            <select name="metode_pembayaran" id="edit_metode" class="form-select" required>
                                <option value="tunai">Tunai (Cash)</option>
                                <option value="transfer">Transfer Bank</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_keterangan" class="form-label fw-semibold text-dark">
                            Keterangan Transaksi <span class="text-danger">*</span>
                        </label>
                        <textarea 
                            name="keterangan" 
                            id="edit_keterangan" 
                            rows="3" 
                            class="form-control" 
                            required
                        ></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-circle-fill me-1"></i> Perbarui Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const kategoriPemasukan = @json($kategoriPemasukan);
    const kategoriPengeluaran = @json($kategoriPengeluaran);

    function openCreateModal(jenis) {
        if (jenis === 'pemasukan') {
            document.getElementById('modalJenisMasuk').checked = true;
            document.getElementById('modalTitleText').innerText = 'Catat Pemasukan Kas';
        } else {
            document.getElementById('modalJenisKeluar').checked = true;
            document.getElementById('modalTitleText').innerText = 'Catat Pengeluaran Kas (Beban Operasional)';
        }
        updateKategoriOptions();

        const modal = new bootstrap.Modal(document.getElementById('modalTambahKeuangan'));
        modal.show();
    }

    function updateKategoriOptions() {
        const isMasuk = document.getElementById('modalJenisMasuk').checked;
        const select = document.getElementById('create_kategori');
        select.innerHTML = '';

        const source = isMasuk ? kategoriPemasukan : kategoriPengeluaran;
        for (const [key, label] of Object.entries(source)) {
            const opt = document.createElement('option');
            opt.value = key;
            opt.innerText = label;
            select.appendChild(opt);
        }
    }

    function openEditModal(transaksi) {
        const form = document.getElementById('formEditKeuangan');
        form.action = '{{ url('/keuangan') }}/' + transaksi.id;

        const select = document.getElementById('edit_kategori');
        select.innerHTML = '';

        const source = (transaksi.jenis === 'pemasukan') ? kategoriPemasukan : kategoriPengeluaran;
        for (const [key, label] of Object.entries(source)) {
            const opt = document.createElement('option');
            opt.value = key;
            opt.innerText = label;
            if (key === transaksi.kategori) opt.selected = true;
            select.appendChild(opt);
        }

        document.getElementById('edit_nominal').value = parseFloat(transaksi.nominal) || 0;
        document.getElementById('edit_tanggal').value = transaksi.tanggal.substring(0, 10);
        document.getElementById('edit_metode').value = transaksi.metode_pembayaran;
        document.getElementById('edit_keterangan').value = transaksi.keterangan || '';

        const modal = new bootstrap.Modal(document.getElementById('modalEditKeuangan'));
        modal.show();
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateKategoriOptions();
    });
</script>
@endpush
