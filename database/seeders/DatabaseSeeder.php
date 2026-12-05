<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password123'),
            ]
        );

        $this->call([
            RoleAndPermissionSeeder::class,
            AdminSeeder::class,
            TenantSeeder::class,
            UserManagementSeeder::class,
            PharmaProductManagementSeeder::class,
            PharmaInventoryManagementSeeder::class,
            PharmaPurchaseManagementSeeder::class,
            PharmaSalesManagementSeeder::class,
        ]);
    }
}
