@extends('layouts.app')

@section('title', 'Kategori Obat')
@section('page_title', 'Kategori Obat')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Data Kategori Obat</h5>
            <p class="text-muted small mb-0">Kelola klasifikasi dan jenis kelompok sediaan obat pada apotek.</p>
        </div>
        <div>
            <button type="button" class="btn btn-azka-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
                <i class="bi bi-plus-circle me-1"></i> Tambah Kategori Baru
            </button>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('kategori-obat.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-8">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input 
                            type="text" 
                            name="search" 
                            class="form-control border-start-0" 
                            placeholder="Cari nama kategori atau deskripsi..." 
                            value="{{ request('search') }}"
                        >
                    </div>
                </div>
                <div class="col-12 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100">
                        <i class="bi bi-funnel"></i> Cari Kategori
                    </button>
                    @if(request('search'))
                        <a href="{{ route('kategori-obat.index') }}" class="btn btn-light border" title="Reset Pencarian">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Kategori -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi / Catatan</th>
                        <th class="text-center">Jumlah Obat Terdaftar</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kategoris as $index => $kat)
                        <tr>
                            <td class="text-muted">{{ $kategoris->firstItem() + $index }}</td>
                            <td>
                                <span class="fw-bold text-dark fs-6">{{ $kat->nama_kategori }}</span>
                            </td>
                            <td class="text-muted">
                                {{ $kat->deskripsi ?: '-' }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-bold">
                                    {{ $kat->obats_count }} Jenis Obat
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button 
                                        type="button" 
                                        class="btn btn-light border text-primary" 
                                        title="Ubah Kategori"
                                        onclick="openEditKategori({{ $kat->id }}, '{{ addslashes($kat->nama_kategori) }}', '{{ addslashes($kat->deskripsi ?? '') }}')"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <button 
                                        type="button" 
                                        class="btn btn-light border text-danger" 
                                        title="Hapus Kategori"
                                        onclick="openConfirmDelete('{{ route('kategori-obat.destroy', $kat->id) }}', 'Apakah Anda yakin ingin menghapus kategori {{ $kat->nama_kategori }}? Kategori hanya bisa dihapus jika tidak memiliki obat terkait.')"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-tags text-muted fs-2 d-block mb-2"></i>
                                Tidak ada data kategori yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($kategoris->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Menampilkan {{ $kategoris->firstItem() }} sampai {{ $kategoris->lastItem() }} dari {{ $kategoris->total() }} kategori
                </div>
                <div>
                    {{ $kategoris->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-labelledby="modalTambahKategoriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="modalTambahKategoriLabel">
                    <i class="bi bi-plus-circle text-success me-2"></i> Tambah Kategori Obat
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('kategori-obat.store') }}" method="POST">
                @csrf
                <div class="modal-body py-3">
                    <div class="mb-3">
                        <label for="nama_kategori" class="form-label fw-semibold small">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" placeholder="Contoh: Sirup, Kapsul, Salep..." required>
                    </div>
                    <div class="mb-2">
                        <label for="deskripsi" class="form-label fw-semibold small">Deskripsi Singkat</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" placeholder="Keterangan sediaan atau indikasi kelompok obat..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4">
                        <i class="bi bi-save me-1"></i> Simpan Kategori
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div class="modal fade" id="modalEditKategori" tabindex="-1" aria-labelledby="modalEditKategoriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="modalEditKategoriLabel">
                    <i class="bi bi-pencil-square text-primary me-2"></i> Ubah Kategori Obat
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="formEditKategori" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="modal-body py-3">
                    <div class="mb-3">
                        <label for="edit_nama_kategori" class="form-label fw-semibold small">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_nama_kategori" name="nama_kategori" required>
                    </div>
                    <div class="mb-2">
                        <label for="edit_deskripsi" class="form-label fw-semibold small">Deskripsi Singkat</label>
                        <textarea class="form-control" id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4">
                        <i class="bi bi-save me-1"></i> Perbarui Kategori
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openEditKategori(id, nama, deskripsi) {
        const form = document.getElementById('formEditKategori');
        form.action = "{{ url('/kategori-obat') }}/" + id;
        document.getElementById('edit_nama_kategori').value = nama;
        document.getElementById('edit_deskripsi').value = deskripsi || '';
        const modal = new bootstrap.Modal(document.getElementById('modalEditKategori'));
        modal.show();
    }
</script>
@endpush
@endsection
