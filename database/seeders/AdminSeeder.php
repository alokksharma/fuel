<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = Admin::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password123'),
                'role' => 'Super Admin',
                'status' => 'active',
            ]
        );

        // Ensure Super Admin role exists for admin guard
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'admin-api']);
        $admin->assignRole($role);
    }
}
