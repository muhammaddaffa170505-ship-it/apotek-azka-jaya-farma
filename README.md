# Sistem Manajemen Keuangan & Persediaan Obat
## Apotek Azka Jaya Farma

[![Laravel](https://img.shields.io/badge/Laravel-13.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.5-blue.svg)](https://php.net)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.3-purple.svg)](https://getbootstrap.com)
[![Tests](https://img.shields.io/badge/Tests-63%20Passed%20(205%20assertions)-success.svg)](tests/)
[![License](https://img.shields.io/badge/License-Proprietary-darkgreen.svg)]()

Aplikasi web terintegrasi untuk pengelolaan operasional, persediaan farmasi berbasis **FEFO (First Expired, First Out)**, kasir pintar (Point of Sale), pembukuan arus kas, serta laporan laba rugi komprehensif pada **Apotek Azka Jaya Farma**.

---

## 🌟 Fitur Utama & Keunggulan Sistem

### 1. Manajemen Persediaan Obat & Multi-Batch FEFO
- **Metode FEFO Otomatis**: Pengurangan stok saat transaksi kasir memprioritaskan batch obat yang tanggal kedaluwarsanya paling dekat terlebih dahulu.
- **Pencegahan Stok Negatif**: Validasi berlapis di tingkat database dan controller memastikan stok tidak pernah minus.
- **Buku Kartu Stok (Audit Trail)**: Setiap pergerakan stok (saldo awal, pembelian faktur, retur/penyesuaian, penjualan kasir) tercatat rapi secara real-time.
- **Monitoring Kedaluwarsa & Stok Kritis**: Peringatan visual otomatis untuk batch obat kedaluwarsa dalam ≤90 hari dan obat di bawah batas minimum stok.

### 2. Transaksi Kasir Pintar (Point of Sale / POS)
- **Antarmuka Split-Screen Cepat**: Pencarian obat instan, penambahan ke keranjang, dan alokasi batch otomatis atau manual.
- **Metode Pembayaran Lengkap**: Mendukung pembayaran Tunai (dengan hitung kembalian instan), Transfer Bank, dan QRIS.
- **Struk Penjualan Thermal**: Format cetak struk siap pakai ramah printer thermal ukuran 58mm dan 80mm dengan barcode/nomor invoice.
- **Integrasi Keuangan Otomatis**: Setiap penjualan langsung membukukan arus kas masuk secara instan.

### 3. Pengadaan & Pembelian dari Pemasok (PBF)
- **Pencatatan Faktur Pemasok**: Manajemen distributor resmi (PBF) dengan nomor faktur, tanggal jatuh tempo, dan rincian batch obat baru.
- **Otomatisasi Stok & Pengeluaran Kas**: Penerimaan barang otomatis menambah stok batch dan mencatat arus kas keluar pada status lunas.
- **Manajemen Hutang Pembelian**: Pelacakan pembelian tempo dan fitur pelunasan hutang terintegrasi.

### 4. Manajemen Keuangan & Arus Kas (Cash Flow Ledger)
- **Buku Kas Harian**: Pencatatan pemasukan dan pengeluaran tunai maupun transfer secara detail.
- **Proteksi Integritas Data**: Transaksi keuangan yang dibuat otomatis oleh kasir/pembelian tidak dapat diubah/dihapus sembarangan.
- **Pencatatan Beban Operasional**: Input manual biaya listrik, air, sewa, gaji, dan kebutuhan operasional apotek.

### 5. Laporan Komprehensif & Format Cetak
- **Laporan Penjualan**: Rekapitulasi omzet kotor, diskon, omzet bersih, HPP, margin laba kotor, dan daftar 5 obat terlaris.
- **Laporan Persediaan Obat**: Valuasi total aset stok berdasarkan harga beli, daftar stok kritis, dan pemantauan batch kedaluwarsa.
- **Laporan Laba Rugi (Khusus Pemilik)**: Laporan laba kotor, beban operasional, dan laba bersih dengan layout cetak resmi kop apotek.

### 6. Keamanan & RBAC (Role-Based Access Control)
- **2 Peran Pengguna Ketat**:
  - `pemilik`: Akses penuh ke seluruh modul, manajemen pengguna, laporan keuangan laba rugi, dan riwayat aktivitas audit.
  - `kasir`: Operasional harian (POS Penjualan, Penerimaan Pembelian, Pengelolaan Stok Obat, Laporan Penjualan & Persediaan).
- **Audit Trail Aktivitas**: Rekam jejak seluruh operasi sensitif (login, perubahan data master, mutasi stok, transaksi kas) lengkap dengan User, Modul, IP Address, dan User Agent.

---

## 🔑 Akun Default & Kredensial Pengujian

Setelah menjalankan seeder database, sistem menyediakan 2 akun siap pakai:

| Peran (Role) | Username | Password | Hak Akses Utama |
|---|---|---|---|
| **Pemilik Apotek** | `pemilik` | `password123` | Akses penuh (Dashboard, Keuangan, Laba Rugi, Master User, Audit Trail, Stok, POS, Pembelian) |
| **Kasir / Staf** | `kasir` | `password123` | Operasional kasir (POS Kasir, Katalog Obat, Stok Masuk/Keluar, Pembelian Pemasok, Laporan Penjualan/Stok) |

---

## 🛠️ Prasyarat & Lingkungan Pengembangan

- **PHP**: Versi 8.2 atau lebih tinggi (Direkomendasikan PHP 8.3 / 8.4 / 8.5)
- **Ekstensi PHP**: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `curl`
- **Database**: MySQL 8.0+ atau MariaDB 10.4+
- **Composer**: Versi 2.x
- **Web Server**: Apache / Nginx (Laragon, XAMPP, atau Laravel Valet)

---

## 🚀 Panduan Instalasi Lokal

### 1. Kloning Repositori
```bash
git clone <url-repository> apotek-azka
cd apotek-azka
```

### 2. Instal Dependensi Composer
```bash
composer install
```

### 3. Konfigurasi Lingkungan (`.env`)
Salin berkas contoh lingkungan dan sesuaikan kredensial basis data:
```bash
cp .env.example .env
```
Buka `.env` dan pastikan konfigurasi database sesuai:
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=apotek_azka
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Buat Application Key
```bash
php artisan key:generate
```

### 5. Migrasi & Seed Database Awal
Perintah ini akan membuat seluruh tabel dan mengisi data awal (kategori obat, katalog obat contoh dengan batch FEFO, pemasok, transaksi contoh, serta akun pemilik & kasir):
```bash
php artisan migrate:fresh --seed
```

### 6. Jalankan Server Lokal
```bash
php artisan serve
```
Aplikasi dapat diakses melalui peramban web di:
```
http://127.0.0.1:8000
```

---

## 🗺️ Struktur Menu & Pemetaan Rute

| URI | Nama Rute | Otorisasi Role | Deskripsi |
|---|---|---|---|
| `/login` | `login` | Publik (Guest) | Halaman autentikasi sistem |
| `/dashboard` | `dashboard` | `pemilik`, `kasir` | Ringkasan indikator kinerja & peringatan stok/ED |
| `/obat` | `obat.index` | `pemilik`, `kasir` | Data master katalog obat, filter & CRUD |
| `/kategori-obat` | `kategori-obat.index` | `pemilik`, `kasir` | Manajemen kategori sediaan farmasi |
| `/stok/masuk` | `stok.masuk` | `pemilik`, `kasir` | Formulir penerimaan stok & penambahan batch |
| `/stok/keluar` | `stok.keluar` | `pemilik`, `kasir` | Penyesuaian stok rusak/hilang/retur |
| `/stok/riwayat` | `stok.riwayat` | `pemilik`, `kasir` | Buku kartu stok (audit pergerakan stok obat) |
| `/stok/monitoring-expired` | `stok.expired` | `pemilik`, `kasir` | Pemantauan batch mendekati kadaluwarsa |
| `/pemasok` | `pemasok.index` | `pemilik`, `kasir` | Data mitra distributor resmi (PBF) |
| `/pembelian/baru` | `pembelian.create` | `pemilik`, `kasir` | Formulir pengadaan & faktur pembelian baru |
| `/pembelian` | `pembelian.index` | `pemilik`, `kasir` | Riwayat transaksi pembelian obat |
| `/penjualan/baru` | `penjualan.create` | `pemilik`, `kasir` | Antarmuka kasir pintar (Point of Sale) FEFO |
| `/penjualan` | `penjualan.index` | `pemilik`, `kasir` | Riwayat transaksi penjualan & cetak ulang struk |
| `/keuangan` | `keuangan.index` | `pemilik`, `kasir` | Buku arus kas harian & pencatatan biaya |
| `/laporan/penjualan` | `laporan.penjualan` | `pemilik`, `kasir` | Laporan omzet & laba kotor penjualan |
| `/laporan/persediaan` | `laporan.persediaan` | `pemilik`, `kasir` | Laporan valuasi aset stok & audit obat |
| `/laporan/keuangan` | `laporan.keuangan` | **Khusus `pemilik`** | Laporan Laba Rugi Komprehensif |
| `/pengguna` | `pengguna.index` | **Khusus `pemilik`** | Manajemen akun pengguna (Pemilik & Kasir) |
| `/aktivitas` | `aktivitas.index` | **Khusus `pemilik`** | Audit trail & rekam jejak aktivitas sistem |

---

## 🧪 Pengujian Otomatis (QA Test Suite)

Sistem telah diuji secara komprehensif menggunakan PHPUnit / Pest Feature Tests dengan **100% kelulusan**:

```bash
php artisan test
```

### Rekapitulasi Pengujian:
- **`AuthAndRbacTest`**: Pengujian autentikasi, proteksi brute-force, dan isolasi hak akses role Pemilik vs Kasir.
- **`ObatAndStokTest`**: Validasi CRUD katalog obat, pembuatan batch, mutasi kartu stok, dan proteksi integritas relasi.
- **`PembelianAndPemasokTest`**: Validasi pencatatan faktur, penambahan stok batch, dan pembukuan arus kas keluar otomatis.
- **`PenjualanAndPosTest`**: Validasi POS split-screen, pemotongan stok otomatis metode FEFO, struk thermal, dan arus kas masuk.
- **`KeuanganAndCashFlowTest`**: Validasi buku kas, pencatatan beban manual, dan kekebalan transaksi otomatis dari modifikasi ilegal.
- **`LaporanTest`**: Validasi kalkulasi omzet, HPP, laba kotor, laba bersih, dan proteksi otorisasi laporan keuangan.
- **`AktivitasTest`**: Validasi pencatatan log audit sistem, filter modul, kata kunci, dan proteksi akses kasir.
- **`SystemQATest`**: Validasi pengurasan multi-batch FEFO pada satu transaksi kasir dan penanganan akun nonaktif.

**Hasil Total**: `63 passed (205 assertions)`

---

## 🔒 Prosedur Keamanan & Deployment Produksi

Saat melakukan deployment ke server produksi:
1. Pastikan `APP_ENV=production` dan `APP_DEBUG=false` pada berkas `.env`.
2. Generate SSL Certificate (HTTPS) untuk enkripsi sesi login dan transaksi kasir.
3. Jalankan optimasi cache Laravel:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. Lakukan backup database MySQL secara berkala:
   ```bash
   mysqldump -u <username> -p apotek_azka > backup_apotek_$(date +%F).sql
   ```

---

## 👨‍💻 Pengembang & Hak Cipta

- **Sistem**: Sistem Informasi Manajemen Apotek Azka Jaya Farma
- **Versi**: 1.0.0 Stable
- **Lisensi**: Hak Cipta © 2026 Apotek Azka Jaya Farma. Seluruh hak cipta dilindungi.
