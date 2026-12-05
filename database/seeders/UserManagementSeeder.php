<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserManagementSeeder extends Seeder
{
    /**
     * Seed User Management tables: roles, permissions, permission_role, role_user, activity_logs.
     */
    public function run(): void
    {
        // ==========================================
        // 1. Seed Roles (Admin, manager, pharmacist, staff)
        // ==========================================
        $rolesData = [
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'System administrator with full system management permissions',
            ],
            [
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Store/Pharmacy manager managing inventory, reports, and staff',
            ],
            [
                'name' => 'Pharmacist',
                'slug' => 'pharmacist',
                'description' => 'Licensed pharmacist managing medicines, prescriptions, and dispensing',
            ],
            [
                'name' => 'Staff',
                'slug' => 'staff',
                'description' => 'General store or support staff assisting with day-to-day operations',
            ],
        ];

        $roles = [];
        foreach ($rolesData as $data) {
            // Find existing role strictly within 'web' guard to prevent multi-guard collisions
            $role = Role::where('guard_name', 'web')
                ->where(function ($q) use ($data) {
                    $q->where('name', $data['name'])
                        ->orWhere('name', strtolower($data['name']))
                        ->orWhere('slug', $data['slug']);
                })
                ->first();

            if ($role) {
                $role->update([
                    'slug' => $data['slug'],
                    'description' => $data['description'] ?? $role->description,
                ]);
            } else {
                $role = Role::create([
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'],
                    'guard_name' => 'web',
                ]);
            }

            $roles[$data['slug']] = $role;
        }

        // ==========================================
        // 2. Seed Permissions (Access permissions)
        // ==========================================
        $permissionsData = [
            // User Management
            ['name' => 'View Users', 'slug' => 'view-users', 'module' => 'users'],
            ['name' => 'Create Users', 'slug' => 'create-users', 'module' => 'users'],
            ['name' => 'Edit Users', 'slug' => 'edit-users', 'module' => 'users'],
            ['name' => 'Delete Users', 'slug' => 'delete-users', 'module' => 'users'],

            // Role Management
            ['name' => 'View Roles', 'slug' => 'view-roles', 'module' => 'roles'],
            ['name' => 'Manage Roles', 'slug' => 'manage-roles', 'module' => 'roles'],

            // Inventory & Medicine Management
            ['name' => 'View Inventory', 'slug' => 'view-inventory', 'module' => 'inventory'],
            ['name' => 'Manage Inventory', 'slug' => 'manage-inventory', 'module' => 'inventory'],
            ['name' => 'Manage Batches', 'slug' => 'manage-batches', 'module' => 'inventory'],
            ['name' => 'Manage Stock Transfers', 'slug' => 'manage-stock-transfers', 'module' => 'inventory'],
            ['name' => 'Manage Stock Adjustments', 'slug' => 'manage-stock-adjustments', 'module' => 'inventory'],
            ['name' => 'View Medicines', 'slug' => 'view-medicines', 'module' => 'medicines'],
            ['name' => 'Manage Medicines', 'slug' => 'manage-medicines', 'module' => 'medicines'],
            ['name' => 'Manage Categories', 'slug' => 'manage-categories', 'module' => 'medicines'],
            ['name' => 'Manage Brands', 'slug' => 'manage-brands', 'module' => 'medicines'],
            ['name' => 'Manage Manufacturers', 'slug' => 'manage-manufacturers', 'module' => 'medicines'],
            ['name' => 'Manage Tax Rates', 'slug' => 'manage-tax-rates', 'module' => 'medicines'],
            ['name' => 'Dispense Medicine', 'slug' => 'dispense-medicine', 'module' => 'pharmacy'],
            ['name' => 'Verify Prescriptions', 'slug' => 'verify-prescriptions', 'module' => 'pharmacy'],

            // Reports & Logs
            ['name' => 'View Reports', 'slug' => 'view-reports', 'module' => 'reports'],
            ['name' => 'View Activity Logs', 'slug' => 'view-activity-logs', 'module' => 'logs'],
        ];

        $permissions = [];
        foreach ($permissionsData as $perm) {
            // Find existing permission strictly within 'web' guard
            $permission = Permission::where('guard_name', 'web')
                ->where(function ($q) use ($perm) {
                    $q->where('name', $perm['name'])
                        ->orWhere('name', $perm['slug'])
                        ->orWhere('slug', $perm['slug']);
                })
                ->first();

            if ($permission) {
                $permission->update([
                    'slug' => $perm['slug'],
                    'module' => $perm['module'],
                    'description' => "Permission to {$perm['name']}",
                ]);
            } else {
                $permission = Permission::create([
                    'name' => $perm['name'],
                    'slug' => $perm['slug'],
                    'module' => $perm['module'],
                    'description' => "Permission to {$perm['name']}",
                    'guard_name' => 'web',
                ]);
            }

            $permissions[$perm['slug']] = $permission;
        }

        // ==========================================
        // 3. permission_role (Role permissions mapping)
        // ==========================================
        // Admin: all permissions
        $roles['admin']->permissions()->sync(collect($permissions)->pluck('id'));

        // Manager: inventory, view users, reports, medicines management
        $roles['manager']->permissions()->sync([
            $permissions['view-users']->id,
            $permissions['view-inventory']->id,
            $permissions['manage-inventory']->id,
            $permissions['manage-batches']->id,
            $permissions['manage-stock-transfers']->id,
            $permissions['manage-stock-adjustments']->id,
            $permissions['view-medicines']->id,
            $permissions['manage-medicines']->id,
            $permissions['manage-categories']->id,
            $permissions['manage-brands']->id,
            $permissions['manage-manufacturers']->id,
            $permissions['manage-tax-rates']->id,
            $permissions['view-reports']->id,
            $permissions['view-activity-logs']->id,
        ]);

        // Pharmacist: dispense medicine, verify prescriptions, view inventory, view & manage medicines & batches
        $roles['pharmacist']->permissions()->sync([
            $permissions['view-inventory']->id,
            $permissions['manage-batches']->id,
            $permissions['view-medicines']->id,
            $permissions['manage-medicines']->id,
            $permissions['dispense-medicine']->id,
            $permissions['verify-prescriptions']->id,
        ]);

        // Staff: view inventory & medicines
        $roles['staff']->permissions()->sync([
            $permissions['view-inventory']->id,
            $permissions['view-medicines']->id,
        ]);

        // ==========================================
        // 4. users & role_user (Seed System Users & User-Role Mapping)
        // ==========================================
        $usersData = [
            [
                'name' => 'Dr. Admin',
                'email' => 'admin@system.com',
                'role' => 'admin',
            ],
            [
                'name' => 'Pharmacy Manager',
                'email' => 'manager@system.com',
                'role' => 'manager',
            ],
            [
                'name' => 'Senior Pharmacist',
                'email' => 'pharmacist@system.com',
                'role' => 'pharmacist',
            ],
            [
                'name' => 'Pharmacy Staff',
                'email' => 'staff@system.com',
                'role' => 'staff',
            ],
        ];

        foreach ($usersData as $u) {
            $user = User::firstOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'tenant_id' => 1,
                    'password' => Hash::make('password123'),
                ]
            );

            // Ensure tenant_id is linked to tenant 1
            if (! $user->tenant_id) {
                $user->update(['tenant_id' => 1]);
            }

            // role_user mapping
            $user->roles()->syncWithoutDetaching([$roles[$u['role']]->id]);

            // ==========================================
            // 5. activity_logs (User activity history)
            // ==========================================
            ActivityLog::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'action' => 'user_initialized',
                ],
                [
                    'description' => "User account for [{$user->name}] was seeded and assigned role [{$roles[$u['role']]->name}]",
                    'subject_type' => User::class,
                    'subject_id' => $user->id,
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'SystemSeeder/1.0',
                    'properties' => ['role' => $u['role']],
                ]
            );
        }
    }
}
