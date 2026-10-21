@extends('layouts.app')

@section('title', 'Riwayat Pergerakan Stok')
@section('page_title', 'Buku Kartu & Riwayat Stok')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h5 class="fw-bold mb-1 text-dark">Audit Trail & Buku Kartu Stok</h5>
            <p class="text-muted small mb-0">Catatan lengkap pergerakan persediaan obat (masuk, keluar, penjualan, pembelian, afkir rusak/ED).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('stok.masuk') }}" class="btn btn-azka-primary shadow-sm">
                <i class="bi bi-box-arrow-in-down me-1"></i> Stok Masuk
            </a>
            <a href="{{ route('stok.keluar') }}" class="btn btn-light border shadow-sm text-danger">
                <i class="bi bi-box-arrow-up me-1"></i> Stok Keluar
            </a>
            <a href="{{ route('stok.expired') }}" class="btn btn-light border shadow-sm">
                <i class="bi bi-calendar-x me-1 text-warning"></i> Monitoring ED
            </a>
        </div>
    </div>

    <!-- Filter & Pencarian Kartu Stok -->
    <div class="card-azka mb-4">
        <div class="p-3">
            <form method="GET" action="{{ route('stok.riwayat') }}" class="row g-2 align-items-end">
                <!-- Filter Obat -->
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Pilih Obat</label>
                    <select name="obat_id" class="form-select">
                        <option value="">-- Seluruh Obat --</option>
                        @foreach($obats as $o)
                            <option value="{{ $o->id }}" {{ request('obat_id') == $o->id ? 'selected' : '' }}>
                                [{{ $o->kode_obat }}] {{ $o->nama_obat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Jenis Mutasi -->
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Jenis Mutasi</label>
                    <select name="jenis_mutasi" class="form-select">
                        <option value="">-- Semua Jenis Mutasi --</option>
                        <option value="masuk" {{ request('jenis_mutasi') === 'masuk' ? 'selected' : '' }}>Stok Masuk Manual</option>
                        <option value="pembelian" {{ request('jenis_mutasi') === 'pembelian' ? 'selected' : '' }}>Pembelian Faktur PBF</option>
                        <option value="penjualan" {{ request('jenis_mutasi') === 'penjualan' ? 'selected' : '' }}>Penjualan Kasir (POS)</option>
                        <option value="keluar" {{ request('jenis_mutasi') === 'keluar' ? 'selected' : '' }}>Stok Keluar Manual</option>
                        <option value="rusak" {{ request('jenis_mutasi') === 'rusak' ? 'selected' : '' }}>Afkir Barang Rusak</option>
                        <option value="kedaluwarsa" {{ request('jenis_mutasi') === 'kedaluwarsa' ? 'selected' : '' }}>Kedaluwarsa (Expired)</option>
                        <option value="penyesuaian" {{ request('jenis_mutasi') === 'penyesuaian' ? 'selected' : '' }}>Penyesuaian Opname</option>
                    </select>
                </div>

                <!-- Dari Tanggal -->
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
                    <input type="date" name="dari_tanggal" class="form-control" value="{{ request('dari_tanggal') }}">
                </div>

                <!-- Sampai Tanggal -->
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" name="sampai_tanggal" class="form-control" value="{{ request('sampai_tanggal') }}">
                </div>

                <!-- Tombol Submit & Reset -->
                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-azka-primary w-100" title="Terapkan Filter">
                        <i class="bi bi-funnel"></i>
                    </button>
                    @if(request()->hasAny(['obat_id', 'jenis_mutasi', 'dari_tanggal', 'sampai_tanggal']))
                        <a href="{{ route('stok.riwayat') }}" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Riwayat Mutasi -->
    <div class="card-azka">
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 140px;">Waktu & Tanggal</th>
                        <th>Obat & Nomor Batch</th>
                        <th>Jenis Mutasi</th>
                        <th class="text-center">Perubahan</th>
                        <th class="text-center">Saldo Kartu Stok</th>
                        <th>Keterangan / Referensi</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mutasis as $mutasi)
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark">{{ $mutasi->created_at->format('d/m/Y') }}</div>
                                <small class="text-muted">{{ $mutasi->created_at->format('H:i') }} WIB</small>
                            </td>
                            <td>
                                <div>
                                    <a href="{{ route('obat.show', $mutasi->obat_id) }}" class="fw-bold text-dark text-decoration-none">
                                        {{ $mutasi->obat->nama_obat ?? '-' }}
                                    </a>
                                </div>
                                <div class="d-flex align-items-center gap-1 mt-1 small">
                                    <span class="badge bg-secondary-subtle text-dark font-monospace" style="font-size: 0.7rem;">
                                        Batch: {{ $mutasi->batch->nomor_batch ?? '-' }}
                                    </span>
                                    @if($mutasi->batch && $mutasi->batch->tanggal_kedaluwarsa)
                                        <span class="text-muted" style="font-size: 0.7rem;">
                                            &bull; ED: {{ \Carbon\Carbon::parse($mutasi->batch->tanggal_kedaluwarsa)->format('d/m/Y') }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if(in_array($mutasi->jenis_mutasi, ['masuk', 'pembelian']))
                                    <span class="badge bg-success-subtle text-success">
                                        <i class="bi bi-arrow-down-left me-1"></i> {{ ucfirst($mutasi->jenis_mutasi) }}
                                    </span>
                                @elseif($mutasi->jenis_mutasi === 'penjualan')
                                    <span class="badge bg-info-subtle text-info">
                                        <i class="bi bi-cart me-1"></i> Penjualan
                                    </span>
                                @elseif(in_array($mutasi->jenis_mutasi, ['kedaluwarsa', 'rusak']))
                                    <span class="badge bg-danger-subtle text-danger">
                                        <i class="bi bi-trash3 me-1"></i> {{ ucfirst($mutasi->jenis_mutasi) }}
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning">
                                        <i class="bi bi-arrow-repeat me-1"></i> {{ ucfirst($mutasi->jenis_mutasi) }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($mutasi->jumlah > 0)
                                    <span class="fw-bold text-success fs-6">+{{ $mutasi->jumlah }}</span>
                                @else
                                    <span class="fw-bold text-danger fs-6">{{ $mutasi->jumlah }}</span>
                                @endif
                                <div class="small text-muted">{{ $mutasi->obat->satuan ?? 'unit' }}</div>
                            </td>
                            <td class="text-center">
                                <div class="small text-muted font-monospace">
                                    <span>{{ $mutasi->stok_sebelum }}</span>
                                    <i class="bi bi-arrow-right mx-1 text-secondary"></i>
                                    <span class="fw-bold text-dark">{{ $mutasi->stok_sesudah }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="text-dark small" style="max-width: 250px;">{{ $mutasi->keterangan ?: '-' }}</div>
                                @if($mutasi->referensi_tipe)
                                    <small class="text-muted font-monospace" style="font-size: 0.7rem;">
                                        Ref: {{ $mutasi->referensi_tipe }} {{ $mutasi->referensi_id ? '#' . $mutasi->referensi_id : '' }}
                                    </small>
                                @endif
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">{{ $mutasi->user->name ?? 'Sistem' }}</div>
                                <span class="badge {{ ($mutasi->user->role ?? '') === 'pemilik' ? 'badge-role-pemilik' : 'badge-role-kasir' }}" style="font-size: 0.65rem;">
                                    {{ ucfirst($mutasi->user->role ?? 'Sistem') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="bi bi-clock-history fs-1 d-block mb-2 text-secondary"></i>
                                    Belum ada data riwayat pergerakan stok yang sesuai dengan filter pencarian.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($mutasis->hasPages())
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    Menampilkan <strong>{{ $mutasis->firstItem() }}</strong> sampai <strong>{{ $mutasis->lastItem() }}</strong> dari <strong>{{ $mutasis->total() }}</strong> catatan mutasi
                </div>
                <div>
                    {{ $mutasis->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
