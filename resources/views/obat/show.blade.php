@extends('layouts.app')

@section('title', 'Detail Obat: ' . $obat->nama_obat)
@section('page_title', 'Rincian Obat & Kartu Stok')
@section('page_subtitle', 'Informasi master sediaan, daftar batch FEFO, dan riwayat mutasi stok')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Navigasi -->
    <div class="azka-page-header">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('obat.index') }}" class="btn-azka-icon" title="Kembali ke Katalog Obat">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h2 class="azka-page-header-title mb-0">{{ $obat->nama_obat }}</h2>
                    <span class="azka-code-pill">{{ $obat->kode_obat }}</span>
                </div>
                <p class="azka-page-header-desc mt-1">Golongan: {{ \App\Models\Obat::normalizeGolongan($obat->golongan_obat) }}</p>
            </div>
        </div>
        <div class="azka-page-actions">
            <a href="{{ route('obat.edit', $obat->id) }}" class="btn btn-azka-secondary">
                <i class="bi bi-pencil-square text-azka"></i>
                <span>Ubah Data</span>
            </a>
            <a href="{{ route('penerimaan.create') }}" class="btn btn-azka-outline">
                <i class="bi bi-box-arrow-in-down"></i>
                <span>Penerimaan Obat</span>
            </a>
            <a href="{{ route('stok.opname', ['obat_id' => $obat->id]) }}" class="btn btn-azka-primary">
                <i class="bi bi-clipboard2-check"></i>
                <span>Opname Stok</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Info Obat -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Informasi Master</h6>
                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="text-muted">Golongan Obat</span>
                        <span class="badge {{ \App\Models\Obat::golonganBadgeClass($obat->golongan_obat) }}">{{ \App\Models\Obat::normalizeGolongan($obat->golongan_obat) }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Satuan Unit</span>
                        <span class="fw-semibold text-dark">{{ $obat->satuan }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Lokasi Rak</span>
                        <span class="fw-semibold text-dark">{{ $obat->lokasi_rak ?: 'Belum diatur' }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Batas Stok Minimum</span>
                        <span class="fw-semibold tabular-nums" style="color: var(--warning-text);">{{ $obat->stok_minimum }} {{ $obat->satuan }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Status Keaktifan</span>
                        @if($obat->is_active)
                            <span class="azka-badge azka-badge-success">Aktif</span>
                        @else
                            <span class="azka-badge azka-badge-danger">Nonaktif</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4">
                <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Harga &amp; Margin</h6>
                <div class="d-flex flex-column gap-2 small tabular-nums">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Harga Beli Acuan</span>
                        <span class="fw-bold text-dark">Rp {{ number_format($obat->harga_beli, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Harga Jual Konsumen</span>
                        <span class="fw-bold text-azka fs-6">Rp {{ number_format($obat->harga_jual, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Potensi Margin Laba</span>
                        @php
                            $margin = $obat->harga_jual - $obat->harga_beli;
                            $persen = $obat->harga_beli > 0 ? ($margin / $obat->harga_beli) * 100 : 0;
                        @endphp
                        <span class="fw-semibold text-dark">Rp {{ number_format($margin, 0, ',', '.') }} ({{ number_format($persen, 1) }}%)</span>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-1">
                        <span class="text-muted">Estimasi Nilai Persediaan</span>
                        <span class="fw-bold text-dark">Rp {{ number_format($obat->harga_beli * $obat->total_stok, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="azka-card h-100 p-4 text-center d-flex flex-column justify-content-center">
                <div class="text-muted small text-uppercase fw-bold mb-1" style="letter-spacing: 0.05em;">Total Stok Tersedia</div>
                <div class="display-5 fw-bold text-dark tabular-nums mb-2">
                    {{ $obat->total_stok }} <span class="fs-5 text-muted fw-normal">{{ $obat->satuan }}</span>
                </div>
                <div>
                    @if($obat->total_stok <= 0)
                        <span class="badge badge-stok-habis px-3 py-2">Stok Habis</span>
                    @elseif($obat->isStokMenipis())
                        <span class="badge badge-stok-menipis px-3 py-2">Stok Menipis (Min: {{ $obat->stok_minimum }})</span>
                    @else
                        <span class="badge badge-stok-aman px-3 py-2">Persediaan Aman</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Batch Obat (FEFO) -->
    <div class="azka-card mb-4">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-layers"></i>
                </div>
                <div>
                    <h6>Daftar Batch &amp; Tanggal Kedaluwarsa (FEFO)</h6>
                    <div class="small text-muted">Urutan prioritas pengeluaran obat berdasarkan tanggal kedaluwarsa terdekat.</div>
                </div>
            </div>
            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $obat->batches->count() }} Batch Terdaftar</span>
        </div>
        <div class="table-responsive">
            <table class="table table-azka">
                <thead>
                    <tr>
                        <th style="width: 48px;">#</th>
                        <th>Nomor Batch</th>
                        <th>Tanggal Kedaluwarsa (ED)</th>
                        <th>Sisa Hari</th>
                        <th class="text-center">Stok Batch</th>
                        <th class="text-end">Harga Beli Batch</th>
                        <th class="text-end">Status Prioritas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($obat->batches as $index => $b)
                        <tr>
                            <td class="text-muted tabular-nums">{{ $index + 1 }}</td>
                            <td><span class="azka-code-pill">{{ $b->nomor_batch }}</span></td>
                            <td class="tabular-nums">{{ \Carbon\Carbon::parse($b->tanggal_kedaluwarsa)->isoFormat('D MMMM Y') }}</td>
                            <td class="tabular-nums">
                                @if($b->sisaHari() <= 0)
                                    <span class="text-danger fw-bold">Sudah Lewat ED</span>
                                @elseif($b->sisaHari() <= 30)
                                    <span class="text-danger fw-bold">{{ $b->sisaHari() }} Hari</span>
                                @elseif($b->sisaHari() <= 90)
                                    <span class="fw-bold" style="color: var(--warning-text);">{{ $b->sisaHari() }} Hari</span>
                                @else
                                    <span class="text-muted">{{ $b->sisaHari() }} Hari</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold tabular-nums {{ $b->stok <= 0 ? 'text-muted' : 'text-dark' }}">
                                {{ $b->stok }} {{ $obat->satuan }}
                            </td>
                            <td class="text-end tabular-nums">Rp {{ number_format($b->harga_beli, 0, ',', '.') }}</td>
                            <td class="text-end">
                                @if($b->stok <= 0)
                                    <span class="azka-badge azka-badge-neutral">Habis</span>
                                @elseif($b->sisaHari() <= 0)
                                    <span class="badge badge-ed-danger">Kedaluwarsa</span>
                                @elseif($b->sisaHari() <= 30)
                                    <span class="badge badge-ed-danger">FEFO Kritis (&le;30 Hari)</span>
                                @elseif($b->sisaHari() <= 90)
                                    <span class="badge badge-ed-warning">FEFO Waspada (&le;90 Hari)</span>
                                @else
                                    <span class="badge badge-stok-aman">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="azka-empty-state py-4">
                                    <div class="azka-empty-state-icon"><i class="bi bi-box"></i></div>
                                    <div class="azka-empty-state-title">Belum Ada Batch</div>
                                    <p class="azka-empty-state-desc">Belum ada nomor batch yang terdaftar untuk obat ini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Penggantian Barang dari Pemasok -->
    @if(isset($penggantians) && $penggantians->count() > 0)
        <div class="azka-card mb-4">
            <div class="azka-panel-header">
                <div class="azka-panel-header-title">
                    <div class="stat-icon-box stat-info" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                        <i class="bi bi-arrow-left-right"></i>
                    </div>
                    <div>
                        <h6>Riwayat Penggantian Barang Rusak dari Pemasok</h6>
                        <div class="small text-muted">Daftar penukaran garansi dan retur obat tanpa faktur pembelian baru.</div>
                    </div>
                </div>
                <span class="azka-badge azka-badge-info">{{ $penggantians->count() }} Transaksi Terakhir</span>
            </div>
            <div class="table-responsive">
                <table class="table table-azka">
                    <thead>
                        <tr>
                            <th>No. Penggantian</th>
                            <th>Tanggal</th>
                            <th>Pemasok</th>
                            <th class="text-center">Barang Rusak</th>
                            <th>Barang Pengganti</th>
                            <th>Alasan</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($penggantians as $p)
                            <tr>
                                <td>
                                    <span class="azka-code-pill">{{ $p->nomor_penggantian }}</span>
                                    @if($p->nomor_faktur_asal)
                                        <div class="small text-muted mt-1">Ref: {{ $p->nomor_faktur_asal }}</div>
                                    @endif
                                </td>
                                <td class="small text-muted tabular-nums">{{ $p->tanggal_penggantian?->format('d/m/Y') }}</td>
                                <td class="fw-semibold text-dark">{{ $p->pemasok->nama_pemasok ?? '-' }}</td>
                                <td class="text-center">
                                    <span class="azka-badge azka-badge-danger">-{{ $p->jumlah_rusak }} {{ $obat->satuan }}</span>
                                    @if($p->batchRusak)
                                        <div class="small text-muted mt-1"><code>{{ $p->batchRusak->nomor_batch }}</code></div>
                                    @endif
                                </td>
                                <td>
                                    <span class="azka-badge azka-badge-success">+{{ $p->jumlah_pengganti }} {{ $obat->satuan }}</span>
                                    <div class="small text-muted mt-1">
                                        <code>{{ $p->nomor_batch_pengganti }}</code> &bull; ED: {{ $p->tanggal_kedaluwarsa_pengganti?->format('d/m/Y') }}
                                    </div>
                                </td>
                                <td class="small">{{ $p->alasan }}</td>
                                <td class="small text-muted">{{ $p->user->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Riwayat Kartu Stok Terkini -->
    <div class="azka-card">
        <div class="azka-panel-header">
            <div class="azka-panel-header-title">
                <div class="stat-icon-box stat-neutral" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div>
                    <h6>Riwayat Kartu Mutasi Stok Terbaru</h6>
                    <div class="small text-muted">20 catatan mutasi stok terakhir pada obat ini.</div>
                </div>
            </div>
            <a href="{{ route('stok.monitoring', ['tab' => 'riwayat', 'obat_id' => $obat->id]) }}" class="btn btn-azka-outline">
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
                            <td class="small text-muted tabular-nums">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                @if(in_array($m->jenis_mutasi, ['masuk', 'pembelian']))
                                    <span class="azka-badge azka-badge-success">
                                        <i class="bi bi-arrow-down-left"></i>{{ ucfirst($m->jenis_mutasi) }}
                                    </span>
                                @elseif(in_array($m->jenis_mutasi, ['keluar', 'penjualan']))
                                    <span class="azka-badge azka-badge-info">
                                        <i class="bi bi-arrow-up-right"></i>{{ ucfirst($m->jenis_mutasi) }}
                                    </span>
                                @elseif($m->jenis_mutasi === 'kedaluwarsa' || $m->jenis_mutasi === 'rusak')
                                    <span class="azka-badge azka-badge-danger">
                                        <i class="bi bi-x-circle"></i>{{ ucfirst($m->jenis_mutasi) }}
                                    </span>
                                @else
                                    <span class="azka-badge azka-badge-warning">{{ ucfirst($m->jenis_mutasi) }}</span>
                                @endif
                            </td>
                            <td><span class="azka-code-pill">{{ $m->batch->nomor_batch ?? '-' }}</span></td>
                            <td class="text-center fw-bold tabular-nums {{ $m->jumlah >= 0 ? 'text-azka' : 'text-danger' }}">
                                {{ $m->jumlah > 0 ? '+' . $m->jumlah : $m->jumlah }}
                            </td>
                            <td class="text-center small text-muted tabular-nums">
                                {{ $m->stok_sebelum }} &rarr; <strong class="text-dark">{{ $m->stok_sesudah }}</strong>
                            </td>
                            <td class="small text-muted">{{ $m->keterangan ?: '-' }}</td>
                            <td class="small">{{ $m->user->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted small">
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
