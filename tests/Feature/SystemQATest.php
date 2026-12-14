<?php

namespace Tests\Feature;

use App\Models\BatchObat;
use App\Models\Obat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemQATest extends TestCase
{
    use RefreshDatabase;

    protected User $pemilik;
    protected User $kasir;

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
            'nama_obat' => 'Paracetamol QA',
            'satuan' => 'Strip',
            'golongan_obat' => 'Obat Bebas (Lingkaran Hijau)',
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
                    'jumlah' => 8,
                ]
            ]
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('batch_obat', [
            'id' => $batch1->id,
            'stok' => 0,
        ]);

        $this->assertDatabaseHas('batch_obat', [
            'id' => $batch2->id,
            'stok' => 7,
        ]);

        $this->assertDatabaseHas('obat', [
            'id' => $obat->id,
            'total_stok' => 7,
        ]);

        $this->assertDatabaseCount('detail_penjualan', 2);
    }

    public function test_dashboard_metrics_and_role_visibility_render_properly(): void
    {
        $pemilikRes = $this->actingAs($this->pemilik)->get('/dashboard');
        $pemilikRes->assertStatus(200);
        $pemilikRes->assertSee('Jumlah Jenis Obat');
        $pemilikRes->assertSee('Total Persediaan Obat');
        $pemilikRes->assertSee('Stok Menipis');
        $pemilikRes->assertSee('Mendekati ED');
        $pemilikRes->assertSee('Ringkasan Penerimaan Obat');
        $pemilikRes->assertSee('Ringkasan Penjualan');
        $pemilikRes->assertSee('Ringkasan Keuangan');

        $kasirRes = $this->actingAs($this->kasir)->get('/dashboard');
        $kasirRes->assertStatus(200);
        $kasirRes->assertSee('Ringkasan Penerimaan Obat');
        $kasirRes->assertSee('Ringkasan Penjualan');
        $kasirRes->assertDontSee('Ringkasan Keuangan');

        // Verifikasi banner Selamat Datang tidak memuat tombol Buka Kasir & Terima Obat, namun tetap memuat nama, deskripsi, dan tanggal
        $html = $pemilikRes->getContent();
        $bannerStart = strpos($html, 'azka-banner-clean');
        $this->assertNotFalse($bannerStart);
        $bannerEnd = strpos($html, '<!-- 2. KARTU STATISTIK', $bannerStart);
        $bannerHtml = substr($html, $bannerStart, $bannerEnd - $bannerStart);

        $this->assertStringContainsString('Selamat Datang, ' . $this->pemilik->name, $bannerHtml);
        $this->assertStringContainsString('azka-banner-date-badge', $bannerHtml);
        $this->assertStringNotContainsString('Buka Kasir', $bannerHtml);
        $this->assertStringNotContainsString('Terima Obat', $bannerHtml);
    }
}
