<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('POS Bengkel Motor');
    }

    public function test_login_screen_renders_password_toggle_button(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('id="togglePassword"', false);
        $response->assertSee('id="togglePasswordIcon"', false);
        $response->assertSee('bi-eye', false);
    }

    public function test_admin_can_authenticate_and_redirect_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@test.com',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_kasir_can_authenticate_and_redirect_to_kasir_dashboard(): void
    {
        $kasir = User::factory()->create([
            'email' => 'kasir@test.com',
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'kasir@test.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($kasir);
        $response->assertRedirect(route('kasir.dashboard'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'user@test.com',
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => 'user@test.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@test.com',
            'role' => 'kasir',
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'inactive@test.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
    }

    public function test_kasir_cannot_access_admin_dashboard(): void
    {
        $kasir = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $response = $this->actingAs($kasir)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Admin');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create([
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_login_always_redirects_directly_to_dashboard_ignoring_intended_url(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin2@test.com',
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Simulasikan pernah mengakses halaman kasir saat belum login (menyimpan url.intended)
        $this->get('/transactions/create')->assertRedirect('/login');

        $adminResponse = $this->post('/login', [
            'email' => 'admin2@test.com',
            'password' => 'password',
        ]);
        $adminResponse->assertRedirect(route('admin.dashboard'));

        $this->post('/logout');

        $kasir = User::factory()->create([
            'email' => 'kasir2@test.com',
            'role' => 'kasir',
            'is_active' => true,
        ]);

        // Simulasikan pernah mengakses halaman admin saat belum login (menyimpan url.intended)
        $this->get('/admin/reports')->assertRedirect('/login');

        $kasirResponse = $this->post('/login', [
            'email' => 'kasir2@test.com',
            'password' => 'password',
        ]);
        $kasirResponse->assertRedirect(route('kasir.dashboard'));
    }

    public function test_profile_page_renders_password_toggles_and_photo_upload(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('profile.edit'));

        $response->assertStatus(200);
        $response->assertSee('toggle-password-btn', false);
        $response->assertSee('name="foto"', false);
        // Pastikan Pengaturan di sidebar sudah dihapus
        $response->assertDontSee('Pengaturan</div>', false);
    }

    public function test_admin_and_kasir_can_upload_profile_photo(): void
    {
        Storage::fake('public');

        foreach (['admin', 'kasir'] as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            $file = UploadedFile::fake()->image("avatar_{$role}.jpg", 400, 400);

            $response = $this->actingAs($user)->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'foto' => $file,
            ]);

            $response->assertRedirect();
            $user->refresh();
            $this->assertNotNull($user->foto);
            Storage::disk('public')->assertExists($user->foto);
        }
    }
}

