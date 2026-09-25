<?php

namespace Tests\Feature\Auth;

use App\Models\Peserta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_admin_can_authenticate_using_the_universal_login(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'login_input' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($admin, 'web');
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_peserta_can_authenticate_using_the_universal_login(): void
    {
        $peserta = Peserta::create([
            'nama_lengkap' => 'Budi Santoso',
            'nomor_peserta' => 'PKL-2026-001',
            'email' => 'budi@example.com',
            'nomor_telepon' => '081234567890',
            'password' => Hash::make('rahasia123'),
        ]);

        $response = $this->post('/login', [
            'login_input' => 'PKL-2026-001',
            'password' => 'rahasia123',
        ]);

        $this->assertAuthenticatedAs($peserta, 'peserta');
        $response->assertRedirect(route('peserta.dashboard'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'login_input' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest('web');
        $this->assertGuest('peserta');
        $response->assertSessionHasErrors('login_input');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'web')->post('/logout');

        $this->assertGuest('web');
        $response->assertRedirect(route('login'));
    }
}
