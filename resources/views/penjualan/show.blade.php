@extends('layouts.app')

@section('title', 'Detail Penjualan: ' . $penjualan->nomor_invoice)
@section('page_title', 'Rincian Penjualan Kasir')
@section('page_subtitle', 'Detail struk penjualan, alokasi batch FEFO, dan status pembayaran')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi & Aksi -->
    <div class="azka-page-header">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('penjualan.index') }}" class="btn-azka-icon" title="Kembali ke Riwayat Penjualan">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h2 class="azka-page-header-title mb-0">Invoice #{{ $penjualan->nomor_invoice }}</h2>
                    @if($penjualan->status === 'selesai')
                        <span class="azka-badge azka-badge-success">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Selesai</span>
                        </span>
                    @else
                        <span class="azka-badge azka-badge-danger">
                            <i class="bi bi-x-circle-fill"></i>
                            <span>Dibatalkan</span>
                        </span>
                    @endif
                </div>
                <p class="azka-page-header-desc mt-1">
                    Waktu Transaksi: {{ $penjualan->tanggal_penjualan->format('d F Y, H:i') }} WIB &bull;
                    Kasir: {{ $penjualan->user->name ?? '-' }}
                </p>
            </div>
        </div>
        <div class="azka-page-actions">
            @if((auth()->user()->role ?? '') === 'pemilik' && $penjualan->status === 'selesai')
                <button type="button" class="btn btn-azka-danger" data-bs-toggle="modal" data-bs-target="#modalBatalPenjualan">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    <span>Batalkan Transaksi</span>
                </button>
            @endif
            <a href="{{ route('penjualan.cetak', $penjualan->id) }}" target="_blank" class="btn btn-azka-primary">
                <i class="bi bi-printer"></i>
                <span>Cetak Struk Kasir</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Informasi 3 Kolom -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Informasi Pelanggan &amp; Kasir</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Nama Pelanggan</span>
                        <span class="fw-bold text-dark">{{ $penjualan->nama_pelanggan }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Petugas Kasir</span>
                        <span class="fw-semibold text-dark">{{ $penjualan->user->name ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Metode Pembayaran</span>
                        @if($penjualan->metode_pembayaran === 'tunai')
                            <span class="azka-badge azka-badge-success text-uppercase">Tunai</span>
                        @elseif($penjualan->metode_pembayaran === 'transfer')
                            <span class="azka-badge azka-badge-info text-uppercase">Transfer Bank</span>
                        @else
                            <span class="azka-badge azka-badge-neutral text-uppercase">QRIS</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Jumlah Item</span>
                        <span class="fw-bold text-dark tabular-nums">{{ $penjualan->details->sum('jumlah') }} unit</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Rincian Pembayaran</h6>
                <div class="d-flex flex-column gap-2 small tabular-nums">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Subtotal Belanja</span>
                        <span class="fw-bold text-dark">Rp {{ number_format($penjualan->total_harga, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Potongan Diskon</span>
                        <span class="text-danger fw-semibold">
                            {{ $penjualan->diskon > 0 ? '-Rp ' . number_format($penjualan->diskon, 0, ',', '.') : 'Rp 0' }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Uang Diterima</span>
                        <span class="fw-semibold text-dark">Rp {{ number_format($penjualan->jumlah_diterima, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-1">
                        <span class="fw-bold text-azka">Kembalian</span>
                        <span class="fw-bold text-azka">Rp {{ number_format($penjualan->kembalian, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4 text-center d-flex flex-column justify-content-center">
                <div class="text-muted small text-uppercase fw-bold mb-1" style="letter-spacing: 0.05em;">Total Penerimaan Bersih</div>
                <div class="fs-2 fw-bold text-azka tabular-nums mb-2">
                    Rp {{ number_format($penjualan->total_bayar, 0, ',', '.') }}
                </div>
                <div class="small text-muted tabular-nums">
                    Estimasi Keuntungan Kotor: <strong class="text-dark">Rp {{ number_format($penjualan->totalLabaKotor(), 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Obat Terjual -->
    <div class="azka-card mb-4">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-capsule-pill"></i>
                </div>
                <h6>Rincian Obat &amp; Alokasi Batch FEFO</h6>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $penjualan->details->count() }} Baris Item</span>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 48px;">#</th>
                        <th>Nama Obat</th>
                        <th>Alokasi Nomor Batch</th>
                        <th>Tanggal Kedaluwarsa</th>
                        <th class="text-center">Kuantitas</th>
                        <th class="text-end">Harga Jual Satuan</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($penjualan->details as $index => $detail)
                        <tr>
                            <td class="text-muted tabular-nums">{{ $index + 1 }}</td>
                            <td>
                                <a href="{{ route('obat.show', $detail->obat_id) }}" class="fw-semibold text-dark text-decoration-none">
                                    {{ $detail->obat->nama_obat ?? '-' }}
                                </a>
                                <div class="mt-1"><span class="azka-code-pill">{{ $detail->obat->kode_obat ?? '-' }}</span></div>
                            </td>
                            <td><span class="azka-code-pill">{{ $detail->nomor_batch }}</span></td>
                            <td class="small fw-semibold text-dark tabular-nums">
                                {{ \Carbon\Carbon::parse($detail->tanggal_kedaluwarsa)->format('d/m/Y') }}
                            </td>
                            <td class="text-center tabular-nums">
                                <span class="fw-bold text-dark">{{ $detail->jumlah }}</span>
                                <span class="small text-muted">{{ $detail->obat->satuan ?? 'unit' }}</span>
                            </td>
                            <td class="text-end tabular-nums">
                                Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold text-dark tabular-nums">
                                Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-end fw-bold">Grand Total Bayar:</td>
                        <td class="text-end fw-bold text-azka fs-6 tabular-nums">
                            Rp {{ number_format($penjualan->total_bayar, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Integrasi Sistem & Catatan -->
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="azka-card p-4 h-100">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-diagram-3 text-azka"></i>
                    <span>Integrasi Stok &amp; Keuangan</span>
                </h6>
                @if($penjualan->status === 'selesai')
                    <div class="p-3 rounded-3 border bg-light small">
                        <div class="mb-2"><i class="bi bi-check-circle-fill text-azka me-1"></i> Stok batch FEFO telah dikurangi otomatis saat transaksi selesai.</div>
                        <div><i class="bi bi-check-circle-fill text-azka me-1"></i> Nilai transaksi <strong>Rp {{ number_format($penjualan->total_bayar, 0, ',', '.') }}</strong> masuk sebagai sumber data Laporan Keuangan.</div>
                    </div>
                @else
                    <div class="azka-alert azka-alert-danger py-2 small mb-0">
                        <i class="bi bi-exclamation-octagon me-1"></i> Transaksi ini telah <strong>Dibatalkan</strong>. Stok obat telah dikembalikan ke batch terkait dan tidak dihitung dalam Laporan Keuangan.
                    </div>
                @endif
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="azka-card p-4 h-100">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-card-text text-muted"></i>
                    <span>Catatan Transaksi</span>
                </h6>
                <p class="text-muted small mb-0">
                    {{ $penjualan->catatan ?: 'Tidak ada catatan khusus pada struk ini.' }}
                </p>
            </div>
        </div>
    </div>
</div>

@if((auth()->user()->role ?? '') === 'pemilik' && $penjualan->status === 'selesai')
<div class="modal fade" id="modalBatalPenjualan" tabindex="-1" aria-labelledby="modalBatalPenjualanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('penjualan.batal', $penjualan->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title text-danger d-flex align-items-center gap-2" id="modalBatalPenjualanLabel">
                        <i class="bi bi-exclamation-triangle"></i>
                        <span>Batalkan Transaksi Penjualan</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="azka-alert azka-alert-warning small mb-3">
                        Pembatalan transaksi <strong>#{{ $penjualan->nomor_invoice }}</strong> akan mengubah status menjadi <strong>Dibatalkan</strong>, mengembalikan seluruh stok ke batch asalnya, dan mengecualikan transaksi ini dari Laporan Keuangan.
                    </div>
                    <div class="mb-1">
                        <label for="alasan_batal" class="form-label">Alasan Pembatalan / Pengembalian <span class="text-danger">*</span></label>
                        <textarea name="alasan_batal" id="alasan_batal" rows="3" class="form-control" placeholder="Contoh: Salah input item obat oleh kasir / pengembalian pasien..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-azka-secondary px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-azka-danger px-4">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Konfirmasi Batalkan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
