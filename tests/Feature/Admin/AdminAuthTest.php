<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_admin_login_when_visiting_admin_routes(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/tenants')->assertRedirect('/admin/login');
        $this->get('/admin/roles')->assertRedirect('/admin/login');
        $this->get('/admin/permissions')->assertRedirect('/admin/login');
    }

    public function test_regular_web_users_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/admin/dashboard')
            ->assertRedirect('/admin/login');
    }

    public function test_admin_login_screen_can_be_rendered(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_active_admin_can_authenticate_and_access_dashboard(): void
    {
        $admin = Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'Super Admin',
            'status' => 'active',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($admin, 'admin');
        $response->assertRedirect('/admin/dashboard');

        $this->actingAs($admin, 'admin')
            ->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_inactive_admin_cannot_authenticate(): void
    {
        Admin::create([
            'name' => 'Suspended Admin',
            'email' => 'suspended@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'suspended',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'suspended@example.com',
            'password' => 'password123',
        ]);

        $this->assertGuest('admin');
        $response->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_authenticate_with_invalid_password(): void
    {
        Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'Super Admin',
            'status' => 'active',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest('admin');
        $response->assertSessionHasErrors('email');
    }

    public function test_authenticated_admin_can_logout(): void
    {
        $admin = Admin::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'Super Admin',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin, 'admin')->post('/admin/logout');

        $this->assertGuest('admin');
        $response->assertRedirect('/admin/login');
    }
}
