<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Define permissions
        $permissions = [
            // Roles management
            'view-roles',
            'create-roles',
            'edit-roles',
            'delete-roles',

            // Users management
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',

            // Products management
            'view-products',
            'create-products',
            'edit-products',
            'delete-products',
        ];

        $guards = ['api', 'web'];

        foreach ($guards as $guard) {
            // Create permissions for each guard
            foreach ($permissions as $permission) {
                $p = Permission::firstOrCreate([
                    'name' => $permission,
                    'guard_name' => $guard,
                ]);
                if (empty($p->slug)) {
                    $p->update(['slug' => $permission]);
                }
            }

            // 1. Super Admin Role
            $superAdmin = Role::firstOrCreate([
                'name' => 'Super Admin',
                'guard_name' => $guard,
            ]);
            if ($guard === 'web' && empty($superAdmin->slug)) {
                $superAdmin->update(['slug' => 'super-admin']);
            }
            $superAdmin->syncPermissions(Permission::where('guard_name', $guard)->get());

            // 2. Admin Role
            $admin = Role::firstOrCreate([
                'name' => 'Admin',
                'guard_name' => $guard,
            ]);
            if ($guard === 'web' && empty($admin->slug)) {
                $admin->update(['slug' => 'admin']);
            }
            $admin->syncPermissions([
                'view-roles',
                'view-users',
                'create-users',
                'edit-users',
                'view-products',
                'create-products',
                'edit-products',
                'delete-products',
            ]);

            // 3. Manager Role
            $manager = Role::firstOrCreate([
                'name' => 'Manager',
                'guard_name' => $guard,
            ]);
            if ($guard === 'web' && empty($manager->slug)) {
                $manager->update(['slug' => 'manager']);
            }
            $manager->syncPermissions([
                'view-users',
                'view-products',
                'create-products',
                'edit-products',
            ]);

            // 4. User Role
            $userRole = Role::firstOrCreate([
                'name' => 'User',
                'guard_name' => $guard,
            ]);
            if ($guard === 'web' && empty($userRole->slug)) {
                $userRole->update(['slug' => 'user']);
            }
            $userRole->syncPermissions([
                'view-products',
            ]);
        }

        // If any user exists, assign Super Admin to the first user
        $firstUser = User::first();
        if ($firstUser) {
            $firstUser->assignRole('Super Admin');
        }
    }
}
