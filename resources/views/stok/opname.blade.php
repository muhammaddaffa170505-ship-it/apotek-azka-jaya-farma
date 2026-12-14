@extends('layouts.app')

@section('title', 'Penyesuaian Stok (Opname)')
@section('page_title', 'Penyesuaian Stok (Opname)')
@section('page_subtitle', 'Pencatatan hasil stock opname fisik, persetujuan pemilik, dan penggantian barang dari pemasok')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Aksi -->
    <div class="azka-page-header">
        <div>
            <h2 class="azka-page-header-title">Penyesuaian Stok, Opname &amp; Penggantian Pemasok</h2>
            <p class="azka-page-header-desc">Kelola selisih fisik persediaan, obat rusak/kedaluwarsa, dan proses retur garansi barang pengganti dari pemasok.</p>
        </div>
        <div class="azka-page-actions">
            @if($pendingCount > 0)
                <span class="azka-badge azka-badge-warning py-2 px-3">
                    <i class="bi bi-hourglass-split"></i>
                    <span>{{ $pendingCount }} Opname Menunggu Persetujuan</span>
                </span>
            @endif
            <a href="{{ route('stok.monitoring') }}" class="btn btn-azka-secondary">
                <i class="bi bi-layers text-azka"></i>
                <span>Monitoring Stok &amp; FEFO</span>
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Form Input Penyesuaian Stok & Penggantian Pemasok -->
        <div class="col-12 col-lg-5">
            <div class="azka-card h-100">
                <div class="azka-panel-header">
                    <div class="azka-panel-header-title">
                        <div class="stat-icon-box stat-mint" style="width: 32px; height: 32px; font-size: 0.95rem; border-radius: 6px;">
                            <i class="bi bi-clipboard2-check"></i>
                        </div>
                        <h6 id="formHeaderTitle">Formulir Penyesuaian Stok</h6>
                    </div>
                    <span class="azka-badge azka-badge-neutral" id="modeBadge">Stock Opname</span>
                </div>

                <div class="p-4">
                    <div class="azka-alert azka-alert-info small py-2 mb-3" id="roleInfoAlert">
                        @if((auth()->user()->role ?? '') === 'pemilik')
                            Input penyesuaian oleh <strong>Pemilik</strong> langsung disetujui dan memperbarui stok fisik.
                        @else
                            Pengajuan opname oleh <strong>Admin/Kasir</strong> berstatus <em>Menunggu Persetujuan</em> Pemilik.
                        @endif
                    </div>

                    @php
                        $isPenggantian = old('jenis_penyesuaian') === 'penggantian_pemasok';
                    @endphp

                    <form action="{{ $isPenggantian ? route('stok.penggantian.store') : route('stok.opname.store') }}" method="POST" id="formOpname">
                        @csrf

                        <!-- 1. Kategori Penyesuaian (Pilihan Utama) -->
                        <div class="mb-3">
                            <label for="jenis_penyesuaian" class="form-label">Kategori Penyesuaian <span class="text-danger">*</span></label>
                            <select name="jenis_penyesuaian" id="jenis_penyesuaian" class="form-select fw-semibold @error('jenis_penyesuaian') is-invalid @enderror" required onchange="toggleFormMode()">
                                <option value="opname" {{ old('jenis_penyesuaian', 'opname') === 'opname' ? 'selected' : '' }}>Hasil Stock Opname</option>
                                <option value="penggantian_pemasok" {{ old('jenis_penyesuaian') === 'penggantian_pemasok' ? 'selected' : '' }}>Penggantian Barang dari Pemasok</option>
                            </select>
                            @error('jenis_penyesuaian')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- ================= CONTAINER A: OPNAME FISIK STANDAR ================= -->
                        <div id="sectionOpnameStandard" class="{{ $isPenggantian ? 'd-none' : '' }}">
                            <div class="mb-3">
                                <label for="opname_obat_id" class="form-label">Pilih Obat <span class="text-danger">*</span></label>
                                <select name="obat_id" id="opname_obat_id" class="form-select @error('obat_id') is-invalid @enderror" onchange="onObatChange()" {{ $isPenggantian ? 'disabled' : '' }}>
                                    <option value="">-- Pilih Obat --</option>
                                    @foreach($obats as $o)
                                        <option value="{{ $o->id }}"
                                            data-satuan="{{ $o->satuan }}"
                                            data-stok="{{ $o->total_stok }}"
                                            data-nama="{{ $o->nama_obat }}"
                                            {{ old('obat_id', $selectedObatId) == $o->id ? 'selected' : '' }}>
                                            [{{ $o->kode_obat }}] {{ $o->nama_obat }} (Total: {{ $o->total_stok }} {{ $o->satuan }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('obat_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="opname_batch_id" class="form-label">Pilih Batch Obat <span class="text-danger">*</span></label>
                                <select name="batch_obat_id" id="opname_batch_id" class="form-select @error('batch_obat_id') is-invalid @enderror" onchange="updateStokSistemDisplay()" {{ $isPenggantian ? 'disabled' : '' }}>
                                    <option value="">-- Pilih Obat Terlebih Dahulu --</option>
                                </select>
                                @error('batch_obat_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label text-muted">Stok Sistem</label>
                                    <input type="text" id="stok_sistem_display" class="form-control bg-light fw-bold text-dark tabular-nums" value="-" readonly>
                                </div>
                                <div class="col-6">
                                    <label for="stok_fisik" class="form-label">Stok Fisik <span class="text-danger">*</span></label>
                                    <input type="number" name="stok_fisik" id="stok_fisik" min="0" class="form-control fw-bold tabular-nums @error('stok_fisik') is-invalid @enderror" value="{{ old('stok_fisik', '') }}" oninput="calculateSelisih()" {{ $isPenggantian ? 'disabled' : '' }}>
                                    @error('stok_fisik')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="p-2 px-3 rounded-3 border bg-light mb-3 d-flex justify-content-between align-items-center">
                                <span class="small fw-semibold text-muted">Selisih (Fisik - Sistem):</span>
                                <span class="fw-bold fs-6 tabular-nums" id="selisih_display">-</span>
                            </div>

                            <div class="mb-3">
                                <label for="tanggal_opname" class="form-label">Tanggal Opname <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_opname" id="tanggal_opname" class="form-control @error('tanggal_opname') is-invalid @enderror" value="{{ old('tanggal_opname', date('Y-m-d')) }}" {{ $isPenggantian ? 'disabled' : '' }}>
                                @error('tanggal_opname')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="alasan_opname" class="form-label">Alasan Penyesuaian <span class="text-danger">*</span></label>
                                <textarea name="alasan" id="alasan_opname" rows="3" class="form-control @error('alasan') is-invalid @enderror" placeholder="Jelaskan hasil pemeriksaan fisik, nomor berita acara, atau penyebab selisih..." {{ $isPenggantian ? 'disabled' : '' }}>{{ old('alasan', old('alasan_opname')) }}</textarea>
                                @error('alasan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" id="btnSubmitOpname" class="btn btn-azka-primary py-2" {{ $isPenggantian ? 'disabled' : '' }}>
                                    <i class="bi bi-check2-circle"></i>
                                    <span>Simpan Hasil Opname</span>
                                </button>
                            </div>
                        </div>

                        <!-- ================= CONTAINER B: PENGGANTIAN BARANG DARI PEMASOK ================= -->
                        <div id="sectionPenggantianPemasok" class="{{ $isPenggantian ? '' : 'd-none' }}">
                            <div class="azka-alert azka-alert-success py-2 px-3 small d-flex align-items-start gap-2 mb-3">
                                <i class="bi bi-shield-check text-azka fs-5 mt-1"></i>
                                <div>
                                    <strong>Penerimaan Barang Pengganti:</strong> Mencatat barang baru pengganti barang rusak dari pemasok. Stok barang rusak telah dikeluarkan melalui Stock Opname, sehingga tidak dikurangi dua kali.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="gnt_penyesuaian_stok_id" class="form-label">Pilih Riwayat Opname Barang Rusak <span class="text-danger">*</span></label>
                                <select name="penyesuaian_stok_id" id="gnt_penyesuaian_stok_id" class="form-select @error('penyesuaian_stok_id') is-invalid @enderror" onchange="onOpnameRusakChange()" {{ $isPenggantian ? '' : 'disabled' }}>
                                    <option value="">-- Pilih Riwayat Opname --</option>
                                    @foreach($opnameRusaks as $op)
                                        <option value="{{ $op->id }}"
                                            data-obat-id="{{ $op->obat_id }}"
                                            data-nama-obat="{{ $op->obat->nama_obat ?? '-' }}"
                                            data-satuan="{{ $op->obat->satuan ?? 'Unit' }}"
                                            data-stok-sekarang="{{ $op->obat->total_stok ?? 0 }}"
                                            data-batch-rusak="{{ $op->batch->nomor_batch ?? '-' }}"
                                            data-rusak-total="{{ $op->rusak_total }}"
                                            data-sudah-diganti="{{ $op->sudah_diganti_total }}"
                                            data-sisa="{{ $op->sisa_belum_diganti }}"
                                            data-pemasok-id="{{ $op->pemasok_terkait_id ?? '' }}"
                                            {{ old('penyesuaian_stok_id') == $op->id ? 'selected' : '' }}>
                                            [{{ $op->kode_opname }}] {{ $op->obat->nama_obat ?? '-' }} (Batch: {{ $op->batch->nomor_batch ?? '-' }}) - Rusak: {{ $op->rusak_total }} {{ $op->obat->satuan ?? '' }} (Sisa: {{ $op->sisa_belum_diganti }} {{ $op->obat->satuan ?? '' }})
                                        </option>
                                    @endforeach
                                </select>
                                @if($opnameRusaks->isEmpty())
                                    <div class="form-text text-muted small">
                                        <i class="bi bi-info-circle me-1"></i> Tidak ada riwayat opname barang rusak yang menunggu penggantian.
                                    </div>
                                @endif
                                @error('penyesuaian_stok_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted">Nama Obat</label>
                                <div class="input-group">
                                    <input type="text" id="gnt_nama_obat_display" class="form-control bg-light fw-bold text-dark" value="-" readonly placeholder="Pilih riwayat opname di atas">
                                    <span class="input-group-text small tabular-nums" id="gnt_stok_badge">Stok Saat Ini: -</span>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="gnt_pemasok_id" class="form-label">Pemasok <span class="text-danger">*</span></label>
                                <select name="pemasok_id" id="gnt_pemasok_id" class="form-select @error('pemasok_id') is-invalid @enderror" {{ $isPenggantian ? '' : 'disabled' }}>
                                    <option value="">-- Pilih Pemasok --</option>
                                    @foreach($pemasoks as $p)
                                        <option value="{{ $p->id }}" {{ old('pemasok_id') == $p->id ? 'selected' : '' }}>
                                            {{ $p->nama_pemasok }} ({{ $p->kode_pemasok }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text text-muted small" id="gnt_pemasok_info">Otomatis dipilih dari faktur pembelian asal jika tersedia.</div>
                                @error('pemasok_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="gnt_jumlah_pengganti" class="form-label">Jumlah Diterima <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" name="jumlah_pengganti" id="gnt_jumlah_pengganti" min="1" class="form-control fw-bold text-azka tabular-nums @error('jumlah_pengganti') is-invalid @enderror" value="{{ old('jumlah_pengganti', 1) }}" oninput="calculatePenggantianSimulasi()" {{ $isPenggantian ? '' : 'disabled' }}>
                                        <span class="input-group-text gntSatuanLabel small">Unit</span>
                                    </div>
                                    <div class="form-text text-muted small" id="gnt_max_info">Maksimal: -</div>
                                    @error('jumlah_pengganti')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-6">
                                    <label for="gnt_tanggal_penggantian" class="form-label">Tanggal Penerimaan <span class="text-danger">*</span></label>
                                    <input type="date" name="tanggal_penggantian" id="gnt_tanggal_penggantian" class="form-control @error('tanggal_penggantian') is-invalid @enderror" value="{{ old('tanggal_penggantian', date('Y-m-d')) }}" {{ $isPenggantian ? '' : 'disabled' }}>
                                    @error('tanggal_penggantian')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="p-3 bg-light rounded-3 border mb-3">
                                <div class="fw-bold text-dark small mb-2 d-flex align-items-center gap-1">
                                    <i class="bi bi-box-arrow-in-down text-azka"></i>
                                    <span>Data Batch Pengganti Baru</span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="gnt_nomor_batch" class="form-label">No. Batch Pengganti <span class="text-danger">*</span></label>
                                        <input type="text" name="nomor_batch_pengganti" id="gnt_nomor_batch" class="form-control font-monospace @error('nomor_batch_pengganti') is-invalid @enderror" placeholder="Contoh: BATCH-NEW-01" value="{{ old('nomor_batch_pengganti') }}" {{ $isPenggantian ? '' : 'disabled' }}>
                                        @error('nomor_batch_pengganti')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-6">
                                        <label for="gnt_tgl_exp" class="form-label">Tanggal ED Pengganti <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal_kedaluwarsa_pengganti" id="gnt_tgl_exp" class="form-control @error('tanggal_kedaluwarsa_pengganti') is-invalid @enderror" min="{{ date('Y-m-d', strtotime('+1 day')) }}" value="{{ old('tanggal_kedaluwarsa_pengganti') }}" {{ $isPenggantian ? '' : 'disabled' }}>
                                        @error('tanggal_kedaluwarsa_pengganti')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="gnt_keterangan" class="form-label">Keterangan</label>
                                <textarea name="keterangan" id="gnt_keterangan" rows="2" class="form-control @error('keterangan') is-invalid @enderror" placeholder="Catatan penerimaan barang pengganti garansi (opsional)..." {{ $isPenggantian ? '' : 'disabled' }}>{{ old('keterangan') }}</textarea>
                                @error('keterangan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="p-3 bg-light rounded-3 border mb-3">
                                <div class="small text-muted fw-semibold mb-2">
                                    <i class="bi bi-calculator me-1"></i> Simulasi Perubahan Persediaan:
                                </div>
                                <div class="d-flex justify-content-between align-items-center small tabular-nums">
                                    <span>Stok Saat Ini: <strong id="simulasiStokAwal">0</strong></span>
                                    <span class="text-azka">Pengganti (+): <strong id="simulasiPengganti">+0</strong></span>
                                </div>
                                <div class="border-top pt-2 mt-2 d-flex justify-content-between align-items-center tabular-nums">
                                    <span class="fw-bold small text-dark">Estimasi Stok Akhir:</span>
                                    <span class="fw-bold fs-6 text-azka" id="simulasiStokAkhir">0</span>
                                </div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" id="btnSubmitPenggantian" class="btn btn-azka-primary py-2" {{ $isPenggantian ? '' : 'disabled' }}>
                                    <i class="bi bi-arrow-left-right"></i>
                                    <span>Konfirmasi Penerimaan Barang Pengganti</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel Riwayat: Dua Tab Terpisah (Opname vs Penggantian) -->
        <div class="col-12 col-lg-7">
            <div class="mb-3">
                <ul class="nav nav-pills azka-nav-pills w-100" id="pills-tab-riwayat" role="tablist">
                    <li class="nav-item flex-fill" role="presentation">
                        <button class="nav-link w-100 justify-content-center {{ $activeTab !== 'penggantian' ? 'active' : '' }}" id="tab-opname-link" data-bs-toggle="pill" data-bs-target="#tab-opname-pane" type="button" role="tab" aria-controls="tab-opname-pane" aria-selected="{{ $activeTab !== 'penggantian' ? 'true' : 'false' }}">
                            <i class="bi bi-clipboard2-check"></i>
                            <span>Riwayat Stock Opname</span>
                            <span class="badge bg-secondary ms-1">{{ $opnames->total() }}</span>
                        </button>
                    </li>
                    <li class="nav-item flex-fill" role="presentation">
                        <button class="nav-link w-100 justify-content-center {{ $activeTab === 'penggantian' ? 'active' : '' }}" id="tab-penggantian-link" data-bs-toggle="pill" data-bs-target="#tab-penggantian-pane" type="button" role="tab" aria-controls="tab-penggantian-pane" aria-selected="{{ $activeTab === 'penggantian' ? 'true' : 'false' }}">
                            <i class="bi bi-arrow-left-right"></i>
                            <span>Riwayat Penggantian Pemasok</span>
                            <span class="badge bg-secondary ms-1">{{ $penggantians->total() }}</span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="pills-tabContentRiwayat">
                <!-- ================= PANE 1: RIWAYAT STOCK OPNAME ================= -->
                <div class="tab-pane fade {{ $activeTab !== 'penggantian' ? 'show active' : '' }}" id="tab-opname-pane" role="tabpanel" aria-labelledby="tab-opname-link">
                    <div class="azka-filter-card">
                        <form method="GET" action="{{ route('stok.opname') }}" class="row g-2 align-items-end">
                            <input type="hidden" name="tab" value="opname">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Status Persetujuan</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="">-- Semua Status --</option>
                                    <option value="menunggu" {{ request('status') === 'menunggu' ? 'selected' : '' }}>Menunggu Persetujuan</option>
                                    <option value="disetujui" {{ request('status') === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                                    <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">Dari Tanggal</label>
                                <input type="date" name="dari_tanggal" class="form-control form-control-sm" value="{{ request('dari_tanggal') }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label">Sampai Tanggal</label>
                                <input type="date" name="sampai_tanggal" class="form-control form-control-sm" value="{{ request('sampai_tanggal') }}">
                            </div>
                            <div class="col-12 col-md-2 d-flex gap-1">
                                <button type="submit" class="btn btn-sm btn-azka-primary w-100" title="Filter"><i class="bi bi-funnel"></i></button>
                                @if(request()->hasAny(['status', 'dari_tanggal', 'sampai_tanggal']))
                                    <a href="{{ route('stok.opname', ['tab' => 'opname']) }}" class="btn btn-sm btn-azka-secondary px-2" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                                @endif
                            </div>
                        </form>
                    </div>

                    <div class="azka-card">
                        <div class="azka-panel-header">
                            <div class="azka-panel-header-title">
                                <div class="stat-icon-box stat-mint" style="width: 30px; height: 30px; font-size: 0.9rem; border-radius: 6px;">
                                    <i class="bi bi-list-check"></i>
                                </div>
                                <h6>Daftar Hasil Stock Opname</h6>
                            </div>
                            <span class="azka-badge azka-badge-neutral tabular-nums">{{ $opnames->total() }} Catatan</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-azka">
                                <thead>
                                    <tr>
                                        <th>Kode &amp; Tanggal</th>
                                        <th>Obat &amp; Batch</th>
                                        <th class="text-center">Sistem &rarr; Fisik</th>
                                        <th class="text-center">Selisih</th>
                                        <th>Alasan &amp; Petugas</th>
                                        <th class="text-center">Status</th>
                                        @if((auth()->user()->role ?? '') === 'pemilik')
                                            <th class="text-end">Persetujuan</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($opnames as $op)
                                        <tr>
                                            <td class="small tabular-nums">
                                                <div class="fw-bold font-monospace text-dark">{{ $op->kode_opname }}</div>
                                                <div class="text-muted">{{ $op->tanggal_opname->format('d/m/Y') }}</div>
                                            </td>
                                            <td class="small">
                                                <div class="fw-semibold text-dark">{{ $op->obat->nama_obat ?? '-' }}</div>
                                                <div class="text-muted font-monospace">{{ $op->batch->nomor_batch ?? '-' }}</div>
                                                <span class="azka-badge azka-badge-neutral mt-1" style="font-size: 0.66rem;">{{ ucfirst($op->jenis_penyesuaian) }}</span>
                                            </td>
                                            <td class="text-center small font-monospace tabular-nums">
                                                {{ $op->stok_sistem }} &rarr; <strong>{{ $op->stok_fisik }}</strong>
                                            </td>
                                            <td class="text-center fw-bold tabular-nums {{ $op->selisih > 0 ? 'text-azka' : 'text-danger' }}">
                                                {{ $op->selisih > 0 ? '+' . $op->selisih : $op->selisih }}
                                            </td>
                                            <td class="small">
                                                <div class="text-dark">{{ $op->alasan }}</div>
                                                <div class="text-muted">Oleh: {{ $op->user->name ?? '-' }}</div>
                                                @if($op->catatan_persetujuan)
                                                    <div class="text-muted fst-italic" style="font-size: 0.72rem;">Catatan: {{ $op->catatan_persetujuan }}</div>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($op->status === 'disetujui')
                                                    <span class="azka-badge azka-badge-success">Disetujui</span>
                                                @elseif($op->status === 'ditolak')
                                                    <span class="azka-badge azka-badge-danger">Ditolak</span>
                                                @else
                                                    <span class="azka-badge azka-badge-warning">Menunggu</span>
                                                @endif
                                            </td>
                                            @if((auth()->user()->role ?? '') === 'pemilik')
                                                <td class="text-end">
                                                    @if($op->status === 'menunggu')
                                                        <div class="d-inline-flex gap-1">
                                                            <form action="{{ route('stok.opname.approve', $op->id) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn-azka-icon icon-edit" title="Setujui & Perbarui Stok" onclick="return confirm('Setujui penyesuaian stok ini? Stok batch akan diperbarui.');">
                                                                    <i class="bi bi-check-lg"></i>
                                                                </button>
                                                            </form>
                                                            <button type="button" class="btn-azka-icon icon-delete" title="Tolak Pengajuan"
                                                                onclick="openTolakModal('{{ route('stok.opname.reject', $op->id) }}', '{{ $op->kode_opname }}')">
                                                                <i class="bi bi-x-lg"></i>
                                                            </button>
                                                        </div>
                                                    @else
                                                        <span class="small text-muted">{{ $op->approver->name ?? '-' }}</span>
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ (auth()->user()->role ?? '') === 'pemilik' ? 7 : 6 }}">
                                                <div class="azka-empty-state py-4">
                                                    <div class="azka-empty-state-icon"><i class="bi bi-clipboard2-check"></i></div>
                                                    <div class="azka-empty-state-title">Belum Ada Riwayat Opname</div>
                                                    <p class="azka-empty-state-desc">Belum ada riwayat penyesuaian stok (opname) yang tercatat.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($opnames->hasPages())
                            <div class="azka-pagination-bar">
                                <div class="small text-muted tabular-nums">Menampilkan {{ $opnames->firstItem() }}–{{ $opnames->lastItem() }} dari {{ $opnames->total() }} data</div>
                                <div>{{ $opnames->links() }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- ================= PANE 2: RIWAYAT PENGGANTIAN DARI PEMASOK ================= -->
                <div class="tab-pane fade {{ $activeTab === 'penggantian' ? 'show active' : '' }}" id="tab-penggantian-pane" role="tabpanel" aria-labelledby="tab-penggantian-link">
                    <div class="azka-card">
                        <div class="azka-panel-header">
                            <div class="azka-panel-header-title">
                                <div class="stat-icon-box stat-info" style="width: 30px; height: 30px; font-size: 0.9rem; border-radius: 6px;">
                                    <i class="bi bi-arrow-left-right"></i>
                                </div>
                                <div>
                                    <h6>Riwayat Penggantian Barang dari Pemasok</h6>
                                    <div class="small text-muted">Retur obat rusak dan penerimaan obat pengganti garansi (tanpa faktur pembelian).</div>
                                </div>
                            </div>
                            <span class="azka-badge azka-badge-info tabular-nums">{{ $penggantians->total() }} Transaksi</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-azka">
                                <thead>
                                    <tr>
                                        <th>No. Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Obat</th>
                                        <th>Pemasok</th>
                                        <th>Ref. Opname &amp; Batch Asal</th>
                                        <th>Batch Pengganti</th>
                                        <th>Petugas &amp; Keterangan</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($penggantians as $pg)
                                        <tr>
                                            <td class="small">
                                                <span class="azka-code-pill">{{ $pg->nomor_penggantian }}</span>
                                            </td>
                                            <td class="small text-muted tabular-nums">{{ $pg->tanggal_penggantian->format('d/m/Y') }}</td>
                                            <td class="small">
                                                <div class="fw-semibold text-dark">{{ $pg->obat->nama_obat ?? '-' }}</div>
                                                <div class="text-muted font-monospace">{{ $pg->obat->kode_obat ?? '-' }}</div>
                                            </td>
                                            <td class="small fw-semibold text-dark">{{ $pg->pemasok->nama_pemasok ?? '-' }}</td>
                                            <td class="small">
                                                @if($pg->penyesuaianStok)
                                                    <span class="azka-code-pill">{{ $pg->penyesuaianStok->kode_opname }}</span>
                                                @elseif($pg->nomor_faktur_asal)
                                                    <span class="azka-code-pill">{{ $pg->nomor_faktur_asal }}</span>
                                                @endif
                                                <div class="text-muted font-monospace mt-1">Batch: {{ $pg->batchRusak->nomor_batch ?? '-' }}</div>
                                                <div class="small text-danger">Rusak: {{ $pg->jumlah_rusak }} {{ $pg->obat->satuan ?? 'Unit' }}</div>
                                            </td>
                                            <td class="small">
                                                <span class="azka-badge azka-badge-success">+{{ $pg->jumlah_pengganti }} {{ $pg->obat->satuan ?? 'Unit' }}</span>
                                                <div class="text-muted font-monospace mt-1 tabular-nums">
                                                    {{ $pg->nomor_batch_pengganti }} &bull; ED: {{ $pg->tanggal_kedaluwarsa_pengganti->format('d/m/Y') }}
                                                </div>
                                            </td>
                                            <td class="small">
                                                <div class="text-dark">{{ $pg->keterangan ?? $pg->alasan }}</div>
                                                <div class="text-muted">Oleh: {{ $pg->user->name ?? '-' }}</div>
                                            </td>
                                            <td class="text-center">
                                                <span class="azka-badge azka-badge-success">Selesai</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8">
                                                <div class="azka-empty-state py-4">
                                                    <div class="azka-empty-state-icon"><i class="bi bi-arrow-left-right"></i></div>
                                                    <div class="azka-empty-state-title">Belum Ada Penggantian Pemasok</div>
                                                    <p class="azka-empty-state-desc">Belum ada riwayat penggantian barang dari pemasok.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($penggantians->hasPages())
                            <div class="azka-pagination-bar">
                                <div class="small text-muted tabular-nums">Menampilkan {{ $penggantians->firstItem() }}–{{ $penggantians->lastItem() }} dari {{ $penggantians->total() }} data</div>
                                <div>{{ $penggantians->links() }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if((auth()->user()->role ?? '') === 'pemilik')
<div class="modal fade" id="modalTolakOpname" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="formTolakOpname" method="POST" action="">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title text-danger d-flex align-items-center gap-2">
                        <i class="bi bi-x-circle"></i>
                        <span>Tolak Pengajuan Opname <span id="tolakKodeText"></span></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <label for="catatan_persetujuan" class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea name="catatan_persetujuan" id="catatan_persetujuan" rows="3" class="form-control" placeholder="Tuliskan alasan penolakan atau instruksi hitung ulang..." required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-azka-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-azka-danger px-4">Tolak Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    const obatsData = @json($obats);
    const oldBatchId = @json(old('batch_obat_id', $selectedBatchId));

    function toggleFormMode() {
        const mode = document.getElementById('jenis_penyesuaian').value;
        const isPenggantian = (mode === 'penggantian_pemasok');
        const form = document.getElementById('formOpname');
        const sectionOpname = document.getElementById('sectionOpnameStandard');
        const sectionPenggantian = document.getElementById('sectionPenggantianPemasok');
        const formTitle = document.getElementById('formHeaderTitle');
        const modeBadge = document.getElementById('modeBadge');
        const roleInfo = document.getElementById('roleInfoAlert');

        if (isPenggantian) {
            form.action = '{{ route('stok.penggantian.store') }}';
            sectionOpname.classList.add('d-none');
            sectionPenggantian.classList.remove('d-none');
            formTitle.innerText = 'Formulir Penggantian Pemasok';
            modeBadge.innerText = 'Penggantian Pemasok';
            modeBadge.className = 'azka-badge azka-badge-info';
            if (roleInfo) roleInfo.classList.add('d-none');

            sectionOpname.querySelectorAll('input, select, textarea, button').forEach(el => {
                el.disabled = true;
                el.required = false;
            });

            sectionPenggantian.querySelectorAll('input, select, textarea, button').forEach(el => {
                el.disabled = false;
            });
            toggleRequiredPenggantian(true);

            onOpnameRusakChange();
        } else {
            form.action = '{{ route('stok.opname.store') }}';
            sectionOpname.classList.remove('d-none');
            sectionPenggantian.classList.add('d-none');
            formTitle.innerText = 'Formulir Penyesuaian Stok';
            modeBadge.innerText = 'Stock Opname';
            modeBadge.className = 'azka-badge azka-badge-neutral';
            if (roleInfo) roleInfo.classList.remove('d-none');

            sectionPenggantian.querySelectorAll('input, select, textarea, button').forEach(el => {
                el.disabled = true;
                el.required = false;
            });

            sectionOpname.querySelectorAll('input, select, textarea, button').forEach(el => {
                el.disabled = false;
            });
            toggleRequiredOpname(true);

            updateStokSistemDisplay();
        }
    }

    function toggleRequiredOpname(isRequired) {
        document.getElementById('opname_obat_id').required = isRequired;
        document.getElementById('opname_batch_id').required = isRequired;
        document.getElementById('stok_fisik').required = isRequired;
        document.getElementById('tanggal_opname').required = isRequired;
        document.getElementById('alasan_opname').required = isRequired;
    }

    function toggleRequiredPenggantian(isRequired) {
        document.getElementById('gnt_penyesuaian_stok_id').required = isRequired;
        document.getElementById('gnt_pemasok_id').required = isRequired;
        document.getElementById('gnt_jumlah_pengganti').required = isRequired;
        document.getElementById('gnt_nomor_batch').required = isRequired;
        document.getElementById('gnt_tgl_exp').required = isRequired;
        document.getElementById('gnt_tanggal_penggantian').required = isRequired;
    }

    function onObatChange() {
        loadBatchesForObat();
        updateSatuanLabels();
    }

    function updateSatuanLabels() {
        const select = document.getElementById('opname_obat_id');
        const selected = select.options[select.selectedIndex];
        const satuan = selected && selected.dataset.satuan ? selected.dataset.satuan : 'Unit';

        document.querySelectorAll('.satuanLabel').forEach(el => {
            el.innerText = satuan;
        });
    }

    function loadBatchesForObat() {
        const obatId = document.getElementById('opname_obat_id').value;
        const batchSelect = document.getElementById('opname_batch_id');
        batchSelect.innerHTML = '<option value="">-- Pilih Batch --</option>';

        const obat = obatsData.find(o => String(o.id) === String(obatId));
        if (obat && obat.batches && obat.batches.length > 0) {
            obat.batches.forEach(b => {
                const edDate = b.tanggal_kedaluwarsa ? String(b.tanggal_kedaluwarsa).substring(0, 10) : '-';
                const opt = document.createElement('option');
                opt.value = b.id;
                opt.dataset.stok = b.stok;
                opt.dataset.satuan = obat.satuan;
                opt.text = `${b.nomor_batch} | ED: ${edDate} | Stok Sistem: ${b.stok} ${obat.satuan}`;
                if (oldBatchId && String(oldBatchId) === String(b.id)) {
                    opt.selected = true;
                }
                batchSelect.appendChild(opt);
            });
        } else if (obat) {
            batchSelect.innerHTML = '<option value="">Obat ini belum memiliki batch terdaftar</option>';
        }

        updateStokSistemDisplay();
    }

    function updateStokSistemDisplay() {
        const batchSelect = document.getElementById('opname_batch_id');
        const selected = batchSelect.options[batchSelect.selectedIndex];
        const display = document.getElementById('stok_sistem_display');

        if (selected && selected.dataset.stok !== undefined) {
            display.value = selected.dataset.stok + ' ' + (selected.dataset.satuan || '');
        } else {
            display.value = '-';
        }
        calculateSelisih();
    }

    function calculateSelisih() {
        const batchSelect = document.getElementById('opname_batch_id');
        const selected = batchSelect.options[batchSelect.selectedIndex];
        const fisikInput = document.getElementById('stok_fisik').value;
        const selisihEl = document.getElementById('selisih_display');

        if (!selected || selected.dataset.stok === undefined || fisikInput === '') {
            selisihEl.innerText = '-';
            selisihEl.className = 'fw-bold fs-6 text-muted tabular-nums';
            return;
        }

        const sistem = parseInt(selected.dataset.stok, 10);
        const fisik = parseInt(fisikInput, 10);
        const selisih = fisik - sistem;

        if (selisih > 0) {
            selisihEl.innerText = '+' + selisih + ' (Lebih)';
            selisihEl.className = 'fw-bold fs-6 text-azka tabular-nums';
        } else if (selisih < 0) {
            selisihEl.innerText = selisih + ' (Kurang)';
            selisihEl.className = 'fw-bold fs-6 text-danger tabular-nums';
        } else {
            selisihEl.innerText = '0 (Sesuai)';
            selisihEl.className = 'fw-bold fs-6 text-secondary tabular-nums';
        }
    }

    function onOpnameRusakChange() {
        const select = document.getElementById('gnt_penyesuaian_stok_id');
        const opt = select.options[select.selectedIndex];

        const displayObat = document.getElementById('gnt_nama_obat_display');
        const badgeStok = document.getElementById('gnt_stok_badge');
        const maxInfo = document.getElementById('gnt_max_info');
        const inputJumlah = document.getElementById('gnt_jumlah_pengganti');
        const selectPemasok = document.getElementById('gnt_pemasok_id');
        const pemasokInfo = document.getElementById('gnt_pemasok_info');

        if (opt && opt.value) {
            const namaObat = opt.dataset.namaObat || '-';
            const satuan = opt.dataset.satuan || 'Unit';
            const stokSekarang = parseInt(opt.dataset.stokSekarang, 10) || 0;
            const sisa = parseInt(opt.dataset.sisa, 10) || 1;
            const pemasokId = opt.dataset.pemasokId;

            displayObat.value = namaObat;
            badgeStok.innerText = 'Stok Saat Ini: ' + stokSekarang + ' ' + satuan;
            maxInfo.innerText = 'Maksimal: ' + sisa + ' ' + satuan + ' (Sisa barang rusak yang belum diganti)';
            inputJumlah.max = sisa;
            if (parseInt(inputJumlah.value, 10) > sisa || !inputJumlah.value) {
                inputJumlah.value = sisa;
            }

            document.querySelectorAll('.gntSatuanLabel').forEach(el => el.innerText = satuan);

            if (pemasokId) {
                selectPemasok.value = pemasokId;
                pemasokInfo.innerHTML = '<span class="text-azka"><i class="bi bi-check-circle me-1"></i>Otomatis dipilih dari pemasok asal faktur pembelian.</span>';
            } else {
                pemasokInfo.innerText = 'Pilih pemasok distributor obat.';
            }
        } else {
            displayObat.value = '-';
            badgeStok.innerText = 'Stok Saat Ini: -';
            maxInfo.innerText = 'Maksimal: -';
            pemasokInfo.innerText = 'Otomatis dipilih dari faktur pembelian asal jika tersedia.';
        }

        calculatePenggantianSimulasi();
    }

    function calculatePenggantianSimulasi() {
        const select = document.getElementById('gnt_penyesuaian_stok_id');
        const opt = select.options[select.selectedIndex];

        const stokSekarang = opt && opt.value ? (parseInt(opt.dataset.stokSekarang, 10) || 0) : 0;
        const satuan = opt && opt.value ? (opt.dataset.satuan || 'Unit') : 'Unit';
        const penggantiVal = parseInt(document.getElementById('gnt_jumlah_pengganti').value, 10) || 0;

        document.getElementById('simulasiStokAwal').innerText = stokSekarang + ' ' + satuan;
        document.getElementById('simulasiPengganti').innerText = '+' + penggantiVal + ' ' + satuan;

        const estimasiAkhir = stokSekarang + penggantiVal;
        const estimasiEl = document.getElementById('simulasiStokAkhir');
        estimasiEl.innerText = estimasiAkhir + ' ' + satuan;
    }

    function openTolakModal(actionUrl, kode) {
        document.getElementById('formTolakOpname').action = actionUrl;
        document.getElementById('tolakKodeText').innerText = '#' + kode;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTolakOpname')).show();
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (document.getElementById('opname_obat_id') && document.getElementById('opname_obat_id').value) {
            onObatChange();
        }
        if (document.getElementById('gnt_penyesuaian_stok_id') && document.getElementById('gnt_penyesuaian_stok_id').value) {
            onOpnameRusakChange();
        }
        toggleFormMode();

        const form = document.getElementById('formOpname');
        if (form) {
            form.addEventListener('submit', function() {
                const mode = document.getElementById('jenis_penyesuaian').value;
                const isPenggantian = (mode === 'penggantian_pemasok');
                const sectionOpname = document.getElementById('sectionOpnameStandard');
                const sectionPenggantian = document.getElementById('sectionPenggantianPemasok');

                if (isPenggantian) {
                    sectionOpname.querySelectorAll('input, select, textarea, button').forEach(el => el.disabled = true);
                    sectionPenggantian.querySelectorAll('input, select, textarea, button').forEach(el => el.disabled = false);
                } else {
                    sectionPenggantian.querySelectorAll('input, select, textarea, button').forEach(el => el.disabled = true);
                    sectionOpname.querySelectorAll('input, select, textarea, button').forEach(el => el.disabled = false);
                }
            });
        }
    });
</script>
@endpush
