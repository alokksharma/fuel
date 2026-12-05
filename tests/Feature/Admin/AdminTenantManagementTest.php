<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTenantManagementTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Platform Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'Super Admin',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_list_and_filter_tenants(): void
    {
        Tenant::create([
            'name' => 'Alpha Pharma',
            'slug' => 'alpha-pharma',
            'plan' => 'pro',
            'status' => 'active',
        ]);
        Tenant::create([
            'name' => 'Beta Medical',
            'slug' => 'beta-medical',
            'plan' => 'free_trial',
            'status' => 'suspended',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get('/admin/tenants?search=Alpha')
            ->assertOk();

        $this->actingAs($this->admin, 'admin')
            ->get('/admin/tenants?status=suspended')
            ->assertOk();
    }

    public function test_admin_can_create_tenant_with_initial_user_and_role(): void
    {
        $role = Role::create([
            'name' => 'Admin',
            'slug' => 'admin',
            'guard_name' => 'web',
        ]);

        $response = $this->actingAs($this->admin, 'admin')->post('/admin/tenants', [
            'name' => 'Nova Pharmacy',
            'domain' => 'nova.localhost',
            'email' => 'contact@nova.test',
            'phone' => '9876543210',
            'drug_license_no' => 'DL-20B-999',
            'plan' => 'pro',
            'status' => 'active',
            'user_name' => 'Nova Owner',
            'user_email' => 'owner@nova.test',
            'user_password' => 'password123',
            'user_role_id' => $role->id,
        ]);

        $tenant = Tenant::where('slug', 'nova-pharmacy')->firstOrFail();
        $response->assertRedirect("/admin/tenants/{$tenant->id}");

        $user = User::where('email', 'owner@nova.test')->firstOrFail();
        $this->assertEquals($tenant->id, $user->tenant_id);
        $this->assertTrue($user->hasRole('Admin'));
    }

    public function test_admin_can_update_tenant_details_and_status(): void
    {
        $tenant = Tenant::create([
            'name' => 'Original Tenant',
            'slug' => 'original-tenant',
            'plan' => 'free_trial',
            'status' => 'active',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->put("/admin/tenants/{$tenant->id}", [
                'name' => 'Updated Tenant',
                'slug' => 'updated-tenant',
                'domain' => 'updated.localhost',
                'plan' => 'enterprise',
                'status' => 'active',
            ])
            ->assertRedirect("/admin/tenants/{$tenant->id}");

        $tenant->refresh();
        $this->assertEquals('Updated Tenant', $tenant->name);
        $this->assertEquals('enterprise', $tenant->plan);

        $this->actingAs($this->admin, 'admin')
            ->patch("/admin/tenants/{$tenant->id}/status", [
                'status' => 'suspended',
            ])
            ->assertRedirect();

        $this->assertEquals('suspended', $tenant->fresh()->status);
    }

    public function test_admin_can_add_user_to_tenant_and_sync_roles(): void
    {
        $tenant = Tenant::create([
            'name' => 'Care Pharmacy',
            'slug' => 'care-pharmacy',
            'plan' => 'starter',
            'status' => 'active',
        ]);

        $managerRole = Role::create([
            'name' => 'Manager',
            'slug' => 'manager',
            'guard_name' => 'web',
        ]);

        $pharmacistRole = Role::create([
            'name' => 'Pharmacist',
            'slug' => 'pharmacist',
            'guard_name' => 'web',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post("/admin/tenants/{$tenant->id}/users", [
                'name' => 'Care Staff',
                'email' => 'staff@care.test',
                'password' => 'password123',
                'roles' => [$managerRole->id],
            ])
            ->assertRedirect();

        $user = User::where('email', 'staff@care.test')->firstOrFail();
        $this->assertTrue($user->hasRole('Manager'));

        $this->actingAs($this->admin, 'admin')
            ->put("/admin/tenants/{$tenant->id}/users/{$user->id}/roles", [
                'roles' => [$pharmacistRole->id],
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertFalse($user->hasRole('Manager'));
        $this->assertTrue($user->hasRole('Pharmacist'));
    }

    public function test_admin_can_delete_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'Temp Tenant',
            'slug' => 'temp-tenant',
            'plan' => 'free_trial',
            'status' => 'inactive',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->delete("/admin/tenants/{$tenant->id}")
            ->assertRedirect('/admin/tenants');

        $this->assertDatabaseMissing('tenants', ['id' => $tenant->id]);
    }
}
