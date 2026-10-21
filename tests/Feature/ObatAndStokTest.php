<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\KategoriObat;
use App\Models\MutasiStok;
use App\Models\Obat;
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

    public function test_user_can_view_kategori_list(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->get('/kategori-obat');

        $response->assertStatus(200);
        $response->assertSee('Data Kategori Obat');
    }

    public function test_user_can_create_kategori(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->post('/kategori-obat', [
            'nama_kategori' => 'Suplemen Kesehatan',
            'deskripsi' => 'Multivitamin dan suplemen daya tahan tubuh',
        ]);

        $response->assertRedirect('/kategori-obat');
        $this->assertDatabaseHas('kategori_obat', [
            'nama_kategori' => 'Suplemen Kesehatan',
        ]);
    }

    public function test_user_cannot_delete_kategori_with_existing_obats(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $kategoriWithObat = KategoriObat::has('obats')->first();

        $response = $this->actingAs($user)->delete("/kategori-obat/{$kategoriWithObat->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('kategori_obat', ['id' => $kategoriWithObat->id]);
    }

    public function test_user_can_view_obat_list(): void
    {
        $user = User::where('username', 'kasir')->first();

        $response = $this->actingAs($user)->get('/obat');

        $response->assertStatus(200);
        $response->assertSee('Katalog Persediaan Obat');
    }

    public function test_user_can_create_new_obat_with_initial_batch(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $kategori = KategoriObat::first();

        $response = $this->actingAs($user)->post('/obat', [
            'kode_obat' => 'OBT-9999',
            'kategori_id' => $kategori->id,
            'nama_obat' => 'Cetirizine 10mg Box 30',
            'satuan' => 'Strip',
            'golongan_obat' => 'Bebas Terbatas',
            'harga_beli' => 15000,
            'harga_jual' => 20000,
            'stok_minimum' => 5,
            'lokasi_rak' => 'Rak C-01',
            'nomor_batch' => 'CTZ-2026-01',
            'tanggal_kedaluwarsa' => Carbon::today()->addMonths(12)->toDateString(),
            'stok_awal' => 50,
        ]);

        $response->assertRedirect('/obat');
        $this->assertDatabaseHas('obat', [
            'kode_obat' => 'OBT-9999',
            'nama_obat' => 'Cetirizine 10mg Box 30',
            'total_stok' => 50,
        ]);

        $this->assertDatabaseHas('batch_obat', [
            'nomor_batch' => 'CTZ-2026-01',
            'stok' => 50,
        ]);

        $this->assertDatabaseHas('mutasi_stok', [
            'jenis_mutasi' => 'masuk',
            'jumlah' => 50,
        ]);
    }

    public function test_user_can_update_obat(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $obat = Obat::first();

        $response = $this->actingAs($user)->put("/obat/{$obat->id}", [
            'kode_obat' => $obat->kode_obat,
            'kategori_id' => $obat->kategori_id,
            'nama_obat' => $obat->nama_obat . ' (Updated)',
            'satuan' => $obat->satuan,
            'golongan_obat' => $obat->golongan_obat,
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
            'stok_minimum' => 10,
        ]);
    }

    public function test_user_can_view_obat_detail_and_fefo_batches(): void
    {
        $user = User::where('username', 'kasir')->first();
        $obat = Obat::has('batches')->first();

        $response = $this->actingAs($user)->get("/obat/{$obat->id}");

        $response->assertStatus(200);
        $response->assertSee($obat->nama_obat);
        $response->assertSee('Daftar Batch');
    }

    public function test_user_can_add_manual_stok_masuk_to_existing_batch(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $batch = BatchObat::first();
        $initialBatchStock = $batch->stok;
        $initialTotalStock = $batch->obat->total_stok;

        $response = $this->actingAs($user)->post('/stok/masuk', [
            'obat_id' => $batch->obat_id,
            'batch_tipe' => 'existing',
            'batch_obat_id' => $batch->id,
            'jumlah' => 25,
            'keterangan' => 'Penyesuaian stok opname fisik triwulan',
        ]);

        $response->assertRedirect('/stok/riwayat?obat_id=' . $batch->obat_id);
        $this->assertEquals($initialBatchStock + 25, $batch->fresh()->stok);
        $this->assertEquals($initialTotalStock + 25, $batch->obat->fresh()->total_stok);

        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'jenis_mutasi' => 'masuk',
            'jumlah' => 25,
        ]);
    }

    public function test_user_can_add_manual_stok_masuk_with_new_batch(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $obat = Obat::first();
        $initialTotalStock = $obat->total_stok;

        $response = $this->actingAs($user)->post('/stok/masuk', [
            'obat_id' => $obat->id,
            'batch_tipe' => 'new',
            'nomor_batch' => 'NEW-BATCH-2026',
            'tanggal_kedaluwarsa' => Carbon::today()->addMonths(18)->toDateString(),
            'jumlah' => 30,
            'keterangan' => 'Penerimaan batch baru bonus pabrik',
        ]);

        $response->assertRedirect('/stok/riwayat?obat_id=' . $obat->id);
        $this->assertEquals($initialTotalStock + 30, $obat->fresh()->total_stok);
        $this->assertDatabaseHas('batch_obat', [
            'obat_id' => $obat->id,
            'nomor_batch' => 'NEW-BATCH-2026',
            'stok' => 30,
        ]);
    }

    public function test_user_can_reduce_stok_keluar_with_valid_quantity(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $batch = BatchObat::where('stok', '>=', 10)->first();
        $initialBatchStock = $batch->stok;
        $initialTotalStock = $batch->obat->total_stok;

        $response = $this->actingAs($user)->post('/stok/keluar', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'jenis_mutasi' => 'rusak',
            'jumlah' => 5,
            'keterangan' => 'Botol kemasan pecah saat pembersihan rak',
        ]);

        $response->assertRedirect('/stok/riwayat?obat_id=' . $batch->obat_id);
        $this->assertEquals($initialBatchStock - 5, $batch->fresh()->stok);
        $this->assertEquals($initialTotalStock - 5, $batch->obat->fresh()->total_stok);

        $this->assertDatabaseHas('mutasi_stok', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'jenis_mutasi' => 'rusak',
            'jumlah' => -5,
        ]);
    }

    public function test_user_cannot_reduce_stok_keluar_exceeding_batch_stock(): void
    {
        $user = User::where('username', 'pemilik')->first();
        $batch = BatchObat::first();
        $excessiveAmount = $batch->stok + 100;

        $response = $this->actingAs($user)->from('/stok/keluar')->post('/stok/keluar', [
            'obat_id' => $batch->obat_id,
            'batch_obat_id' => $batch->id,
            'jenis_mutasi' => 'kedaluwarsa',
            'jumlah' => $excessiveAmount,
            'keterangan' => 'Mencoba mengeluarkan stok melebihi saldo batch',
        ]);

        $response->assertRedirect('/stok/keluar');
        $response->assertSessionHas('error');
        // Stok tidak berubah
        $this->assertNotEquals($batch->fresh()->stok, -100);
    }

    public function test_user_can_view_riwayat_kartu_stok(): void
    {
        $user = User::where('username', 'kasir')->first();

        $response = $this->actingAs($user)->get('/stok/riwayat');

        $response->assertStatus(200);
        $response->assertSee('Buku Kartu Stok');
    }

    public function test_user_can_view_monitoring_expired_fefo(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->get('/stok/monitoring-expired');

        $response->assertStatus(200);
        $response->assertSee('Sistem Pengawasan Tanggal Kedaluwarsa (FEFO)');
        $response->assertSee('Sudah Kedaluwarsa');
    }
}
