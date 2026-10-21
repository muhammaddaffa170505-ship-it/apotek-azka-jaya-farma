@extends('layouts.app')

@section('title', 'Data Pemasok (PBF)')
@section('page_title', 'Pemasok & Distributor Farmasi')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Data Pemasok & Distributor (PBF)</h5>
            <p class="text-muted small mb-0">Kelola direktori Pedagang Besar Farmasi resmi rekanan Apotek Azka Jaya Farma.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-azka-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahPemasok">
                <i class="bi bi-plus-circle me-1"></i> Tambah Pemasok Baru
            </button>
            <a href="{{ route('pembelian.create') }}" class="btn btn-light border shadow-sm">
                <i class="bi bi-bag-plus me-1 text-success"></i> Buat Pembelian
            </a>
        </div>
    </div>

    <!-- Metrik Statistik Pemasok -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">Total Rekanan PBF</div>
                        <div class="stat-value text-dark">{{ $totalPemasok }}</div>
                        <div class="stat-desc text-muted">Seluruh distributor terdaftar</div>
                    </div>
                    <div class="stat-icon-wrapper bg-success-subtle text-success">
                        <i class="bi bi-truck"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6">
            <div class="card-azka stat-widget">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-title">PBF Aktif Beroperasi</div>
                        <div class="stat-value text-success">{{ $totalAktif }}</div>
                        <div class="stat-desc text-success fw-semibold">Dapat menerima pesanan pengadaan</div>
                    </div>
                    <div class="stat-icon-wrapper bg-info-subtle text-info">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('pemasok.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control border-start-0" 
                            placeholder="Cari kode, nama PBF, kontak, atau nomor telepon..." 
                            value="{{ request('search') }}"
                        >
                    </div>
                </div>
                <div class="col-12 col-md-3">
                    <select name="is_active" class="form-select">
                        <option value="">-- Semua Status --</option>
                        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Hanya Aktif</option>
                        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Hanya Nonaktif</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if(request()->hasAny(['search', 'is_active']))
                        <a href="{{ route('pemasok.index') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Pemasok -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 120px;">Kode PBF</th>
                        <th>Nama Pemasok & Alamat</th>
                        <th>Kontak Person</th>
                        <th>Email & Kontak</th>
                        <th class="text-center">Riwayat Faktur</th>
                        <th class="text-center">Status</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pemasoks as $p)
                        <tr>
                            <td>
                                <span class="badge bg-secondary-subtle text-dark font-monospace fw-bold">
                                    {{ $p->kode_pemasok }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $p->nama_pemasok }}</div>
                                <small class="text-muted text-truncate d-inline-block" style="max-width: 280px;">
                                    {{ $p->alamat ?: 'Alamat belum diatur' }}
                                </small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $p->nama_kontak ?: '-' }}</div>
                                @if($p->telepon)
                                    <small class="text-muted"><i class="bi bi-telephone me-1"></i>{{ $p->telepon }}</small>
                                @endif
                            </td>
                            <td>
                                @if($p->email)
                                    <div><a href="mailto:{{ $p->email }}" class="text-decoration-none small">{{ $p->email }}</a></div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($p->pembelians_count > 0)
                                    <a href="{{ route('pembelian.index', ['pemasok_id' => $p->id]) }}" class="badge bg-light border text-primary text-decoration-none">
                                        {{ $p->pembelians_count }} Faktur
                                    </a>
                                @else
                                    <span class="text-muted small">0 Faktur</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($p->is_active)
                                    <span class="badge bg-success-subtle text-success">Aktif</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <button 
                                        type="button" 
                                        class="btn btn-light border text-primary" 
                                        title="Ubah Data Pemasok"
                                        onclick="openEditModal({{ json_encode($p) }})"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button 
                                        type="button" 
                                        class="btn btn-light border text-danger" 
                                        title="Hapus / Nonaktifkan Pemasok"
                                        onclick="openConfirmDelete('{{ route('pemasok.destroy', $p->id) }}', 'Apakah Anda yakin ingin menghapus atau menonaktifkan pemasok {{ $p->nama_pemasok }}?')"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-truck fs-1 d-block mb-2 text-secondary"></i>
                                    Tidak ada data pemasok yang ditemukan.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pemasoks->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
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
        <div class="modal-content border-0 shadow">
            <form action="{{ route('pemasok.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="modalTambahPemasokLabel">
                        <i class="bi bi-truck text-success me-2"></i> Tambah Pemasok (PBF) Baru
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="create_kode_pemasok" class="form-label fw-semibold text-dark">
                                Kode Pemasok <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="kode_pemasok" 
                                id="create_kode_pemasok" 
                                class="form-control font-monospace" 
                                value="{{ old('kode_pemasok', $nextKode) }}" 
                                required
                            >
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="create_nama_pemasok" class="form-label fw-semibold text-dark">
                                Nama Distributor / PBF <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="nama_pemasok" 
                                id="create_nama_pemasok" 
                                class="form-control" 
                                placeholder="Contoh: PT. Kimia Farma Trading & Distribution" 
                                value="{{ old('nama_pemasok') }}" 
                                required
                            >
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="create_nama_kontak" class="form-label fw-semibold text-dark">
                                Nama Kontak Person / Sales Representative
                            </label>
                            <input 
                                type="text" 
                                name="nama_kontak" 
                                id="create_nama_kontak" 
                                class="form-control" 
                                placeholder="Contoh: Bpk. Hendra (Sales Area)" 
                                value="{{ old('nama_kontak') }}"
                            >
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="create_telepon" class="form-label fw-semibold text-dark">
                                Nomor Telepon / WhatsApp
                            </label>
                            <input 
                                type="text" 
                                name="telepon" 
                                id="create_telepon" 
                                class="form-control" 
                                placeholder="Contoh: 0812-3456-7890" 
                                value="{{ old('telepon') }}"
                            >
                        </div>
                        <div class="col-12">
                            <label for="create_email" class="form-label fw-semibold text-dark">
                                Alamat Email Resmi
                            </label>
                            <input 
                                type="email" 
                                name="email" 
                                id="create_email" 
                                class="form-control" 
                                placeholder="Contoh: order@pbfdistributor.co.id" 
                                value="{{ old('email') }}"
                            >
                        </div>
                        <div class="col-12">
                            <label for="create_alamat" class="form-label fw-semibold text-dark">
                                Alamat Kantor / Gudang PBF
                            </label>
                            <textarea 
                                name="alamat" 
                                id="create_alamat" 
                                rows="3" 
                                class="form-control" 
                                placeholder="Alamat lengkap distributor farmasi..."
                            >{{ old('alamat') }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="create_is_active" value="1" checked>
                                <label class="form-check-label fw-semibold text-dark" for="create_is_active">
                                    Status Aktif (Dapat dipilih pada Faktur Pembelian)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4">
                        <i class="bi bi-check-circle-fill me-1"></i> Simpan Pemasok
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Pemasok -->
<div class="modal fade" id="modalEditPemasok" tabindex="-1" aria-labelledby="modalEditPemasokLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form id="formEditPemasok" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="modalEditPemasokLabel">
                        <i class="bi bi-pencil-square text-primary me-2"></i> Ubah Data Pemasok (PBF)
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="edit_kode_pemasok" class="form-label fw-semibold text-dark">
                                Kode Pemasok <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="kode_pemasok" 
                                id="edit_kode_pemasok" 
                                class="form-control font-monospace" 
                                required
                            >
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="edit_nama_pemasok" class="form-label fw-semibold text-dark">
                                Nama Distributor / PBF <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="nama_pemasok" 
                                id="edit_nama_pemasok" 
                                class="form-control" 
                                required
                            >
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="edit_nama_kontak" class="form-label fw-semibold text-dark">
                                Nama Kontak Person / Sales
                            </label>
                            <input 
                                type="text" 
                                name="nama_kontak" 
                                id="edit_nama_kontak" 
                                class="form-control"
                            >
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="edit_telepon" class="form-label fw-semibold text-dark">
                                Nomor Telepon / WhatsApp
                            </label>
                            <input 
                                type="text" 
                                name="telepon" 
                                id="edit_telepon" 
                                class="form-control"
                            >
                        </div>
                        <div class="col-12">
                            <label for="edit_email" class="form-label fw-semibold text-dark">
                                Alamat Email Resmi
                            </label>
                            <input 
                                type="email" 
                                name="email" 
                                id="edit_email" 
                                class="form-control"
                            >
                        </div>
                        <div class="col-12">
                            <label for="edit_alamat" class="form-label fw-semibold text-dark">
                                Alamat Kantor / Gudang PBF
                            </label>
                            <textarea 
                                name="alamat" 
                                id="edit_alamat" 
                                rows="3" 
                                class="form-control"
                            ></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" name="is_active" id="edit_is_active" value="1">
                                <label class="form-check-label fw-semibold text-dark" for="edit_is_active">
                                    Status Aktif Beroperasi
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-circle-fill me-1"></i> Perbarui Pemasok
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

        const modal = new bootstrap.Modal(document.getElementById('modalEditPemasok'));
        modal.show();
    }
</script>
@endpush
