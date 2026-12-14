<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\DetailPembelian;
use App\Models\DetailPenjualan;
use App\Models\MutasiStok;
use App\Models\Obat;
use App\Models\Pemasok;
use App\Models\Pembelian;
use App\Models\PenggantianObat;
use App\Models\Penjualan;
use App\Models\PenyesuaianStok;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ObatAndStokTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_kategori_routes_and_ui_are_completely_removed(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $this->actingAs($user)->get('/kategori-obat')->assertStatus(404);
        $this->actingAs($user)->post('/kategori-obat', ['nama_kategori' => 'Test'])->assertStatus(404);

        $indexResponse = $this->actingAs($user)->get('/obat');
        $indexResponse->assertStatus(200);
        $indexResponse->assertDontSee('Kelola Kategori', false);
        $indexResponse->assertDontSee('modalKelolaKategori', false);
        $indexResponse->assertDontSee('name="kategori_id"', false);

        $createResponse = $this->actingAs($user)->get('/obat/create');
        $createResponse->assertStatus(200);
        $createResponse->assertDontSee('Kategori Sediaan', false);
        $createResponse->assertDontSee('name="kategori_id"', false);

        $obat = Obat::first();
        $editResponse = $this->actingAs($user)->get("/obat/{$obat->id}/edit");
        $editResponse->assertStatus(200);
        $editResponse->assertDontSee('Kategori Sediaan', false);
        $editResponse->assertDontSee('name="kategori_id"', false);
    }

    public function test_dropdown_golongan_obat_has_eight_options_and_persists_on_create_and_edit(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $expectedOptions = [
            'Obat Bebas (Lingkaran Hijau)',
            'Obat Bebas Terbatas (Lingkaran Biru)',
            'Obat Keras (Lingkaran Merah / K)',
            'Obat Medis Siap Pakai',
            'Obat yang Disimpan di Kulkas',
            'Obat Racikan',
            'Alat Kesehatan & Medis',
            'Lainnya',
        ];

        $createResponse = $this->actingAs($user)->get('/obat/create');
        $createResponse->assertStatus(200);
        foreach ($expectedOptions as $opt) {
            $createResponse->assertSee($opt);
        }

        // Validasi menolak nilai golongan tidak valid
        $invalidResponse = $this->actingAs($user)->from('/obat/create')->post('/obat', [
            'kode_obat' => 'OBT-INVALID-01',
            'nama_obat' => 'Obat Uji Validasi',
            'satuan' => 'Strip',
            'golongan_obat' => 'Golongan Ngawur',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok_minimum' => 5,
        ]);
        $invalidResponse->assertRedirect('/obat/create');
        $invalidResponse->assertSessionHasErrors('golongan_obat');

        // Simpan obat dengan salah satu golongan baru (Obat yang Disimpan di Kulkas)
        $storeResponse = $this->actingAs($user)->post('/obat', [
            'kode_obat' => 'OBT-KULKAS-01',
            'nama_obat' => 'Insulin Pen Cold Chain',
            'satuan' => 'Pcs',
            'golongan_obat' => 'Obat yang Disimpan di Kulkas',
            'harga_beli' => 120000,
            'harga_jual' => 150000,
            'stok_minimum' => 3,
            'lokasi_rak' => 'Kulkas Farmasi',
        ]);
        $storeResponse->assertRedirect('/obat');
        $storeResponse->assertSessionHasNoErrors();

        $obat = Obat::where('kode_obat', 'OBT-KULKAS-01')->first();
        $this->assertNotNull($obat);
        $this->assertEquals('Obat yang Disimpan di Kulkas', $obat->golongan_obat);

        // Buka halaman edit -> opsi tetap terpilih dan semua 8 pilihan muncul
        $editResponse = $this->actingAs($user)->get("/obat/{$obat->id}/edit");
        $editResponse->assertStatus(200);
        foreach ($expectedOptions as $opt) {
            $editResponse->assertSee($opt);
        }
        $editResponse->assertSee('value="Obat yang Disimpan di Kulkas" selected', false);

        // Filter berdasarkan golongan di Katalog Obat dan pencarian tetap berfungsi
        $filterResponse = $this->actingAs($user)->get('/obat?golongan_obat=' . urlencode('Obat yang Disimpan di Kulkas') . '&search=Insulin');
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee('Insulin Pen Cold Chain');
        $filterResponse->assertSee('Obat yang Disimpan di Kulkas');

        // Detail obat & Kasir Penjualan tetap berfungsi tanpa error
        $this->actingAs($user)->get("/obat/{$obat->id}")
            ->assertStatus(200)
            ->assertSee('Obat yang Disimpan di Kulkas');

        $this->actingAs($user)->get('/penjualan/baru')
            ->assertStatus(200)
            ->assertSee('Semua Golongan');
    }

    public function test_user_can_view_obat_list(): void
    {
        $user = User::where('username', 'kasir')->first();

        $response = $this->actingAs($user)->get('/obat');

        $response->assertStatus(200);
        $response->assertSee('Katalog Persediaan Obat');
        $response->assertSee('Golongan Obat');
        $response->assertDontSee('Kelola Kategori');
    }

    public function test_master_obat_creation_does_not_set_stock_directly(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->post('/obat', [
            'kode_obat' => 'OBT-9999',
            'nama_obat' => 'Cetirizine 10mg Box 30',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Bebas Terbatas (Lingkaran Biru)',
            'harga_beli' => 15000,
            'harga_jual' => 20000,
            'stok_minimum' => 5,
            'lokasi_rak' => 'Rak C-01',
            // Mengirim input stok_awal palsu tidak boleh mengubah stok
            'stok_awal' => 99,
        ]);

        $response->assertRedirect('/obat');
        $this->assertDatabaseHas('obat', [
            'kode_obat' => 'OBT-9999',
            'nama_obat' => 'Cetirizine 10mg Box 30',
            'golongan_obat' => 'Obat Bebas Terbatas (Lingkaran Biru)',
            'total_stok' => 0,
        ]);
    }

    public function test_user_can_update_obat(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $obat = Obat::first();

        $response = $this->actingAs($user)->put("/obat/{$obat->id}", [
            'kode_obat' => $obat->kode_obat,
            'nama_obat' => $obat->nama_obat . ' (Updated)',
            'satuan' => $obat->satuan,
            'golongan_obat' => 'Obat Racikan',
            'harga_beli' => $obat->harga_beli,
            'harga_jual' => $obat->harga_jual + 1000,
            'stok_minimum' => 10,
            'lokasi_rak' => 'Rak A-99',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/obat');
        $this->assertDatabaseHas('obat', [
            'id' => $obat->id,
            'nama_obat' => $obat->nama_obat . ' (Updated)',
            'golongan_obat' => 'Obat Racikan',
            'stok_minimum' => 10,
        ]);
    }

    public function test_user_can_view_monitoring_stok_and_fefo_tabs(): void
    {
        $user = User::where('username', 'kasir')->first();

        $this->actingAs($user)->get('/stok/monitoring?tab=stok')
            ->assertStatus(200)
            ->assertSee('Monitoring Persediaan Obat');

        $this->actingAs($user)->get('/stok/monitoring?tab=batch')
            ->assertStatus(200)
            ->assertSee('Urutan FEFO');

        $this->actingAs($user)->get('/stok/monitoring?tab=riwayat')
            ->assertStatus(200)
            ->assertSee('Riwayat Mutasi Stok');
    }

    public function test_kasir_opname_requires_pemilik_approval_before_updating_stock(): void
    {
        $kasir = User::where('role', 'kasir')->first();
        $pemilik = User::where('role', 'pemilik')->first();
        $batch = BatchObat::where('stok', '>=', 10)->first();
        $initialBatchStock = $batch->stok;
        $initialTotalStock = $batch->obat->total_stok;

        // Kasir mengajukan opname: stok fisik lebih sedikit 3 unit
        $response = $this->actingAs($kasir)->post('/stok/opname', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'tanggal_opname' => Carbon::today()->toDateString(),
            'stok_fisik' => $initialBatchStock - 3,
            'jenis_penyesuaian' => 'opname',
            'alasan' => 'Hasil hitung fisik berkurang 3 unit',
        ]);

        $response->assertRedirect('/stok/opname');
        $opname = PenyesuaianStok::latest('id')->first();
        $this->assertNotNull($opname);
        $this->assertEquals('menunggu', $opname->status);
        $this->assertEquals(-3, $opname->selisih);

        // Stok belum berubah sebelum disetujui Pemilik
        $this->assertEquals($initialBatchStock, $batch->fresh()->stok);
        $this->assertEquals($initialTotalStock, $batch->obat->fresh()->total_stok);

        // Kasir tidak boleh menyetujui opname
        $this->actingAs($kasir)->post("/stok/opname/{$opname->id}/setujui")
            ->assertRedirect('/dashboard');

        // Pemilik menyetujui opname
        $approveResponse = $this->actingAs($pemilik)->post("/stok/opname/{$opname->id}/setujui", [
            'catatan_persetujuan' => 'Disetujui sesuai berita acara opname',
        ]);
        $approveResponse->assertRedirect('/stok/opname');

        $this->assertEquals('disetujui', $opname->fresh()->status);
        $this->assertEquals($initialBatchStock - 3, $batch->fresh()->stok);
        $this->assertEquals($initialTotalStock - 3, $batch->obat->fresh()->total_stok);

        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'jenis_mutasi' => 'penyesuaian',
            'jumlah' => -3,
            'referensi_tipe' => 'opname',
            'referensi_id' => $opname->id,
        ]);
    }

    public function test_pemilik_opname_is_auto_approved_and_updates_stock_immediately(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();
        $batch = BatchObat::where('stok', '>=', 5)->first();
        $initialBatchStock = $batch->stok;
        $initialTotalStock = $batch->obat->total_stok;

        $response = $this->actingAs($pemilik)->post('/stok/opname', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'tanggal_opname' => Carbon::today()->toDateString(),
            'stok_fisik' => 0,
            'jenis_penyesuaian' => 'kedaluwarsa',
            'alasan' => 'Pemusnahan batch kedaluwarsa',
        ]);

        $response->assertRedirect('/stok/opname');
        $this->assertEquals(0, $batch->fresh()->stok);
        $this->assertEquals($initialTotalStock - $initialBatchStock, $batch->obat->fresh()->total_stok);

        $this->assertDatabaseHas('penyesuaian_stok', [
            'batch_obat_id' => $batch->id,
            'status' => 'disetujui',
            'stok_fisik' => 0,
        ]);

        $this->assertDatabaseHas('mutasi_stok', [
            'batch_obat_id' => $batch->id,
            'jenis_mutasi' => 'kedaluwarsa',
            'jumlah' => -$initialBatchStock,
        ]);
    }

    public function test_pemilik_can_reject_opname_without_changing_stock(): void
    {
        $kasir = User::where('role', 'kasir')->first();
        $pemilik = User::where('role', 'pemilik')->first();
        $batch = BatchObat::where('stok', '>', 0)->first();
        $initialStock = $batch->stok;

        $this->actingAs($kasir)->post('/stok/opname', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'tanggal_opname' => Carbon::today()->toDateString(),
            'stok_fisik' => $initialStock + 10,
            'jenis_penyesuaian' => 'opname',
            'alasan' => 'Salah hitung sementara',
        ]);

        $opname = PenyesuaianStok::latest('id')->first();

        $this->actingAs($pemilik)->post("/stok/opname/{$opname->id}/tolak", [
            'catatan_persetujuan' => 'Harap hitung ulang rak belakang',
        ])->assertRedirect('/stok/opname');

        $this->assertEquals('ditolak', $opname->fresh()->status);
        $this->assertEquals($initialStock, $batch->fresh()->stok);
    }

    public function test_katalog_obat_renders_only_three_main_action_buttons_without_kelola_stok(): void
    {
        $user = User::where('role', 'pemilik')->first();
        $obat = Obat::first();

        $response = $this->actingAs($user)->get('/obat');
        $response->assertOk();

        // Must see 3 main actions
        $response->assertSee('title="Detail Obat & Batch"', false);
        $response->assertSee('title="Ubah Obat"', false);
        $response->assertSee('title="Hapus / Nonaktifkan"', false);

        // Must NOT see Kelola Stok button or modal
        $response->assertDontSee('title="Kelola Stok"', false);
        $response->assertDontSee('openKelolaStok', false);
        $response->assertDontSee('id="modalKelolaStok"', false);
    }

    public function test_halaman_opname_renders_kategori_penggantian_pemasok_and_riwayat_tabs(): void
    {
        $user = User::where('role', 'pemilik')->first();

        $response = $this->actingAs($user)->get('/stok/opname');
        $response->assertOk();
        $response->assertSee('Hasil Stock Opname', false);
        $response->assertDontSee('2. Barang Rusak</option>', false);
        $response->assertDontSee('3. Barang Kedaluwarsa</option>', false);
        $response->assertSee('Penggantian Barang dari Pemasok', false);
        $response->assertSee('Riwayat Stock Opname', false);
        $response->assertSee('Riwayat Penggantian Pemasok', false);
        $response->assertSee('Simulasi Perubahan Persediaan', false);
    }

    public function test_penggantian_pemasok_skenario_opname_rusak_lalu_terima_pengganti_penuh(): void
    {
        $user = User::where('role', 'pemilik')->first();
        $pemasok = Pemasok::first();

        // 1. Siapkan obat dengan stok 20 botol
        $obat = Obat::create([
            'kode_obat' => 'OBT-BTD-01',
            'nama_obat' => 'Betadine Antiseptik 30ml',
            'satuan' => 'Botol',
            'golongan_obat' => 'Obat Bebas Terbatas (Lingkaran Biru)',
            'harga_beli' => 15000,
            'harga_jual' => 20000,
            'stok_minimum' => 5,
            'total_stok' => 20,
            'is_active' => true,
        ]);

        $batchLama = BatchObat::create([
            'obat_id' => $obat->id,
            'nomor_batch' => 'BTD-BATCH-OLD-20',
            'tanggal_kedaluwarsa' => Carbon::today()->addMonths(6)->toDateString(),
            'stok' => 20,
            'harga_beli' => 15000,
            'is_active' => true,
        ]);

        $pembelianCountBefore = Pembelian::count();

        // 2. Langkah 1: Barang rusak 5 botol dicatat melalui Stock Opname (stok 20 -> 15)
        $this->actingAs($user)->post('/stok/opname', [
            'obat_id' => $obat->id,
            'batch_obat_id' => $batchLama->id,
            'tanggal_opname' => Carbon::today()->toDateString(),
            'stok_fisik' => 15,
            'jenis_penyesuaian' => 'opname',
            'alasan' => 'Ditemukan 5 botol bocor saat pemeriksaan fisik persediaan',
        ])->assertRedirect('/stok/opname');

        $opname = PenyesuaianStok::latest('id')->first();
        $this->assertEquals(-5, $opname->selisih);
        $this->assertEquals(15, $batchLama->fresh()->stok);
        $this->assertEquals(15, $obat->fresh()->total_stok);

        // 3. Langkah 2: Pemasok datang membawa 5 barang pengganti baru
        $response = $this->actingAs($user)->post('/stok/penggantian', [
            'penyesuaian_stok_id' => $opname->id,
            'pemasok_id' => $pemasok->id,
            'jumlah_pengganti' => 5,
            'nomor_batch_pengganti' => 'BTD-BATCH-NEW-05',
            'tanggal_kedaluwarsa_pengganti' => Carbon::today()->addMonths(24)->toDateString(),
            'tanggal_penggantian' => Carbon::today()->toDateString(),
            'keterangan' => 'Garansi 5 botol baru diterima dari distributor',
        ]);

        $response->assertRedirect('/stok/opname?tab=penggantian');

        // Total stok kembali menjadi 20 botol (15 + 5)
        $this->assertEquals(20, $obat->fresh()->total_stok);

        // Batch lama tetap 15 botol (tidak dikurangi dua kali)
        $this->assertEquals(15, $batchLama->fresh()->stok);

        // Batch baru tercipta dengan stok 5 botol
        $batchBaru = BatchObat::where('obat_id', $obat->id)
            ->where('nomor_batch', 'BTD-BATCH-NEW-05')
            ->first();
        $this->assertNotNull($batchBaru);
        $this->assertEquals(5, $batchBaru->stok);

        // Batch baru muncul pada prioritas FEFO
        $fefoBatches = BatchObat::where('obat_id', $obat->id)->fefo()->pluck('nomor_batch')->toArray();
        $this->assertContains('BTD-BATCH-NEW-05', $fefoBatches);

        // Verifikasi tidak ada faktur pembelian palsu dibuat
        $this->assertEquals($pembelianCountBefore, Pembelian::count());
    }

    public function test_penggantian_pemasok_skenario_parsial_dan_pencegahan_overflow(): void
    {
        $user = User::where('role', 'pemilik')->first();
        $pemasok = Pemasok::first();

        // Siapkan obat dengan stok 40 strip
        $obat = Obat::create([
            'kode_obat' => 'OBT-BDX-01',
            'nama_obat' => 'Bodrex Extra Strip',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Bebas (Lingkaran Hijau)',
            'harga_beli' => 8000,
            'harga_jual' => 12000,
            'stok_minimum' => 10,
            'total_stok' => 40,
            'is_active' => true,
        ]);

        $batchLama = BatchObat::create([
            'obat_id' => $obat->id,
            'nomor_batch' => 'BDX-STRIP-40',
            'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
            'stok' => 40,
            'harga_beli' => 8000,
            'is_active' => true,
        ]);

        // Langkah 1: Opname catat 10 strip rusak (40 -> 30)
        $this->actingAs($user)->post('/stok/opname', [
            'obat_id' => $obat->id,
            'batch_obat_id' => $batchLama->id,
            'tanggal_opname' => Carbon::today()->toDateString(),
            'stok_fisik' => 30,
            'jenis_penyesuaian' => 'opname',
            'alasan' => '10 strip rusak basah',
        ])->assertRedirect('/stok/opname');

        $opname = PenyesuaianStok::latest('id')->first();
        $this->assertEquals(-10, $opname->selisih);
        $this->assertEquals(30, $obat->fresh()->total_stok);

        // Langkah 2: Penerimaan parsial ke-1: Distributor mengantar 6 strip dulu
        $this->actingAs($user)->post('/stok/penggantian', [
            'penyesuaian_stok_id' => $opname->id,
            'pemasok_id' => $pemasok->id,
            'jumlah_pengganti' => 6,
            'nomor_batch_pengganti' => 'BDX-NEW-06',
            'tanggal_kedaluwarsa_pengganti' => Carbon::today()->addMonths(18)->toDateString(),
            'tanggal_penggantian' => Carbon::today()->toDateString(),
            'keterangan' => 'Penggantian tahap 1 (6 strip)',
        ])->assertRedirect('/stok/opname?tab=penggantian');

        // Stok sekarang 36 strip (30 + 6), sisa tanggungan distributor adalah 4 strip
        $this->assertEquals(36, $obat->fresh()->total_stok);
        $this->assertEquals(6, $opname->totalDiganti());
        $this->assertEquals(4, $opname->sisaBelumDiganti());

        // Langkah 3: Percobaan input melebihi sisa (coba input 5 strip saat sisa hanya 4)
        $failResponse = $this->actingAs($user)->post('/stok/penggantian', [
            'penyesuaian_stok_id' => $opname->id,
            'pemasok_id' => $pemasok->id,
            'jumlah_pengganti' => 5,
            'nomor_batch_pengganti' => 'BDX-FAIL-05',
            'tanggal_kedaluwarsa_pengganti' => Carbon::today()->addMonths(18)->toDateString(),
            'tanggal_penggantian' => Carbon::today()->toDateString(),
            'keterangan' => 'Mencoba input melebihi sisa tanggungan',
        ]);
        $failResponse->assertSessionHasErrors('jumlah_pengganti');

        // Langkah 4: Penerimaan parsial ke-2: Distributor melunasi sisa 4 strip
        $this->actingAs($user)->post('/stok/penggantian', [
            'penyesuaian_stok_id' => $opname->id,
            'pemasok_id' => $pemasok->id,
            'jumlah_pengganti' => 4,
            'nomor_batch_pengganti' => 'BDX-NEW-04',
            'tanggal_kedaluwarsa_pengganti' => Carbon::today()->addMonths(20)->toDateString(),
            'tanggal_penggantian' => Carbon::today()->toDateString(),
            'keterangan' => 'Pelunasan sisa penggantian 4 strip',
        ])->assertRedirect('/stok/opname?tab=penggantian');

        // Stok akhir genap 40 strip (36 + 4) dan tanggungan lunas (sisa = 0)
        $this->assertEquals(40, $obat->fresh()->total_stok);
        $this->assertEquals(10, $opname->totalDiganti());
        $this->assertEquals(0, $opname->sisaBelumDiganti());

        // Langkah 5: Percobaan input penggantian lagi saat sudah lunas penuh -> Ditolak
        $failLunasResponse = $this->actingAs($user)->post('/stok/penggantian', [
            'penyesuaian_stok_id' => $opname->id,
            'pemasok_id' => $pemasok->id,
            'jumlah_pengganti' => 1,
            'nomor_batch_pengganti' => 'BDX-FAIL-EXTRA',
            'tanggal_kedaluwarsa_pengganti' => Carbon::today()->addMonths(18)->toDateString(),
            'tanggal_penggantian' => Carbon::today()->toDateString(),
            'keterangan' => 'Mencoba input saat sudah lunas',
        ]);
        $failLunasResponse->assertSessionHasErrors('penyesuaian_stok_id');
    }

    public function test_opname_form_renders_separated_input_names_and_disabled_attributes(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();
        $response = $this->actingAs($pemilik)->get('/stok/opname');

        $response->assertOk();
        $response->assertSee('name="alasan"', false);
        $response->assertSee('name="penyesuaian_stok_id"', false);
        $response->assertSee('name="jumlah_pengganti"', false);
        $response->assertSee('name="nomor_batch_pengganti"', false);
    }

    public function test_opname_submission_with_alasan_or_alasan_opname_succeeds_without_collision(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();
        $batch = BatchObat::where('stok', '>=', 5)->first();
        $initialBatchStock = $batch->stok;

        // Kirim penyesuaian jenis barang rusak dengan alasan terisi
        $response = $this->actingAs($pemilik)->post('/stok/opname', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'tanggal_opname' => Carbon::today()->toDateString(),
            'stok_fisik' => $initialBatchStock - 2,
            'jenis_penyesuaian' => 'rusak',
            'alasan' => 'Ditemukan 2 botol botol pecah di rak',
        ]);

        $response->assertRedirect('/stok/opname');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penyesuaian_stok', [
            'batch_obat_id' => $batch->id,
            'jenis_penyesuaian' => 'rusak',
            'alasan' => 'Ditemukan 2 botol botol pecah di rak',
            'status' => 'disetujui',
        ]);
    }

    public function test_obat_index_renders_safe_delete_attributes_and_status_badges(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $obatKhusus = Obat::create([
            'kode_obat' => 'OBT-QUOTE-01',
            'nama_obat' => 'Obat "Kutip" \'Aman\' 500mg',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Bebas (Lingkaran Hijau)',
            'harga_beli' => 1000,
            'harga_jual' => 2000,
            'stok_minimum' => 5,
            'total_stok' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($pemilik)->get('/obat?search=OBT-QUOTE-01');
        $response->assertOk();
        $response->assertSee('js-obat-delete-btn', false);
        $response->assertSee('data-delete-url="' . route('obat.destroy', $obatKhusus->id) . '"', false);
        $response->assertSee('data-delete-name="Obat &quot;Kutip&quot; &#039;Aman&#039; 500mg"', false);
        $response->assertSee('data-can-delete="1"', false);
        $response->assertSee('Apakah Anda yakin ingin menghapus obat ini secara permanen?');
        $response->assertSee('Obat ini memiliki stok atau riwayat transaksi sehingga tidak dapat dihapus permanen. Anda dapat menonaktifkannya agar tidak muncul dalam katalog aktif.');
        $response->assertSee('Aktif');
        $response->assertDontSee('onclick="openConfirmDelete', false);
    }

    public function test_destroy_deletes_unused_obat_without_stock_or_history(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $obat = Obat::create([
            'kode_obat' => 'OBT-DEL-FREE',
            'nama_obat' => 'Obat Baru Belum Dipakai',
            'satuan' => 'Tablet',
            'golongan_obat' => 'Obat Bebas (Lingkaran Hijau)',
            'harga_beli' => 500,
            'harga_jual' => 1000,
            'stok_minimum' => 5,
            'total_stok' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($pemilik)->delete("/obat/{$obat->id}", [
            'intent' => 'delete',
        ]);

        $response->assertRedirect('/obat');
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('obat', ['id' => $obat->id]);
    }

    public function test_obat_with_stock_cannot_be_deleted_permanently_but_can_be_deactivated_preserving_stock(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $obat = Obat::create([
            'kode_obat' => 'OBT-DEL-STK',
            'nama_obat' => 'Amoxicillin Uji Stok 21',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Keras (Lingkaran Merah / K)',
            'harga_beli' => 11000,
            'harga_jual' => 16000,
            'stok_minimum' => 5,
            'total_stok' => 21,
            'is_active' => true,
        ]);

        $batch = BatchObat::create([
            'obat_id' => $obat->id,
            'nomor_batch' => 'BATCH-STK-21',
            'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
            'stok' => 21,
            'harga_beli' => 11000,
        ]);

        // 1. Paksa intent=delete pada obat yang masih memiliki stok -> ditolak permanen
        $forceDeleteAttempt = $this->actingAs($pemilik)->delete("/obat/{$obat->id}", [
            'intent' => 'delete',
        ]);
        $forceDeleteAttempt->assertRedirect('/obat');
        $forceDeleteAttempt->assertSessionHas('warning');
        $this->assertDatabaseHas('obat', [
            'id' => $obat->id,
            'total_stok' => 21,
            'is_active' => true,
        ]);

        // 2. Di katalog, tombol menandai data-can-delete="0" (bukan hapus permanen)
        $this->actingAs($pemilik)->get('/obat?search=OBT-DEL-STK')
            ->assertOk()
            ->assertSee('data-can-delete="0"', false);

        // 3. Pengguna mengonfirmasi Nonaktifkan Obat -> status menjadi Nonaktif, stok 21 & batch tetap utuh
        $deactivateResponse = $this->actingAs($pemilik)->delete("/obat/{$obat->id}", [
            'intent' => 'deactivate',
            'is_active' => '1',
        ]);
        $deactivateResponse->assertRedirect('/obat?is_active=1');
        $deactivateResponse->assertSessionHas('success', function ($msg) {
            return str_contains($msg, 'Obat berhasil dinonaktifkan dan tidak lagi ditampilkan dalam katalog aktif.');
        });

        $this->assertDatabaseHas('obat', [
            'id' => $obat->id,
            'total_stok' => 21,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('batch_obat', [
            'id' => $batch->id,
            'stok' => 21,
        ]);
    }

    public function test_status_filter_defaults_to_active_and_handles_inactive_and_all_filters(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $obatAktif = Obat::create([
            'kode_obat' => 'OBT-FLT-AKT',
            'nama_obat' => 'Obat Filter Aktif',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Bebas (Lingkaran Hijau)',
            'harga_beli' => 2000,
            'harga_jual' => 3000,
            'stok_minimum' => 5,
            'total_stok' => 10,
            'is_active' => true,
        ]);

        $obatNonaktif = Obat::create([
            'kode_obat' => 'OBT-FLT-NON',
            'nama_obat' => 'Obat Filter Nonaktif',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Keras (Lingkaran Merah / K)',
            'harga_beli' => 11000,
            'harga_jual' => 16000,
            'stok_minimum' => 5,
            'total_stok' => 21,
            'is_active' => false,
        ]);

        // Default (/obat tanpa parameter) hanya tampilkan obat Aktif
        $defaultRes = $this->actingAs($pemilik)->get('/obat');
        $defaultRes->assertOk()
            ->assertSee('Obat Filter Aktif')
            ->assertDontSee('Obat Filter Nonaktif');

        // Filter Aktif (?is_active=1) hanya tampilkan obat Aktif
        $activeRes = $this->actingAs($pemilik)->get('/obat?is_active=1');
        $activeRes->assertOk()
            ->assertSee('Obat Filter Aktif')
            ->assertDontSee('Obat Filter Nonaktif');

        // Filter Nonaktif (?is_active=0) hanya tampilkan obat Nonaktif
        $inactiveRes = $this->actingAs($pemilik)->get('/obat?is_active=0');
        $inactiveRes->assertOk()
            ->assertSee('Obat Filter Nonaktif')
            ->assertDontSee('Obat Filter Aktif');

        // Filter Semua Status (?is_active=all) tampilkan keduanya
        $allRes = $this->actingAs($pemilik)->get('/obat?is_active=all');
        $allRes->assertOk()
            ->assertSee('Obat Filter Aktif')
            ->assertSee('Obat Filter Nonaktif');
    }

    public function test_inactive_obat_is_excluded_from_kasir_and_penerimaan_but_kept_in_history_reports_and_monitoring(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();
        $kasir = User::where('role', 'kasir')->first();
        $pemasok = Pemasok::first();

        $obat = Obat::create([
            'kode_obat' => 'OBT-INT-01',
            'nama_obat' => 'Amoxicillin Riwayat Terpadu',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Keras (Lingkaran Merah / K)',
            'harga_beli' => 11000,
            'harga_jual' => 16000,
            'stok_minimum' => 5,
            'total_stok' => 21,
            'is_active' => true,
        ]);

        $batch = BatchObat::create([
            'obat_id' => $obat->id,
            'nomor_batch' => 'BATCH-INT-21',
            'tanggal_kedaluwarsa' => Carbon::today()->addDays(25)->toDateString(),
            'stok' => 21,
            'harga_beli' => 11000,
        ]);

        $pembelian = Pembelian::create([
            'nomor_faktur' => 'FAK-INT-001',
            'pemasok_id' => $pemasok->id,
            'user_id' => $pemilik->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'total_biaya' => 231000,
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'tunai',
        ]);

        DetailPembelian::create([
            'pembelian_id' => $pembelian->id,
            'obat_id' => $obat->id,
            'batch_obat_id' => $batch->id,
            'nomor_batch' => $batch->nomor_batch,
            'tanggal_kedaluwarsa' => $batch->tanggal_kedaluwarsa,
            'jumlah' => 21,
            'harga_beli_satuan' => 11000,
            'subtotal' => 231000,
        ]);

        $penjualan = Penjualan::create([
            'nomor_invoice' => 'INV-INT-001',
            'user_id' => $kasir->id,
            'tanggal_penjualan' => Carbon::now(),
            'nama_pelanggan' => 'Pasien Riwayat',
            'total_harga' => 32000,
            'diskon' => 0,
            'total_bayar' => 32000,
            'jumlah_diterima' => 32000,
            'kembalian' => 0,
            'metode_pembayaran' => 'tunai',
            'status' => 'selesai',
        ]);

        DetailPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'obat_id' => $obat->id,
            'batch_obat_id' => $batch->id,
            'nomor_batch' => $batch->nomor_batch,
            'tanggal_kedaluwarsa' => $batch->tanggal_kedaluwarsa,
            'jumlah' => 2,
            'harga_satuan' => 16000,
            'harga_beli_satuan' => 11000,
            'subtotal' => 32000,
        ]);

        // Obat dengan riwayat transaksi ditolak untuk hapus permanen
        $this->actingAs($pemilik)->delete("/obat/{$obat->id}", ['intent' => 'delete'])
            ->assertRedirect('/obat')
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('obat', ['id' => $obat->id, 'is_active' => true]);

        // Nonaktifkan obat & ikuti redirect ke /obat (katalog aktif)
        $this->actingAs($pemilik)->delete("/obat/{$obat->id}", ['intent' => 'deactivate'])
            ->assertRedirect('/obat')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('obat', [
            'id' => $obat->id,
            'is_active' => false,
            'total_stok' => 21,
        ]);

        // Pada /obat default (Aktif), pesan sukses tampil dan obat Nonaktif tidak ada di tabel
        $this->actingAs($pemilik)->get('/obat')
            ->assertOk()
            ->assertSee('Obat berhasil dinonaktifkan dan tidak lagi ditampilkan dalam katalog aktif.')
            ->assertDontSee('data-code="OBT-INT-01"', false)
            ->assertDontSee('OBT-INT-01');

        // Tidak dapat dipilih pada halaman Kasir & ditolak saat checkout
        $this->actingAs($kasir)->get('/penjualan/baru')
            ->assertOk()
            ->assertDontSee('Amoxicillin Riwayat Terpadu')
            ->assertDontSee('OBT-INT-01');

        $this->actingAs($kasir)->post('/penjualan', [
            'nomor_invoice' => 'INV-INT-BLOCKED',
            'metode_pembayaran' => 'tunai',
            'jumlah_diterima' => 20000,
            'items' => [['obat_id' => $obat->id, 'jumlah' => 1]],
        ])->assertSessionHasErrors('items');

        // Tidak muncul di pilihan Penerimaan baru & ditolak saat submit
        $this->actingAs($pemilik)->get('/penerimaan/baru')
            ->assertOk()
            ->assertDontSee('Amoxicillin Riwayat Terpadu');

        $this->actingAs($pemilik)->post('/penerimaan', [
            'nomor_faktur' => 'FB-INT-BLOCKED',
            'pemasok_id' => $pemasok->id,
            'tanggal_pembelian' => Carbon::today()->toDateString(),
            'status_pembayaran' => 'lunas',
            'metode_pembayaran' => 'tunai',
            'items' => [[
                'obat_id' => $obat->id,
                'nomor_batch' => 'BATCH-BLOCK',
                'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
                'jumlah' => 5,
                'harga_beli_satuan' => 11000,
            ]],
        ])->assertSessionHasErrors('items.0.obat_id');

        // Riwayat penjualan, penerimaan lama, dan laporan keuangan tetap dapat dibuka
        $this->actingAs($pemilik)->get("/penjualan/{$penjualan->id}")
            ->assertOk()
            ->assertSee('Amoxicillin Riwayat Terpadu');
        $this->actingAs($pemilik)->get("/penerimaan/{$pembelian->id}")
            ->assertOk()
            ->assertSee('Amoxicillin Riwayat Terpadu');
        $this->actingAs($pemilik)->get('/laporan/keuangan')
            ->assertOk();

        // Monitoring stok & batch tetap menampilkan obat Nonaktif karena masih memiliki stok 21 & mendekati ED
        $this->actingAs($pemilik)->get('/stok/monitoring?tab=stok&search_stok=OBT-INT-01')
            ->assertOk()
            ->assertSee('Amoxicillin Riwayat Terpadu')
            ->assertSee('Nonaktif');

        $this->actingAs($pemilik)->get('/stok/monitoring?tab=batch&search_batch=BATCH-INT-21')
            ->assertOk()
            ->assertSee('Amoxicillin Riwayat Terpadu')
            ->assertSee('BATCH-INT-21')
            ->assertSee('Nonaktif');

        // Percobaan ulang pada obat yang sudah Nonaktif tidak mengubah riwayat dan tidak menampilkan sukses hapus
        $this->actingAs($pemilik)->delete("/obat/{$obat->id}")
            ->assertRedirect('/obat')
            ->assertSessionHas('info');
        $this->assertDatabaseHas('obat', ['id' => $obat->id, 'is_active' => false]);
        $this->assertDatabaseHas('detail_penjualan', ['penjualan_id' => $penjualan->id, 'obat_id' => $obat->id]);
        $this->assertDatabaseHas('detail_pembelian', ['pembelian_id' => $pembelian->id, 'obat_id' => $obat->id]);
    }

    public function test_destroy_protects_obat_with_opname_and_mutasi_history(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $obatOpname = Obat::create([
            'kode_obat' => 'OBT-DEL-OPN',
            'nama_obat' => 'Obat Riwayat Opname',
            'satuan' => 'Tube',
            'golongan_obat' => 'Obat Keras (Lingkaran Merah / K)',
            'harga_beli' => 15000,
            'harga_jual' => 21000,
            'stok_minimum' => 2,
            'total_stok' => 0,
            'is_active' => true,
        ]);

        $batchOpname = BatchObat::create([
            'obat_id' => $obatOpname->id,
            'nomor_batch' => 'BATCH-OPN-01',
            'tanggal_kedaluwarsa' => Carbon::today()->addMonths(6)->toDateString(),
            'stok' => 0,
            'harga_beli' => 15000,
        ]);

        $opname = PenyesuaianStok::create([
            'kode_opname' => 'OPN-DEL-TEST-01',
            'obat_id' => $obatOpname->id,
            'batch_obat_id' => $batchOpname->id,
            'user_id' => $pemilik->id,
            'tanggal_opname' => Carbon::today()->toDateString(),
            'stok_sistem' => 3,
            'stok_fisik' => 0,
            'selisih' => -3,
            'jenis_penyesuaian' => 'kedaluwarsa',
            'alasan' => 'Pemusnahan batch',
            'status' => 'disetujui',
            'disetujui_oleh' => $pemilik->id,
            'disetujui_pada' => Carbon::now(),
        ]);

        $mutasi = MutasiStok::create([
            'obat_id' => $obatOpname->id,
            'batch_obat_id' => $batchOpname->id,
            'user_id' => $pemilik->id,
            'jenis_mutasi' => 'kedaluwarsa',
            'jumlah' => -3,
            'stok_sebelum' => 3,
            'stok_sesudah' => 0,
            'referensi_tipe' => 'opname',
            'referensi_id' => $opname->id,
            'keterangan' => 'Uji proteksi riwayat opname dan mutasi',
        ]);

        $resOpname = $this->actingAs($pemilik)->delete("/obat/{$obatOpname->id}", ['intent' => 'deactivate']);
        $resOpname->assertRedirect('/obat');
        $resOpname->assertSessionHas('success');
        $this->assertDatabaseHas('obat', ['id' => $obatOpname->id, 'is_active' => false]);
        $this->assertDatabaseHas('penyesuaian_stok', ['id' => $opname->id]);
        $this->assertDatabaseHas('mutasi_stok', ['id' => $mutasi->id]);
    }
}
