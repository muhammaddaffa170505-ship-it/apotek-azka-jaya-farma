@extends('layouts.app')

@section('title', 'Detail Faktur Pembelian: ' . $pembelian->nomor_faktur)
@section('page_title', 'Rincian Faktur Pembelian')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi & Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div class="d-flex align-items-center">
            <a href="{{ route('pembelian.index') }}" class="btn btn-sm btn-light border me-3" title="Kembali ke Riwayat Pembelian">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold mb-0 text-dark">Faktur #{{ $pembelian->nomor_faktur }}</h5>
                    @if($pembelian->status_pembayaran === 'lunas')
                        <span class="badge bg-success-subtle text-success px-2 py-1">
                            <i class="bi bi-check-circle-fill me-1"></i> Lunas
                        </span>
                    @else
                        <span class="badge bg-danger-subtle text-danger px-2 py-1">
                            <i class="bi bi-clock-history me-1"></i> Belum Lunas (Hutang Tempo)
                        </span>
                    @endif
                </div>
                <small class="text-muted">Tanggal Transaksi: {{ $pembelian->tanggal_pembelian->format('d F Y') }} &bull; Dibuat oleh: {{ $pembelian->user->name ?? '-' }}</small>
            </div>
        </div>
        <div class="d-flex gap-2">
            @if($pembelian->status_pembayaran === 'belum_lunas')
                <button type="button" class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#modalPelunasan">
                    <i class="bi bi-check2-circle me-1"></i> Proses Pelunasan Hutang
                </button>
            @endif
            <a href="{{ route('pembelian.cetak', $pembelian->id) }}" target="_blank" class="btn btn-light border shadow-sm">
                <i class="bi bi-printer me-1"></i> Cetak Faktur Nota
            </a>
        </div>
    </div>

    <!-- Ringkasan Informasi 3 Kolom -->
    <div class="row g-3 mb-4">
        <!-- Info Faktur -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Informasi Faktur</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Nomor Faktur:</span>
                        <span class="fw-bold font-monospace text-dark">{{ $pembelian->nomor_faktur }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Tanggal Pembelian:</span>
                        <span class="fw-semibold text-dark">{{ $pembelian->tanggal_pembelian->format('d/m/Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Status Pembayaran:</span>
                        @if($pembelian->status_pembayaran === 'lunas')
                            <span class="badge bg-success-subtle text-success">Lunas</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger">Belum Lunas</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Metode Pembayaran:</span>
                        <span class="badge bg-secondary-subtle text-dark text-uppercase">{{ $pembelian->metode_pembayaran }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Info Pemasok -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Pemasok / Distributor PBF</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Nama Distributor:</span>
                        <span class="fw-bold text-dark">{{ $pembelian->pemasok->nama_pemasok ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Kode PBF:</span>
                        <span class="badge bg-secondary-subtle text-dark font-monospace">{{ $pembelian->pemasok->kode_pemasok ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Kontak Person:</span>
                        <span class="fw-semibold text-dark">{{ $pembelian->pemasok->nama_kontak ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Nomor Telepon:</span>
                        <span class="text-dark">{{ $pembelian->pemasok->telepon ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Tagihan -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4 text-center d-flex flex-column justify-content-center">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Total Nilai Tagihan Faktur</div>
                <div class="display-6 fw-extrabold text-success mb-2">
                    Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}
                </div>
                <div class="small text-muted">
                    Total {{ $pembelian->details->count() }} item ({{ $pembelian->details->sum('jumlah') }} unit obat)
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Obat yang Dibeli -->
    <div class="card-azka mb-4">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0 d-flex align-items-center">
                <i class="bi bi-box-seam text-success me-2"></i> Daftar Obat Diterima
            </h6>
            <span class="badge bg-light text-muted border">{{ $pembelian->details->count() }} Item Obat</span>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Nama Obat & Kode</th>
                        <th>Nomor Batch</th>
                        <th>Tanggal Kedaluwarsa (ED)</th>
                        <th class="text-center">Kuantitas</th>
                        <th class="text-end">Harga Beli Satuan</th>
                        <th class="text-end">Subtotal Tagihan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pembelian->details as $index => $detail)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <a href="{{ route('obat.show', $detail->obat_id) }}" class="fw-bold text-dark text-decoration-none">
                                    {{ $detail->obat->nama_obat ?? '-' }}
                                </a>
                                <div class="small text-muted font-monospace">{{ $detail->obat->kode_obat ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-dark font-monospace">
                                    {{ $detail->nomor_batch }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">
                                    {{ \Carbon\Carbon::parse($detail->tanggal_kedaluwarsa)->format('d/m/Y') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold text-dark">{{ $detail->jumlah }}</span>
                                <span class="small text-muted">{{ $detail->obat->satuan ?? 'unit' }}</span>
                            </td>
                            <td class="text-end">
                                Rp {{ number_format($detail->harga_beli_satuan, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="6" class="text-end fw-bold fs-6">Grand Total Pembelian:</td>
                        <td class="text-end fw-extrabold text-success fs-6">
                            Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Integrasi Arus Kas & Catatan -->
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="card-azka p-4 h-100">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                    <i class="bi bi-wallet2 text-primary me-2"></i> Integrasi Buku Kas Keluar
                </h6>
                @if($pembelian->transaksiKeuangan)
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Kode Transaksi Kas:</span>
                            <span class="font-monospace fw-bold text-dark">{{ $pembelian->transaksiKeuangan->kode_transaksi }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Nominal Pengeluaran:</span>
                            <span class="fw-bold text-danger">Rp {{ number_format($pembelian->transaksiKeuangan->nominal, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Tanggal Pencatatan:</span>
                            <span class="fw-semibold text-dark">{{ $pembelian->transaksiKeuangan->tanggal->format('d/m/Y') }}</span>
                        </div>
                        <div class="small text-muted mt-2 border-top pt-2">
                            {{ $pembelian->transaksiKeuangan->keterangan }}
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning py-2 small mb-0">
                        <i class="bi bi-exclamation-circle me-1"></i> Faktur berstatus <strong>Belum Lunas</strong>. Pengeluaran kas belum dicatat dan saat ini dihitung sebagai kewajiban hutang apotek.
                    </div>
                @endif
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="card-azka p-4 h-100">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center">
                    <i class="bi bi-card-text text-secondary me-2"></i> Catatan Transaksi
                </h6>
                <p class="text-muted mb-0">
                    {{ $pembelian->catatan ?: 'Tidak ada catatan tambahan untuk faktur ini.' }}
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pelunasan Hutang -->
@if($pembelian->status_pembayaran === 'belum_lunas')
<div class="modal fade" id="modalPelunasan" tabindex="-1" aria-labelledby="modalPelunasanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('pembelian.pelunasan', $pembelian->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="modalPelunasanLabel">
                        <i class="bi bi-cash-stack text-success me-2"></i> Pelunasan Hutang Faktur
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 small mb-3">
                        Anda akan melunasi hutang faktur <strong>#{{ $pembelian->nomor_faktur }}</strong> sebesar <strong>Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}</strong> kepada distributor <strong>{{ $pembelian->pemasok->nama_pemasok }}</strong>.
                    </div>
                    <div class="mb-3">
                        <label for="metode_pembayaran_lunas" class="form-label fw-semibold text-dark">
                            Metode Pembayaran Pelunasan <span class="text-danger">*</span>
                        </label>
                        <select name="metode_pembayaran" id="metode_pembayaran_lunas" class="form-select" required>
                            <option value="tunai">Tunai / Kas Toko</option>
                            <option value="transfer">Transfer Rekening Bank</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal_pelunasan" class="form-label fw-semibold text-dark">
                            Tanggal Pelunasan <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="tanggal_pelunasan" id="tanggal_pelunasan" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="bi bi-check-circle-fill me-1"></i> Konfirmasi Pelunasan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
