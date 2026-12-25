<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // Pengujian 1: Halaman login dapat dibuka
    public function test_halaman_login_dapat_dibuka(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertViewIs('pembeli.login');
    }

    // Pengujian 2: Pembeli berhasil login
    public function test_pembeli_dapat_login(): void
    {
        $user = User::factory()->create([
            'role' => 'pembeli',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('pembeli'));
        $this->assertAuthenticatedAs($user);
    }

    // Pengujian 3: Petani berhasil login
    public function test_petani_dapat_login(): void
    {
        $user = User::factory()->create([
            'role' => 'petani',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('petani.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    // Pengujian 4: Admin berhasil login
    public function test_admin_dapat_login(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($user);
    }

    // Pengujian 5: Kurir berhasil login
    public function test_kurir_dapat_login(): void
    {
        $user = User::factory()->create([
            'role' => 'kurir',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('kurir.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    // Pengujian 6: Login ditolak jika password salah
    public function test_login_ditolak_jika_password_salah(): void
    {
        $user = User::factory()->create([
            'role' => 'pembeli',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'passwordsalah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    // Pengujian 7: Pengguna berhasil logout
    public function test_pengguna_dapat_logout(): void
    {
        $user = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $response = $this->actingAs($user)
            ->post('/logout');

        $response->assertRedirect(route('beranda'));
        $this->assertGuest();
    }
}
