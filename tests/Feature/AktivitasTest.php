<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AktivitasTest extends TestCase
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

        ActivityLog::create([
            'user_id' => $this->pemilik->id,
            'aktivitas' => 'Login Pemilik',
            'modul' => 'Auth',
            'deskripsi' => 'Pengguna pemilik berhasil masuk',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit/Test',
        ]);

        ActivityLog::create([
            'user_id' => $this->kasir->id,
            'aktivitas' => 'Penjualan Obat',
            'modul' => 'Penjualan',
            'deskripsi' => 'Transaksi POS #PJ-TEST-01',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit/Test',
        ]);
    }

    public function test_kasir_cannot_access_riwayat_aktivitas(): void
    {
        $response = $this->actingAs($this->kasir)->get('/aktivitas');
        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');

        $jsonResponse = $this->actingAs($this->kasir)->getJson('/aktivitas');
        $jsonResponse->assertStatus(403);
    }

    public function test_pemilik_can_access_riwayat_aktivitas(): void
    {
        $response = $this->actingAs($this->pemilik)->get('/aktivitas');
        $response->assertStatus(200);
        $response->assertSee('Audit Trail &amp; Aktivitas Sistem', false);
        $response->assertSee('Login Pemilik');
        $response->assertSee('Penjualan Obat');
    }

    public function test_pemilik_can_filter_aktivitas_by_modul(): void
    {
        $response = $this->actingAs($this->pemilik)->get('/aktivitas?modul=Penjualan');
        $response->assertStatus(200);
        $response->assertSee('Penjualan Obat');
        $response->assertDontSee('Login Pemilik');
    }

    public function test_pemilik_can_search_aktivitas_by_keyword(): void
    {
        $response = $this->actingAs($this->pemilik)->get('/aktivitas?q=PJ-TEST-01');
        $response->assertStatus(200);
        $response->assertSee('Penjualan Obat');
        $response->assertDontSee('Login Pemilik');
    }
}
