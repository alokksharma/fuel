<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Role as AppRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminRoleAndPermissionTest extends TestCase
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

    public function test_admin_can_crud_permissions(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/permissions')
            ->assertOk();

        $this->actingAs($this->admin, 'admin')
            ->post('/admin/permissions', [
                'name' => 'manage-tenants',
                'module' => 'tenants',
                'guard_name' => 'web',
                'description' => 'Create and manage tenants',
            ])
            ->assertRedirect('/admin/permissions');

        $permission = Permission::where('name', 'manage-tenants')
            ->where('guard_name', 'web')
            ->firstOrFail();

        $this->actingAs($this->admin, 'admin')
            ->put("/admin/permissions/{$permission->id}", [
                'name' => 'manage-all-tenants',
                'module' => 'tenants',
                'guard_name' => 'web',
                'description' => 'Updated description',
            ])
            ->assertRedirect('/admin/permissions');

        $this->assertEquals('manage-all-tenants', $permission->fresh()->name);

        $this->actingAs($this->admin, 'admin')
            ->delete("/admin/permissions/{$permission->id}")
            ->assertRedirect('/admin/permissions');

        $this->assertDatabaseMissing('permissions', ['id' => $permission->id]);
    }

    public function test_admin_can_create_and_update_roles_with_permissions_synced_across_pivots(): void
    {
        $permView = Permission::create([
            'name' => 'view-inventory',
            'slug' => 'view-inventory',
            'module' => 'inventory',
            'guard_name' => 'web',
        ]);

        $permEdit = Permission::create([
            'name' => 'edit-inventory',
            'slug' => 'edit-inventory',
            'module' => 'inventory',
            'guard_name' => 'web',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post('/admin/roles', [
                'name' => 'Auditor',
                'guard_name' => 'web',
                'description' => 'Audits inventory records',
                'permissions' => [$permView->id],
            ])
            ->assertRedirect('/admin/roles');

        $role = Role::where('name', 'Auditor')->where('guard_name', 'web')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('view-inventory'));
        $this->assertTrue(AppRole::findOrFail($role->id)->permissions->contains('id', $permView->id));

        $this->actingAs($this->admin, 'admin')
            ->put("/admin/roles/{$role->id}", [
                'name' => 'Senior Auditor',
                'description' => 'Updated',
                'permissions' => [$permView->id, $permEdit->id],
            ])
            ->assertRedirect('/admin/roles');

        $role->refresh();
        $this->assertEquals('Senior Auditor', $role->name);
        $this->assertTrue($role->hasPermissionTo('edit-inventory'));
        $this->assertCount(2, AppRole::findOrFail($role->id)->permissions);

        $this->actingAs($this->admin, 'admin')
            ->delete("/admin/roles/{$role->id}")
            ->assertRedirect('/admin/roles');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_super_admin_role_cannot_be_renamed_or_deleted(): void
    {
        $superAdmin = Role::create([
            'name' => 'Super Admin',
            'slug' => 'super-admin',
            'guard_name' => 'web',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->put("/admin/roles/{$superAdmin->id}", [
                'name' => 'Renamed Admin',
                'permissions' => [],
            ])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->admin, 'admin')
            ->delete("/admin/roles/{$superAdmin->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $superAdmin->id, 'name' => 'Super Admin']);
    }

    public function test_roles_with_same_name_are_allowed_across_different_guards(): void
    {
        Role::create([
            'name' => 'Operator',
            'slug' => 'operator',
            'guard_name' => 'web',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->post('/admin/roles', [
                'name' => 'Operator',
                'guard_name' => 'api',
                'permissions' => [],
            ])
            ->assertRedirect('/admin/roles');

        $this->assertDatabaseCount('roles', 2);
    }
}
