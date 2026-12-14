<?php

namespace Tests\Feature;

use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_obsolete_reports_and_manual_cash_routes_are_removed(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $this->actingAs($pemilik)->get('/laporan/penjualan')->assertStatus(404);
        $this->actingAs($pemilik)->get('/laporan/persediaan')->assertStatus(404);
        $this->actingAs($pemilik)->get('/keuangan')->assertStatus(404);
        $this->actingAs($pemilik)->get('/stok/masuk')->assertStatus(404);
        $this->actingAs($pemilik)->get('/stok/keluar')->assertStatus(404);
    }

    public function test_kasir_cannot_access_laporan_keuangan(): void
    {
        $kasir = User::where('role', 'kasir')->first();

        $this->actingAs($kasir)->get('/laporan/keuangan')
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->actingAs($kasir)->get('/laporan/keuangan/cetak')
            ->assertRedirect('/dashboard');

        $this->actingAs($kasir)->get('/laporan/keuangan/export')
            ->assertRedirect('/dashboard');
    }

    public function test_pemilik_can_access_laporan_keuangan_cetak_and_export(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $response = $this->actingAs($pemilik)->get('/laporan/keuangan?dari_tanggal=' . now()->subDays(10)->toDateString() . '&sampai_tanggal=' . now()->toDateString());
        $response->assertStatus(200);
        $response->assertSee('Total Nilai Penjualan');
        $response->assertSee('Total Nilai Pembelian');
        $response->assertSee('Selisih Penjualan dan Pembelian');
        $response->assertDontSee('LABA BERSIH USAHA');

        $this->actingAs($pemilik)->get('/laporan/keuangan/cetak')
            ->assertStatus(200)
            ->assertSee('Laporan Keuangan');

        $exportResponse = $this->actingAs($pemilik)->get('/laporan/keuangan/export');
        $exportResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('Content-Type'));
    }

    public function test_laporan_keuangan_calculates_from_actual_sales_and_purchases_excluding_cancelled_sales(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();
        $dari = now()->subDays(7)->toDateString();
        $sampai = now()->toDateString();

        // Tambahkan transaksi penjualan yang dibatalkan -> tidak boleh ikut terhitung
        Penjualan::create([
            'nomor_invoice' => 'INV-BATAL-999',
            'user_id' => $pemilik->id,
            'tanggal_penjualan' => now(),
            'nama_pelanggan' => 'Batal',
            'total_harga' => 999000,
            'diskon' => 0,
            'total_bayar' => 999000,
            'jumlah_diterima' => 999000,
            'kembalian' => 0,
            'metode_pembayaran' => 'tunai',
            'status' => 'dibatalkan',
        ]);

        $expectedPenjualan = (float) Penjualan::where('status', 'selesai')
            ->whereDate('tanggal_penjualan', '>=', $dari)
            ->whereDate('tanggal_penjualan', '<=', $sampai)
            ->sum('total_bayar');

        $expectedPembelian = (float) Pembelian::whereDate('tanggal_pembelian', '>=', $dari)
            ->whereDate('tanggal_pembelian', '<=', $sampai)
            ->sum('total_biaya');

        $response = $this->actingAs($pemilik)->get("/laporan/keuangan?dari_tanggal={$dari}&sampai_tanggal={$sampai}");
        $response->assertStatus(200);
        $response->assertViewHas('totalPenjualan', $expectedPenjualan);
        $response->assertViewHas('totalPembelian', $expectedPembelian);
        $response->assertViewHas('selisih', $expectedPenjualan - $expectedPembelian);
    }
}
