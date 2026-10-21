<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::where('username', 'pemilik')->first();

        $response = $this->post('/login', [
            'login' => $user->username,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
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
}
