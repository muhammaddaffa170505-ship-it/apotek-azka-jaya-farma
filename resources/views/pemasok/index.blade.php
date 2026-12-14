@extends('layouts.app')

@section('title', 'Data Pemasok (PBF)')
@section('page_title', 'Pemasok & Distributor Farmasi')
@section('page_subtitle', 'Direktori Pedagang Besar Farmasi (PBF) rekanan pengadaan obat apotek')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('penerimaan.index') }}" class="btn-azka-icon" title="Kembali ke Penerimaan Obat">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h2 class="azka-page-header-title">Data Pemasok &amp; Distributor (PBF)</h2>
                <p class="azka-page-header-desc">Kelola direktori Pedagang Besar Farmasi resmi rekanan Apotek Azka Jaya Farma.</p>
            </div>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('penerimaan.create') }}" class="btn btn-azka-secondary">
                <i class="bi bi-bag-plus text-azka"></i>
                <span>Catat Penerimaan</span>
            </a>
            <button type="button" class="btn btn-azka-primary" data-bs-toggle="modal" data-bs-target="#modalTambahPemasok">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Pemasok Baru</span>
            </button>
        </div>
    </div>

    <!-- Metrik Statistik Pemasok -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">Total Rekanan PBF</div>
                    <div class="stat-value">{{ number_format($totalPemasok) }}</div>
                    <div class="stat-desc">Seluruh distributor terdaftar</div>
                </div>
                <div class="stat-icon-box stat-mint">
                    <i class="bi bi-truck"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6">
            <div class="azka-card stat-widget h-100">
                <div>
                    <div class="stat-title">PBF Aktif Beroperasi</div>
                    <div class="stat-value text-azka">{{ number_format($totalAktif) }}</div>
                    <div class="stat-desc">Dapat menerima pesanan pengadaan</div>
                </div>
                <div class="stat-icon-box stat-info">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="azka-filter-card">
        <form method="GET" action="{{ route('pemasok.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-7">
                <label for="search_pemasok" class="form-label">Pencarian Pemasok</label>
                <div class="input-group">
                    <span class="input-group-text border-end-0">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        id="search_pemasok"
                        name="search"
                        class="form-control border-start-0"
                        placeholder="Cari kode, nama PBF, kontak, atau nomor telepon..."
                        value="{{ request('search') }}"
                    >
                </div>
            </div>
            <div class="col-12 col-md-3">
                <label for="filter_pemasok_status" class="form-label">Status Pemasok</label>
                <select id="filter_pemasok_status" name="is_active" class="form-select">
                    <option value="">-- Semua Status --</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Hanya Aktif</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Hanya Nonaktif</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-azka-primary w-100">
                    <i class="bi bi-funnel"></i>
                    <span>Filter</span>
                </button>
                @if(request()->hasAny(['search', 'is_active']))
                    <a href="{{ route('pemasok.index') }}" class="btn btn-azka-secondary px-2" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Pemasok -->
    <div class="azka-card">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-building"></i>
                </div>
                <h6>Direktori Pemasok Terdaftar</h6>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $pemasoks->total() }} Pemasok</span>
        </div>

        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 120px;">Kode PBF</th>
                        <th>Nama Pemasok &amp; Alamat</th>
                        <th>Kontak Person</th>
                        <th>Email</th>
                        <th class="text-center">Riwayat Faktur</th>
                        <th class="text-center">Status</th>
                        <th class="text-end" style="width: 110px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pemasoks as $p)
                        <tr>
                            <td><span class="azka-code-pill">{{ $p->kode_pemasok }}</span></td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $p->nama_pemasok }}</div>
                                <small class="text-muted text-truncate d-inline-block" style="max-width: 280px;">
                                    {{ $p->alamat ?: 'Alamat belum diatur' }}
                                </small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $p->nama_kontak ?: '-' }}</div>
                                @if($p->telepon)
                                    <small class="text-muted tabular-nums"><i class="bi bi-telephone me-1"></i>{{ $p->telepon }}</small>
                                @endif
                            </td>
                            <td>
                                @if($p->email)
                                    <a href="mailto:{{ $p->email }}" class="text-decoration-none small">{{ $p->email }}</a>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($p->pembelians_count > 0)
                                    <a href="{{ route('penerimaan.index', ['pemasok_id' => $p->id]) }}" class="azka-badge azka-badge-info text-decoration-none">
                                        {{ $p->pembelians_count }} Faktur
                                    </a>
                                @else
                                    <span class="text-muted small">0 Faktur</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($p->is_active)
                                    <span class="azka-badge azka-badge-success">Aktif</span>
                                @else
                                    <span class="azka-badge azka-badge-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button
                                        type="button"
                                        class="btn-azka-icon icon-edit"
                                        title="Ubah Data Pemasok"
                                        onclick="openEditModal({{ json_encode($p) }})"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button
                                        type="button"
                                        class="btn-azka-icon icon-delete"
                                        title="Hapus / Nonaktifkan Pemasok"
                                        onclick="openConfirmDelete('{{ route('pemasok.destroy', $p->id) }}', 'Apakah Anda yakin ingin menghapus atau menonaktifkan pemasok {{ addslashes($p->nama_pemasok) }}?')"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="azka-empty-state">
                                    <div class="azka-empty-state-icon"><i class="bi bi-truck"></i></div>
                                    <div class="azka-empty-state-title">Data Pemasok Kosong</div>
                                    <p class="azka-empty-state-desc">Tidak ada data pemasok yang ditemukan.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pemasoks->hasPages())
            <div class="azka-pagination-bar">
                <div class="small text-muted tabular-nums">
                    Menampilkan <strong>{{ $pemasoks->firstItem() }}</strong> sampai <strong>{{ $pemasoks->lastItem() }}</strong> dari <strong>{{ $pemasoks->total() }}</strong> pemasok
                </div>
                <div>
                    {{ $pemasoks->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Modal Tambah Pemasok -->
<div class="modal fade" id="modalTambahPemasok" tabindex="-1" aria-labelledby="modalTambahPemasokLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form action="{{ route('pemasok.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2" id="modalTambahPemasokLabel">
                        <i class="bi bi-truck text-azka"></i>
                        <span>Tambah Pemasok (PBF) Baru</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="create_kode_pemasok" class="form-label">Kode Pemasok <span class="text-danger">*</span></label>
                            <input type="text" name="kode_pemasok" id="create_kode_pemasok" class="form-control font-monospace" value="{{ old('kode_pemasok', $nextKode) }}" required>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="create_nama_pemasok" class="form-label">Nama Distributor / PBF <span class="text-danger">*</span></label>
                            <input type="text" name="nama_pemasok" id="create_nama_pemasok" class="form-control" placeholder="Contoh: PT. Kimia Farma Trading & Distribution" value="{{ old('nama_pemasok') }}" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="create_nama_kontak" class="form-label">Nama Kontak Person / Sales Representative</label>
                            <input type="text" name="nama_kontak" id="create_nama_kontak" class="form-control" placeholder="Contoh: Bpk. Hendra (Sales Area)" value="{{ old('nama_kontak') }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="create_telepon" class="form-label">Nomor Telepon / WhatsApp</label>
                            <input type="text" name="telepon" id="create_telepon" class="form-control" placeholder="Contoh: 0812-3456-7890" value="{{ old('telepon') }}">
                        </div>
                        <div class="col-12">
                            <label for="create_email" class="form-label">Alamat Email Resmi</label>
                            <input type="email" name="email" id="create_email" class="form-control" placeholder="Contoh: order@pbfdistributor.co.id" value="{{ old('email') }}">
                        </div>
                        <div class="col-12">
                            <label for="create_alamat" class="form-label">Alamat Kantor / Gudang PBF</label>
                            <textarea name="alamat" id="create_alamat" rows="3" class="form-control" placeholder="Alamat lengkap distributor farmasi...">{{ old('alamat') }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="create_is_active" value="1" checked>
                                <label class="form-check-label fw-semibold small" for="create_is_active">
                                    Status Aktif (Dapat dipilih pada Faktur Pembelian)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-azka-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4">
                        <i class="bi bi-check2-circle"></i>
                        <span>Simpan Pemasok</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Pemasok -->
<div class="modal fade" id="modalEditPemasok" tabindex="-1" aria-labelledby="modalEditPemasokLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="formEditPemasok" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2" id="modalEditPemasokLabel">
                        <i class="bi bi-pencil-square text-azka"></i>
                        <span>Ubah Data Pemasok (PBF)</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="edit_kode_pemasok" class="form-label">Kode Pemasok <span class="text-danger">*</span></label>
                            <input type="text" name="kode_pemasok" id="edit_kode_pemasok" class="form-control font-monospace" required>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="edit_nama_pemasok" class="form-label">Nama Distributor / PBF <span class="text-danger">*</span></label>
                            <input type="text" name="nama_pemasok" id="edit_nama_pemasok" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="edit_nama_kontak" class="form-label">Nama Kontak Person / Sales</label>
                            <input type="text" name="nama_kontak" id="edit_nama_kontak" class="form-control">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="edit_telepon" class="form-label">Nomor Telepon / WhatsApp</label>
                            <input type="text" name="telepon" id="edit_telepon" class="form-control">
                        </div>
                        <div class="col-12">
                            <label for="edit_email" class="form-label">Alamat Email Resmi</label>
                            <input type="email" name="email" id="edit_email" class="form-control">
                        </div>
                        <div class="col-12">
                            <label for="edit_alamat" class="form-label">Alamat Kantor / Gudang PBF</label>
                            <textarea name="alamat" id="edit_alamat" rows="3" class="form-control"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="edit_is_active" value="1">
                                <label class="form-check-label fw-semibold small" for="edit_is_active">
                                    Status Aktif Beroperasi
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-azka-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4">
                        <i class="bi bi-check2-circle"></i>
                        <span>Perbarui Pemasok</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openEditModal(pemasok) {
        const form = document.getElementById('formEditPemasok');
        form.action = '{{ url('/pemasok') }}/' + pemasok.id;

        document.getElementById('edit_kode_pemasok').value = pemasok.kode_pemasok || '';
        document.getElementById('edit_nama_pemasok').value = pemasok.nama_pemasok || '';
        document.getElementById('edit_nama_kontak').value = pemasok.nama_kontak || '';
        document.getElementById('edit_telepon').value = pemasok.telepon || '';
        document.getElementById('edit_email').value = pemasok.email || '';
        document.getElementById('edit_alamat').value = pemasok.alamat || '';
        document.getElementById('edit_is_active').checked = !!pemasok.is_active;

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditPemasok'));
        modal.show();
    }
</script>
@endpush
