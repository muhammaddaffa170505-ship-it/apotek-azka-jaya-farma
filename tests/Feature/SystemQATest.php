<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\KategoriObat;
use App\Models\Obat;
use App\Models\TransaksiKeuangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemQATest extends TestCase
{
    use RefreshDatabase;

    protected User $pemilik;
    protected User $kasir;
    protected KategoriObat $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pemilik = User::factory()->create([
            'role' => 'pemilik',
            'is_active' => true,
        ]);

        $this->kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $this->kategori = KategoriObat::create([
            'nama_kategori' => 'Analgesik QA',
            'deskripsi' => 'Kategori untuk testing QA',
        ]);
    }

    public function test_inactive_user_is_prevented_from_accessing_system(): void
    {
        $inactiveKasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => false,
        ]);

        $response = $this->actingAs($inactiveKasir)->get('/dashboard');
        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_fefo_multi_batch_exhaustion_in_single_pos_transaction(): void
    {
        $obat = Obat::create([
            'kode_obat' => 'OBT-QA-01',
            'kategori_id' => $this->kategori->id,
            'nama_obat' => 'Paracetamol QA',
            'satuan' => 'Strip',
            'golongan_obat' => 'Bebas',
            'harga_beli' => 5000,
            'harga_jual' => 8000,
            'stok_minimum' => 5,
            'total_stok' => 15,
        ]);

        // Batch 1: Expire earlier (10 days), stock 5
        $batch1 = BatchObat::create([
            'obat_id' => $obat->id,
            'nomor_batch' => 'BATCH-QA-EARLY',
            'tanggal_kedaluwarsa' => Carbon::now()->addDays(10)->toDateString(),
            'stok' => 5,
            'harga_beli' => 5000,
        ]);

        // Batch 2: Expire later (60 days), stock 10
        $batch2 = BatchObat::create([
            'obat_id' => $obat->id,
            'nomor_batch' => 'BATCH-QA-LATER',
            'tanggal_kedaluwarsa' => Carbon::now()->addDays(60)->toDateString(),
            'stok' => 10,
            'harga_beli' => 5000,
        ]);

        // Pembelian 8 strip: harus menguras 5 strip dari batch 1, dan 3 strip dari batch 2
        $response = $this->actingAs($this->kasir)->post('/penjualan', [
            'nomor_invoice' => 'INV-QA-FEFO-001',
            'nama_pelanggan' => 'Pasien QA FEFO',
            'metode_pembayaran' => 'tunai',
            'diskon' => 0,
            'jumlah_diterima' => 70000,
            'items' => [
                [
                    'obat_id' => $obat->id,
                    'batch_obat_id' => 'auto',
                    'jumlah' => 8,
                    'harga_satuan' => 8000,
                ]
            ]
        ]);

        $response->assertRedirect();
        
        // Assert batch 1 is completely exhausted to 0
        $this->assertDatabaseHas('batch_obat', [
            'id' => $batch1->id,
            'stok' => 0,
        ]);

        // Assert batch 2 has 7 remaining (10 - 3)
        $this->assertDatabaseHas('batch_obat', [
            'id' => $batch2->id,
            'stok' => 7,
        ]);

        // Assert total_stok obat is 7 (15 - 8)
        $this->assertDatabaseHas('obat', [
            'id' => $obat->id,
            'total_stok' => 7,
        ]);

        // Assert 2 detail_penjualan rows were created (1 per batch)
        $this->assertDatabaseCount('detail_penjualan', 2);
    }

    public function test_dashboard_metrics_render_properly(): void
    {
        $response = $this->actingAs($this->pemilik)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Apotek Azka Jaya Farma', false);
        $response->assertSee('Total Jenis Obat');
        $response->assertSee('Stok Menipis');
        $response->assertSee('Mendekati ED (≤90 Hari)');
        $response->assertSee('Distributor Pemasok');
    }
}
