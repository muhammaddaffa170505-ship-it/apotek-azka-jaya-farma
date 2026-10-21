@extends('layouts.app')

@section('title', 'Detail Penjualan: ' . $penjualan->nomor_invoice)
@section('page_title', 'Rincian Penjualan Kasir')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi & Aksi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div class="d-flex align-items-center">
            <a href="{{ route('penjualan.index') }}" class="btn btn-sm btn-light border me-3" title="Kembali ke Riwayat Penjualan">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h5 class="fw-bold mb-0 text-dark">Invoice #{{ $penjualan->nomor_invoice }}</h5>
                    <span class="badge bg-success-subtle text-success px-2 py-1">
                        <i class="bi bi-check-circle-fill me-1"></i> Selesai
                    </span>
                </div>
                <small class="text-muted">
                    Waktu Transaksi: {{ $penjualan->tanggal_penjualan->format('d F Y, H:i') }} WIB &bull; 
                    Kasir: {{ $penjualan->user->name ?? '-' }}
                </small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('penjualan.create') }}" class="btn btn-azka-primary shadow-sm">
                <i class="bi bi-cart-plus me-1"></i> Kasir Baru
            </a>
            <a href="{{ route('penjualan.cetak', $penjualan->id) }}" target="_blank" class="btn btn-light border shadow-sm">
                <i class="bi bi-printer me-1"></i> Cetak Struk Kasir
            </a>
        </div>
    </div>

    <!-- Ringkasan Informasi 3 Kolom -->
    <div class="row g-3 mb-4">
        <!-- Informasi Transaksi -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Informasi Pelanggan & Kasir</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Nama Pelanggan:</span>
                        <span class="fw-bold text-dark">{{ $penjualan->nama_pelanggan }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Petugas Kasir:</span>
                        <span class="fw-semibold text-dark">{{ $penjualan->user->name ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Metode Pembayaran:</span>
                        @if($penjualan->metode_pembayaran === 'tunai')
                            <span class="badge bg-success-subtle text-success text-uppercase">Tunai</span>
                        @elseif($penjualan->metode_pembayaran === 'transfer')
                            <span class="badge bg-info-subtle text-info text-uppercase">Transfer Bank</span>
                        @else
                            <span class="badge bg-primary-subtle text-primary text-uppercase">QRIS</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Jumlah Item:</span>
                        <span class="fw-bold text-dark">{{ $penjualan->details->sum('jumlah') }} unit</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rincian Pembayaran -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Rincian Pembayaran</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Subtotal Belanja:</span>
                        <span class="fw-bold text-dark">Rp {{ number_format($penjualan->total_harga, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Potongan Diskon:</span>
                        <span class="text-danger fw-semibold">
                            {{ $penjualan->diskon > 0 ? '-Rp ' . number_format($penjualan->diskon, 0, ',', '.') : 'Rp 0' }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Uang Diterima:</span>
                        <span class="fw-semibold text-dark">Rp {{ number_format($penjualan->jumlah_diterima, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-1">
                        <span class="fw-bold text-success">Kembalian:</span>
                        <span class="fw-bold text-success">Rp {{ number_format($penjualan->kembalian, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Bayar & Laba Kotor -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4 text-center d-flex flex-column justify-content-center">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Total Penerimaan Bersih</div>
                <div class="display-6 fw-extrabold text-success mb-2">
                    Rp {{ number_format($penjualan->total_bayar, 0, ',', '.') }}
                </div>
                <div class="small text-muted">
                    Estimasi Keuntungan Kotor: <strong class="text-primary">Rp {{ number_format($penjualan->totalLabaKotor(), 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Obat Terjual -->
    <div class="card-azka mb-4">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0 d-flex align-items-center">
                <i class="bi bi-capsule-pill text-success me-2"></i> Rincian Obat & Alokasi Batch FEFO
            </h6>
            <span class="badge bg-light text-muted border">{{ $penjualan->details->count() }} Baris Item</span>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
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
                                <span class="small fw-semibold text-dark">
                                    {{ \Carbon\Carbon::parse($detail->tanggal_kedaluwarsa)->format('d/m/Y') }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="fw-bold text-dark">{{ $detail->jumlah }}</span>
                                <span class="small text-muted">{{ $detail->obat->satuan ?? 'unit' }}</span>
                            </td>
                            <td class="text-end">
                                Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="6" class="text-end fw-bold">Grand Total Bayar:</td>
                        <td class="text-end fw-extrabold text-success fs-6">
                            Rp {{ number_format($penjualan->total_bayar, 0, ',', '.') }}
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
                    <i class="bi bi-wallet2 text-success me-2"></i> Integrasi Kas Masuk
                </h6>
                @if($penjualan->transaksiKeuangan)
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Kode Kas Masuk:</span>
                            <span class="font-monospace fw-bold text-dark">{{ $penjualan->transaksiKeuangan->kode_transaksi }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Nominal Pemasukan:</span>
                            <span class="fw-bold text-success">Rp {{ number_format($penjualan->transaksiKeuangan->nominal, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Tanggal Pencatatan:</span>
                            <span class="fw-semibold text-dark">{{ $penjualan->transaksiKeuangan->tanggal->format('d/m/Y') }}</span>
                        </div>
                        <div class="small text-muted mt-2 border-top pt-2">
                            {{ $penjualan->transaksiKeuangan->keterangan }}
                        </div>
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
                    {{ $penjualan->catatan ?: 'Tidak ada catatan khusus pada struk ini.' }}
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
