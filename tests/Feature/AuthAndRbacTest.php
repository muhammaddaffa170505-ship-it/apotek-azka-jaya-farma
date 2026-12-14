<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login_when_accessing_dashboard(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_login_page_hides_demo_accounts_and_renders_about_section(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            // 1. Bagian Akun Pengujian Sistem sudah dihapus
            ->assertDontSee('Akun Pengujian Sistem')
            ->assertDontSee('azka-quick-demo-box', false)
            ->assertDontSee('isiKredensial', false)
            ->assertDontSee('password123', false)
            // 2. Struktur login utama dipertahankan
            ->assertSee('Rawat Lebih Baik.')
            ->assertSee('Kelola Lebih Cerdas.')
            ->assertSee('Masuk ke Akun Anda')
            ->assertSee('Ingat Saya')
            ->assertSee('Lupa Kata Sandi?')
            // 3. Bagian About, Informasi Aplikasi, Tim Pengembang, dan Copyright tampil
            ->assertSee('Tentang Apotek Azka Jaya Farma')
            ->assertSee('Sistem Manajemen Apotek Azka Jaya Farma')
            ->assertSee('Sistem Informasi Manajemen Apotek')
            ->assertSee('Tim Pengembang')
            ->assertSee('images/tim-pengembang.jpg', false)
            ->assertSee('images/tim-pengembang-2.jpg', false)
            ->assertSee('Tim Pengembang Sistem Informasi Manajemen Apotek Azka Jaya Farma')
            ->assertSee('Anggota Tim Pengembang')
            ->assertSee('Rajib Hakim')
            ->assertSee('Project Manager')
            ->assertSee('Aisyah Tul Akbar')
            ->assertSee('System Analyst')
            ->assertSee('Zaqqi Aulia Kenza')
            ->assertSee('Solution/Design Lead')
            ->assertSee('Muhammad Daffa')
            ->assertSee('Development Lead')
            ->assertSee('Tila Sri Wahyuni')
            ->assertSee('Business/Requirements Lead')
            ->assertSee('Tintia Dea Zammiati')
            ->assertSee('QA/Documentation Lead')
            ->assertSee('Hak Cipta Dilindungi.')
            ->assertSee('Dikembangkan sebagai bagian dari pengembangan Sistem Informasi Manajemen Apotek Azka Jaya Farma.');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $pemilik = User::where('username', 'pemilik')->first();
        $kasir = User::where('username', 'kasir')->first();

        $responsePemilik = $this->post('/login', [
            'login' => $pemilik->username,
            'password' => 'password123',
        ]);

        $responsePemilik->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($pemilik);

        $this->post('/logout');

        $responseKasir = $this->post('/login', [
            'login' => $kasir->username,
            'password' => 'password123',
        ]);

        $responseKasir->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($kasir);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $response = $this->from('/login')->post('/login', [
            'login' => 'pemilik',
            'password' => 'wrongpassword',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_kasir_cannot_access_user_management(): void
    {
        $kasir = User::where('role', 'kasir')->first();

        $response = $this->actingAs($kasir)->get('/pengguna');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('error');
    }

    public function test_pemilik_can_access_user_management(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $response = $this->actingAs($pemilik)->get('/pengguna');

        $response->assertStatus(200);
        $response->assertSee('Manajemen Pengguna');
    }

    public function test_pemilik_can_create_new_user(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $response = $this->actingAs($pemilik)->post('/pengguna', [
            'name' => 'Staf Baru Apotek',
            'username' => 'staf_baru',
            'email' => 'staf_baru@azka.com',
            'password' => 'password123',
            'role' => 'kasir',
            'phone' => '081299998888',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/pengguna');
        $this->assertDatabaseHas('users', [
            'username' => 'staf_baru',
            'email' => 'staf_baru@azka.com',
            'role' => 'kasir',
        ]);
    }

    public function test_pemilik_cannot_deactivate_own_account(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $response = $this->actingAs($pemilik)->put("/pengguna/{$pemilik->id}", [
            'name' => $pemilik->name,
            'username' => $pemilik->username,
            'email' => $pemilik->email,
            'role' => 'kasir', // Mencoba ubah role sendiri
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals('pemilik', $pemilik->fresh()->role);
    }

    public function test_user_can_logout(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_profile_dropdown_excludes_dashboard_and_buka_kasir_while_preserving_identity_and_sidebar(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $response = $this->actingAs($pemilik)->get('/obat');
        $response->assertOk();

        // Sidebar tetap memiliki menu Dashboard dan Kasir Penjualan
        $response->assertSee('<span>Dashboard</span>', false);
        $response->assertSee('<span>Kasir Penjualan</span>', false);

        // Dropdown profil kanan atas tidak lagi memuat Dashboard dan Buka Kasir
        $html = $response->getContent();
        $dropdownPos = strpos($html, 'azka-dropdown-menu');
        $this->assertNotFalse($dropdownPos);
        $dropdownEnd = strpos($html, '</ul>', $dropdownPos);
        $dropdownHtml = substr($html, $dropdownPos, $dropdownEnd - $dropdownPos);

        $this->assertStringContainsString($pemilik->name, $dropdownHtml);
        $this->assertStringContainsString($pemilik->email, $dropdownHtml);
        $this->assertStringContainsString('Pemilik', $dropdownHtml);
        $this->assertStringContainsString('Keluar (Logout)', $dropdownHtml);
        $this->assertStringNotContainsString('Dashboard', $dropdownHtml);
        $this->assertStringNotContainsString('Buka Kasir', $dropdownHtml);
    }
}
