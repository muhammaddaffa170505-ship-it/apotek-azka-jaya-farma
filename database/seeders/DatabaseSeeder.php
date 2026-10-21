<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\BatchObat;
use App\Models\KategoriObat;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Pemasok;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Pengguna Awal
        $pemilik = User::create([
            'name' => 'Bapak Azka (Pemilik)',
            'username' => 'pemilik',
            'email' => 'pemilik@azka.com',
            'password' => Hash::make('password123'),
            'role' => 'pemilik',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'name' => 'Siti Kasir',
            'username' => 'kasir',
            'email' => 'kasir@azka.com',
            'password' => Hash::make('password123'),
            'role' => 'kasir',
            'phone' => '089876543210',
            'is_active' => true,
        ]);

        // 2. Kategori Obat
        $kategoriData = [
            ['nama_kategori' => 'Analgesik & Antipiretik', 'deskripsi' => 'Pereda nyeri dan penurun demam'],
            ['nama_kategori' => 'Antibiotik', 'deskripsi' => 'Pengobatan infeksi bakteri (dengan resep dokter)'],
            ['nama_kategori' => 'Antihistamin & Alergi', 'deskripsi' => 'Pereda gejala reaksi alergi dan gatal'],
            ['nama_kategori' => 'Vitamin & Suplemen', 'deskripsi' => 'Suplemen pendukung daya tahan tubuh dan nutrisi'],
            ['nama_kategori' => 'Antasida & Saluran Cerna', 'deskripsi' => 'Pereda asam lambung, maag, dan gangguan pencernaan'],
            ['nama_kategori' => 'Obat Batuk & Flu', 'deskripsi' => 'Meredakan gejala selesma, pilek, batuk berdahak/kering'],
            ['nama_kategori' => 'Alat Kesehatan & Medis', 'deskripsi' => 'Plester, kassa, perban, termometer, spuit, dll.'],
        ];

        $kategoriMap = [];
        foreach ($kategoriData as $kat) {
            $kategoriMap[$kat['nama_kategori']] = KategoriObat::create($kat);
        }

        // 3. Data Pemasok / Distributor
        $pemasokData = [
            [
                'kode_pemasok' => 'SPL-001',
                'nama_pemasok' => 'PT. Kimia Farma Trading & Distribution',
                'telepon' => '021-3847777',
                'email' => 'order@kftd.co.id',
                'alamat' => 'Jl. Budi Utomo No. 1, Jakarta Pusat',
                'nama_kontak' => 'Hendra Setiawan',
                'is_active' => true,
            ],
            [
                'kode_pemasok' => 'SPL-002',
                'nama_pemasok' => 'PT. Anugrah Argon Medica',
                'telepon' => '021-8990123',
                'email' => 'sales@argon.co.id',
                'alamat' => 'Kawasan Industri Pulogadung, Jakarta Timur',
                'nama_kontak' => 'Dewi Lestari',
                'is_active' => true,
            ],
            [
                'kode_pemasok' => 'SPL-003',
                'nama_pemasok' => 'PT. Mensa Binasukses',
                'telepon' => '021-7890123',
                'email' => 'distribusi@mbs.co.id',
                'alamat' => 'Jl. TB Simatupang No. 45, Jakarta Selatan',
                'nama_kontak' => 'Rudy Hartono',
                'is_active' => true,
            ],
        ];

        foreach ($pemasokData as $p) {
            Pemasok::create($p);
        }

        // 4. Data Master Obat & Batch Awal
        $obatData = [
            [
                'kode_obat' => 'OBT-0001',
                'kategori_id' => $kategoriMap['Analgesik & Antipiretik']->id,
                'nama_obat' => 'Paracetamol 500 mg',
                'satuan' => 'Strip',
                'golongan_obat' => 'Bebas',
                'harga_beli' => 8000,
                'harga_jual' => 12000,
                'stok_minimum' => 15,
                'lokasi_rak' => 'Rak A-01',
                'deskripsi' => 'Analgesik antipiretik strip isi 10 kaplet',
                'batches' => [
                    [
                        'nomor_batch' => 'BATCH-PCT-2026-01',
                        'tanggal_kedaluwarsa' => Carbon::now()->addMonths(18)->toDateString(),
                        'stok' => 40,
                        'harga_beli' => 8000,
                    ],
                    [
                        'nomor_batch' => 'BATCH-PCT-2026-02',
                        'tanggal_kedaluwarsa' => Carbon::now()->addDays(20)->toDateString(), // Mendekati ED untuk uji alert
                        'stok' => 5,
                        'harga_beli' => 7500,
                    ],
                ],
            ],
            [
                'kode_obat' => 'OBT-0002',
                'kategori_id' => $kategoriMap['Antibiotik']->id,
                'nama_obat' => 'Amoxicillin 500 mg',
                'satuan' => 'Strip',
                'golongan_obat' => 'Keras',
                'harga_beli' => 11000,
                'harga_jual' => 16000,
                'stok_minimum' => 10,
                'lokasi_rak' => 'Rak B-02',
                'deskripsi' => 'Antibiotik spektrum luas per strip isi 10 kapsul',
                'batches' => [
                    [
                        'nomor_batch' => 'BATCH-AMX-2026-01',
                        'tanggal_kedaluwarsa' => Carbon::now()->addMonths(12)->toDateString(),
                        'stok' => 25,
                        'harga_beli' => 11000,
                    ],
                ],
            ],
            [
                'kode_obat' => 'OBT-0003',
                'kategori_id' => $kategoriMap['Antasida & Saluran Cerna']->id,
                'nama_obat' => 'Promag Tablet Kunyah',
                'satuan' => 'Blister',
                'golongan_obat' => 'Bebas',
                'harga_beli' => 7000,
                'harga_jual' => 10000,
                'stok_minimum' => 20,
                'lokasi_rak' => 'Rak A-03',
                'deskripsi' => 'Antasida penawar asam lambung blister isi 12 tablet kunyah',
                'batches' => [
                    [
                        'nomor_batch' => 'BATCH-PMG-2026-01',
                        'tanggal_kedaluwarsa' => Carbon::now()->addMonths(14)->toDateString(),
                        'stok' => 8, // Di bawah stok minimum untuk uji alert stok menipis
                        'harga_beli' => 7000,
                    ],
                ],
            ],
            [
                'kode_obat' => 'OBT-0004',
                'kategori_id' => $kategoriMap['Vitamin & Suplemen']->id,
                'nama_obat' => 'Enervon-C Botol 30 Tablet',
                'satuan' => 'Botol',
                'golongan_obat' => 'Bebas',
                'harga_beli' => 42000,
                'harga_jual' => 52000,
                'stok_minimum' => 5,
                'lokasi_rak' => 'Rak C-01',
                'deskripsi' => 'Multivitamin C & B Kompleks daya tahan tubuh',
                'batches' => [
                    [
                        'nomor_batch' => 'BATCH-ENV-2026-01',
                        'tanggal_kedaluwarsa' => Carbon::now()->addMonths(24)->toDateString(),
                        'stok' => 18,
                        'harga_beli' => 42000,
                    ],
                ],
            ],
            [
                'kode_obat' => 'OBT-0005',
                'kategori_id' => $kategoriMap['Obat Batuk & Flu']->id,
                'nama_obat' => 'OBH Tropica Plus Sirup 100ml',
                'satuan' => 'Botol',
                'golongan_obat' => 'Bebas Terbatas',
                'harga_beli' => 19000,
                'harga_jual' => 25000,
                'stok_minimum' => 8,
                'lokasi_rak' => 'Rak D-01',
                'deskripsi' => 'Sirup batuk flu anak dan dewasa',
                'batches' => [
                    [
                        'nomor_batch' => 'BATCH-OBH-2026-01',
                        'tanggal_kedaluwarsa' => Carbon::now()->addMonths(10)->toDateString(),
                        'stok' => 15,
                        'harga_beli' => 19000,
                    ],
                ],
            ],
        ];

        foreach ($obatData as $o) {
            $batches = $o['batches'];
            unset($o['batches']);

            $totalStok = array_sum(array_column($batches, 'stok'));
            $o['total_stok'] = $totalStok;

            $obat = Obat::create($o);

            foreach ($batches as $b) {
                $b['obat_id'] = $obat->id;
                $batchObat = BatchObat::create($b);

                // Catat mutasi stok saldo awal
                MutasiStok::create([
                    'obat_id' => $obat->id,
                    'batch_obat_id' => $batchObat->id,
                    'user_id' => $pemilik->id,
                    'jenis_mutasi' => 'masuk',
                    'jumlah' => $b['stok'],
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $b['stok'],
                    'referensi_tipe' => 'manual',
                    'referensi_id' => null,
                    'keterangan' => 'Saldo awal persediaan sistem',
                ]);
            }
        }

        // 5. Activity Log Inisialisasi
        ActivityLog::create([
            'user_id' => $pemilik->id,
            'aktivitas' => 'Inisialisasi Sistem',
            'modul' => 'Sistem',
            'deskripsi' => 'Inisialisasi database dan master data awal Apotek Azka Jaya Farma',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'SystemSeeder/Laravel13',
        ]);
    }
}
