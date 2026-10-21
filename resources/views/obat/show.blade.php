@extends('layouts.app')

@section('title', 'Detail Obat: ' . $obat->nama_obat)
@section('page_title', 'Rincian Obat & Kartu Stok')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div class="d-flex align-items-center">
            <a href="{{ route('obat.index') }}" class="btn btn-sm btn-light border me-3">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h5 class="fw-bold mb-0 text-dark">{{ $obat->nama_obat }}</h5>
                <small class="text-muted"><code>{{ $obat->kode_obat }}</code> &bull; Kategori: {{ $obat->kategori->nama_kategori ?? '-' }}</small>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('obat.edit', $obat->id) }}" class="btn btn-light border text-primary">
                <i class="bi bi-pencil-square me-1"></i> Ubah Data
            </a>
            <a href="{{ url('/stok/masuk?obat_id=' . $obat->id) }}" class="btn btn-azka-outline">
                <i class="bi bi-box-arrow-in-down me-1"></i> Stok Masuk
            </a>
            <a href="{{ url('/stok/keluar?obat_id=' . $obat->id) }}" class="btn btn-light border text-danger">
                <i class="bi bi-box-arrow-up me-1"></i> Stok Keluar
            </a>
        </div>
    </div>

    <!-- Ringkasan Info Obat -->
    <div class="row g-3 mb-4">
        <!-- Info Pokok -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Informasi Master</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Golongan Obat:</span>
                        <span class="fw-semibold text-dark">{{ $obat->golongan_obat }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Satuan Unit:</span>
                        <span class="fw-semibold text-dark">{{ $obat->satuan }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Lokasi Rak:</span>
                        <span class="fw-semibold text-dark">{{ $obat->lokasi_rak ?: 'Belum diatur' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Batas Stok Minimum:</span>
                        <span class="fw-semibold text-warning">{{ $obat->stok_minimum }} {{ $obat->satuan }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Status Keaktifan:</span>
                        @if($obat->is_active)
                            <span class="badge bg-success-subtle text-success">Aktif</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger">Nonaktif</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Info Keuangan & Nilai Aset -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Harga & Margin</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Harga Beli Acuan:</span>
                        <span class="fw-bold text-dark">Rp {{ number_format($obat->harga_beli, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Harga Jual Konsumen:</span>
                        <span class="fw-bold text-success fs-6">Rp {{ number_format($obat->harga_jual, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Potensi Margin Laba:</span>
                        @php
                            $margin = $obat->harga_jual - $obat->harga_beli;
                            $persen = $obat->harga_beli > 0 ? ($margin / $obat->harga_beli) * 100 : 0;
                        @endphp
                        <span class="fw-semibold text-primary">Rp {{ number_format($margin, 0, ',', '.') }} ({{ number_format($persen, 1) }}%)</span>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-1">
                        <span class="text-muted">Estimasi Nilai Persediaan:</span>
                        <span class="fw-bold text-dark">Rp {{ number_format($obat->harga_beli * $obat->total_stok, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ringkasan Stok Fisik -->
        <div class="col-12 col-md-4">
            <div class="card-azka h-100 p-4 text-center d-flex flex-column justify-content-center">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Total Stok Tersedia</div>
                <div class="display-5 fw-extrabold text-dark mb-2">
                    {{ $obat->total_stok }} <span class="fs-5 text-muted fw-normal">{{ $obat->satuan }}</span>
                </div>
                <div>
                    @if($obat->total_stok <= 0)
                        <span class="badge badge-stok-habis px-3 py-2">Stok Habis</span>
                    @elseif($obat->isStokMenipis())
                        <span class="badge badge-stok-menipis px-3 py-2">Stok Menipis (Di bawah {{ $obat->stok_minimum }})</span>
                    @else
                        <span class="badge badge-stok-aman px-3 py-2">Persediaan Aman</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Batch Obat (FEFO) -->
    <div class="card-azka mb-4">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center">
                    <i class="bi bi-layers-fill text-success me-2"></i> Daftar Batch & Tanggal Kedaluwarsa (FEFO)
                </h6>
                <small class="text-muted">Urutan prioritas pengeluaran obat berdasarkan tanggal kedaluwarsa terdekat.</small>
            </div>
            <div>
                <span class="badge bg-light text-muted border">{{ $obat->batches->count() }} Batch Terdaftar</span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 45px;">#</th>
                        <th>Nomor Batch</th>
                        <th>Tanggal Kedaluwarsa (ED)</th>
                        <th>Sisa Hari</th>
                        <th class="text-center">Stok Batch</th>
                        <th>Harga Beli Batch</th>
                        <th class="text-end">Status Prioritas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($obat->batches as $index => $b)
                        <tr>
                            <td class="text-muted">{{ $index + 1 }}</td>
                            <td><code>{{ $b->nomor_batch }}</code></td>
                            <td>{{ \Carbon\Carbon::parse($b->tanggal_kedaluwarsa)->isoFormat('D MMMM Y') }}</td>
                            <td>
                                @if($b->sisaHari() <= 0)
                                    <span class="text-danger fw-bold">Sudah Lewat ED</span>
                                @elseif($b->sisaHari() <= 30)
                                    <span class="text-danger fw-bold">{{ $b->sisaHari() }} Hari</span>
                                @elseif($b->sisaHari() <= 90)
                                    <span class="text-warning fw-bold">{{ $b->sisaHari() }} Hari</span>
                                @else
                                    <span class="text-muted">{{ $b->sisaHari() }} Hari</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold fs-6 {{ $b->stok <= 0 ? 'text-muted' : 'text-dark' }}">
                                {{ $b->stok }} {{ $obat->satuan }}
                            </td>
                            <td>Rp {{ number_format($b->harga_beli, 0, ',', '.') }}</td>
                            <td class="text-end">
                                @if($b->stok <= 0)
                                    <span class="badge bg-secondary">Habis</span>
                                @elseif($b->sisaHari() <= 0)
                                    <span class="badge badge-ed-danger">Kedaluwarsa</span>
                                @elseif($b->sisaHari() <= 30)
                                    <span class="badge badge-ed-danger">FEFO Kritis (≤30 Hari)</span>
                                @elseif($b->sisaHari() <= 90)
                                    <span class="badge badge-ed-warning">FEFO Waspada (≤90 Hari)</span>
                                @else
                                    <span class="badge badge-stok-aman">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-box text-muted fs-3 d-block mb-1"></i>
                                Belum ada nomor batch yang terdaftar untuk obat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Kartu Stok Terkini -->
    <div class="card-azka">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center">
                    <i class="bi bi-clock-history text-primary me-2"></i> Riwayat Kartu Mutasi Stok Terbaru
                </h6>
                <small class="text-muted">20 catatan mutasi stok terakhir pada obat ini.</small>
            </div>
            <a href="{{ url('/stok/riwayat?obat_id=' . $obat->id) }}" class="btn btn-sm btn-azka-outline">
                Lihat Seluruh Riwayat
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th>Waktu Transaksi</th>
                        <th>Jenis Mutasi</th>
                        <th>No. Batch</th>
                        <th class="text-center">Perubahan</th>
                        <th class="text-center">Sebelum &rarr; Sesudah</th>
                        <th>Keterangan / Referensi</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mutasis as $m)
                        <tr>
                            <td class="small text-muted">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if(in_array($m->jenis_mutasi, ['masuk', 'pembelian']))
                                    <span class="badge bg-success-subtle text-success">
                                        <i class="bi bi-arrow-down-left me-1"></i>{{ ucfirst($m->jenis_mutasi) }}
                                    </span>
                                @elseif(in_array($m->jenis_mutasi, ['keluar', 'penjualan']))
                                    <span class="badge bg-primary-subtle text-primary">
                                        <i class="bi bi-arrow-up-right me-1"></i>{{ ucfirst($m->jenis_mutasi) }}
                                    </span>
                                @elseif($m->jenis_mutasi === 'kedaluwarsa' || $m->jenis_mutasi === 'rusak')
                                    <span class="badge bg-danger-subtle text-danger">
                                        <i class="bi bi-x-circle me-1"></i>{{ ucfirst($m->jenis_mutasi) }}
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning">{{ ucfirst($m->jenis_mutasi) }}</span>
                                @endif
                            </td>
                            <td><code>{{ $m->batch->nomor_batch ?? '-' }}</code></td>
                            <td class="text-center fw-bold {{ $m->jumlah >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $m->jumlah > 0 ? '+' . $m->jumlah : $m->jumlah }}
                            </td>
                            <td class="text-center small text-muted">
                                {{ $m->stok_sebelum }} &rarr; <strong class="text-dark">{{ $m->stok_sesudah }}</strong>
                            </td>
                            <td class="small text-muted">
                                {{ $m->keterangan ?: '-' }}
                            </td>
                            <td class="small">{{ $m->user->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Belum ada riwayat mutasi stok untuk obat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
