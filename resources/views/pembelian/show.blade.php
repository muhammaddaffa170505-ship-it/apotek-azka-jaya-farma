@extends('layouts.app')

@section('title', 'Detail Penerimaan: ' . $pembelian->nomor_faktur)
@section('page_title', 'Rincian Penerimaan Obat')
@section('page_subtitle', 'Detail faktur pembelian, daftar batch diterima, dan status pelunasan')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi & Aksi -->
    <div class="azka-page-header">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('penerimaan.index') }}" class="btn-azka-icon" title="Kembali ke Riwayat Penerimaan">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h2 class="azka-page-header-title mb-0">Faktur #{{ $pembelian->nomor_faktur }}</h2>
                    @if($pembelian->status_pembayaran === 'lunas')
                        <span class="azka-badge azka-badge-success">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Lunas</span>
                        </span>
                    @else
                        <span class="azka-badge azka-badge-danger">
                            <i class="bi bi-clock-history"></i>
                            <span>Belum Lunas</span>
                        </span>
                    @endif
                </div>
                <p class="azka-page-header-desc mt-1">
                    Tanggal Penerimaan: {{ $pembelian->tanggal_pembelian->format('d F Y') }} &bull; Petugas: {{ $pembelian->user->name ?? '-' }}
                </p>
            </div>
        </div>
        <div class="azka-page-actions">
            @if($pembelian->status_pembayaran === 'belum_lunas')
                <button type="button" class="btn btn-azka-primary" data-bs-toggle="modal" data-bs-target="#modalPelunasan">
                    <i class="bi bi-check2-circle"></i>
                    <span>Tandai Lunas</span>
                </button>
            @endif
            <a href="{{ route('penerimaan.cetak', $pembelian->id) }}" target="_blank" class="btn btn-azka-secondary">
                <i class="bi bi-printer"></i>
                <span>Cetak Bukti Penerimaan</span>
            </a>
        </div>
    </div>

    <!-- Alert Peringatan Jatuh Tempo (Hanya saat Belum Lunas) -->
    @if($pembelian->status_pembayaran === 'belum_lunas')
        @php $statusTempo = $pembelian->statusJatuhTempo(); @endphp
        @if($statusTempo)
            <div class="azka-alert {{ $statusTempo['level'] === 'overdue' || $statusTempo['level'] === 'due_today' ? 'azka-alert-danger' : 'azka-alert-warning' }} d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi {{ $statusTempo['icon'] }} fs-5 flex-shrink-0"></i>
                    <div class="small fw-semibold">
                        <span class="badge {{ $statusTempo['badge_class'] }} me-2">{{ $statusTempo['label'] }}</span>
                        {{ $statusTempo['message'] }}
                    </div>
                </div>
                <button type="button" class="btn btn-azka-primary btn-sm flex-shrink-0" data-bs-toggle="modal" data-bs-target="#modalPelunasan">
                    <i class="bi bi-check2-circle"></i>
                    <span>Lunasi Sekarang</span>
                </button>
            </div>
        @endif
    @endif

    <!-- Ringkasan Informasi 3 Kolom -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Informasi Faktur</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Nomor Faktur</span>
                        <span class="fw-bold font-monospace text-dark">{{ $pembelian->nomor_faktur }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Tanggal Pembelian</span>
                        <span class="fw-semibold text-dark tabular-nums">{{ $pembelian->tanggal_pembelian->format('d/m/Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Status Pembayaran</span>
                        @if($pembelian->status_pembayaran === 'lunas')
                            <span class="azka-badge azka-badge-success">Lunas</span>
                        @else
                            <span class="azka-badge azka-badge-danger">Belum Lunas</span>
                        @endif
                    </div>
                    @if($pembelian->status_pembayaran === 'belum_lunas' && $pembelian->tanggal_jatuh_tempo)
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Jatuh Tempo</span>
                            <span class="fw-bold text-danger tabular-nums">{{ $pembelian->tanggal_jatuh_tempo->format('d/m/Y') }}</span>
                        </div>
                    @endif
                    @if($pembelian->status_pembayaran === 'lunas' && $pembelian->tanggal_pelunasan)
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Tanggal Pelunasan</span>
                            <span class="fw-semibold text-azka tabular-nums">{{ $pembelian->tanggal_pelunasan->format('d/m/Y') }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Metode Pembayaran</span>
                        @if($pembelian->metode_pembayaran)
                            <span class="azka-badge azka-badge-neutral text-uppercase">{{ $pembelian->metode_pembayaran }}</span>
                        @else
                            <span class="text-muted">- (Belum Dibayar)</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Pemasok / Distributor PBF</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="text-muted">Nama Distributor</span>
                        <span class="fw-bold text-dark text-end">{{ $pembelian->pemasok->nama_pemasok ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Kode PBF</span>
                        <span class="azka-code-pill">{{ $pembelian->pemasok->kode_pemasok ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Kontak Person</span>
                        <span class="fw-semibold text-dark">{{ $pembelian->pemasok->nama_kontak ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Nomor Telepon</span>
                        <span class="text-dark tabular-nums">{{ $pembelian->pemasok->telepon ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4 text-center d-flex flex-column justify-content-center">
                <div class="text-muted small text-uppercase fw-bold mb-1" style="letter-spacing: 0.05em;">Total Nilai Tagihan Faktur</div>
                <div class="fs-2 fw-bold text-azka tabular-nums mb-2">
                    Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}
                </div>
                <div class="small text-muted tabular-nums">
                    Total {{ $pembelian->details->count() }} item ({{ $pembelian->details->sum('jumlah') }} unit obat)
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Obat yang Dibeli -->
    <div class="azka-card mb-4">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-box-seam"></i>
                </div>
                <h6>Daftar Obat Diterima</h6>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $pembelian->details->count() }} Item Obat</span>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 48px;">#</th>
                        <th>Nama Obat &amp; Kode</th>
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
                            <td class="text-muted tabular-nums">{{ $index + 1 }}</td>
                            <td>
                                <a href="{{ route('obat.show', $detail->obat_id) }}" class="fw-semibold text-dark text-decoration-none">
                                    {{ $detail->obat->nama_obat ?? '-' }}
                                </a>
                                <div class="mt-1"><span class="azka-code-pill">{{ $detail->obat->kode_obat ?? '-' }}</span></div>
                            </td>
                            <td><span class="azka-code-pill">{{ $detail->nomor_batch }}</span></td>
                            <td class="fw-semibold text-dark tabular-nums">
                                {{ \Carbon\Carbon::parse($detail->tanggal_kedaluwarsa)->format('d/m/Y') }}
                            </td>
                            <td class="text-center tabular-nums">
                                <span class="fw-bold text-dark">{{ $detail->jumlah }}</span>
                                <span class="small text-muted">{{ $detail->obat->satuan ?? 'unit' }}</span>
                            </td>
                            <td class="text-end tabular-nums">
                                Rp {{ number_format($detail->harga_beli_satuan, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold text-dark tabular-nums">
                                Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-end fw-bold">Grand Total Pembelian:</td>
                        <td class="text-end fw-bold text-azka fs-6 tabular-nums">
                            Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Integrasi & Catatan -->
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="azka-card p-4 h-100">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-diagram-3 text-azka"></i>
                    <span>Integrasi Sistem</span>
                </h6>
                <div class="p-3 rounded-3 border bg-light small">
                    <div class="mb-2"><i class="bi bi-check-circle-fill text-azka me-1"></i> Stok masing-masing batch obat telah ditambahkan ke persediaan apotek.</div>
                    @if($pembelian->status_pembayaran === 'lunas')
                        <div><i class="bi bi-check-circle-fill text-azka me-1"></i> Nilai faktur sebesar <strong>Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}</strong> tercatat lunas pada Laporan Keuangan dan pengeluaran kas.</div>
                    @else
                        <div><i class="bi bi-clock-history text-danger me-1"></i> Nilai faktur sebesar <strong>Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}</strong> tercatat sebagai pembelian tempo (utang pemasok) dan belum dicatat sebagai pengeluaran kas sampai dilunasi.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="azka-card p-4 h-100">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-card-text text-muted"></i>
                    <span>Catatan Transaksi</span>
                </h6>
                <p class="text-muted small mb-0">
                    {{ $pembelian->catatan ?: 'Tidak ada catatan tambahan untuk penerimaan ini.' }}
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pelunasan -->
@if($pembelian->status_pembayaran === 'belum_lunas')
<div class="modal fade" id="modalPelunasan" tabindex="-1" aria-labelledby="modalPelunasanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('penerimaan.pelunasan', $pembelian->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2" id="modalPelunasanLabel">
                        <i class="bi bi-cash-stack text-azka"></i>
                        <span>Konfirmasi Pelunasan Faktur</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="azka-alert azka-alert-info py-2 small mb-3">
                        Anda akan menandai faktur <strong>#{{ $pembelian->nomor_faktur }}</strong> sebesar <strong>Rp {{ number_format($pembelian->total_biaya, 0, ',', '.') }}</strong> kepada <strong>{{ $pembelian->pemasok->nama_pemasok }}</strong> sebagai Lunas.
                    </div>
                    <div class="mb-1">
                        <label for="metode_pembayaran_lunas" class="form-label">
                            Metode Pembayaran <span class="text-danger">*</span>
                        </label>
                        <select name="metode_pembayaran" id="metode_pembayaran_lunas" class="form-select" required>
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-azka-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-primary px-4">
                        <i class="bi bi-check2-circle"></i>
                        <span>Konfirmasi Lunas</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
