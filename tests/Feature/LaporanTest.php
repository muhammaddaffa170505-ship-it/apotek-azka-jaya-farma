<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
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

    public function test_kasir_can_access_laporan_penjualan(): void
    {
        $kasir = User::where('role', 'kasir')->first();

        $response = $this->actingAs($kasir)->get('/laporan/penjualan');

        $response->assertStatus(200);
        $response->assertSee('Laporan Rekapitulasi Penjualan');
    }

    public function test_kasir_can_access_laporan_penjualan_cetak(): void
    {
        $kasir = User::where('role', 'kasir')->first();

        $response = $this->actingAs($kasir)->get('/laporan/penjualan/cetak');

        $response->assertStatus(200);
        $response->assertSee('Laporan Rekapitulasi Penjualan');
    }

    public function test_kasir_can_access_laporan_persediaan(): void
    {
        $kasir = User::where('role', 'kasir')->first();

        $response = $this->actingAs($kasir)->get('/laporan/persediaan');

        $response->assertStatus(200);
        $response->assertSee('Laporan Persediaan & Nilai Aset Obat', false);
    }

    public function test_kasir_can_access_laporan_persediaan_cetak(): void
    {
        $kasir = User::where('role', 'kasir')->first();

        $response = $this->actingAs($kasir)->get('/laporan/persediaan/cetak');

        $response->assertStatus(200);
        $response->assertSee('Laporan Rekapitulasi Persediaan Obat');
    }

    public function test_kasir_cannot_access_laporan_keuangan(): void
    {
        $kasir = User::where('role', 'kasir')->first();

        $response = $this->actingAs($kasir)->get('/laporan/keuangan');

        // Dicegah oleh RoleMiddleware role:pemilik
        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
    }

    public function test_pemilik_can_access_laporan_keuangan(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $response = $this->actingAs($pemilik)->get('/laporan/keuangan');

        $response->assertStatus(200);
        $response->assertSee('Laporan Laba Rugi');
        $response->assertSee('PENDAPATAN USAHA');
        $response->assertSee('HARGA POKOK PENJUALAN');
    }

    public function test_pemilik_can_access_laporan_keuangan_cetak(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $response = $this->actingAs($pemilik)->get('/laporan/keuangan/cetak');

        $response->assertStatus(200);
        $response->assertSee('Laporan Laba Rugi');
    }
}
