<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantSeeder extends Seeder
{
    /**
     * Run the database seeds to demonstrate multi-tenancy.
     */
    public function run(): void
    {
        $tenantManager = app(TenantManager::class);

        // ==========================================
        // 1. Tenant A: Apex Healthcare & Pharmacy
        // ==========================================
        $tenantA = Tenant::firstOrCreate(
            ['domain' => 'alpha.localhost'],
            [
                'slug' => 'apex-pharma',
                'name' => 'Apex Healthcare & Pharmacy',
                'status' => 'active',
            ]
        );

        $userA = User::firstOrCreate(
            ['email' => 'alpha.admin@example.com'],
            [
                'tenant_id' => $tenantA->id,
                'name' => 'Alpha Admin',
                'password' => Hash::make('password123'),
            ]
        );

        // Seed products for Tenant A
        $tenantManager->setTenant($tenantA);
        Product::firstOrCreate(
            ['sku' => 'ALP-FORKLIFT', 'tenant_id' => $tenantA->id],
            [
                'name' => 'Heavy Duty Forklift 3T',
                'price' => 15500.00,
                'stock' => 4,
                'description' => 'Industrial diesel forklift for warehouse operations',
                'status' => 'active',
            ]
        );
        Product::firstOrCreate(
            ['sku' => 'ALP-PALLET', 'tenant_id' => $tenantA->id],
            [
                'name' => 'Wooden Euro Pallet 1200x800',
                'price' => 25.00,
                'stock' => 250,
                'description' => 'Standard heat-treated wooden logistics pallet',
                'status' => 'active',
            ]
        );

        // ==========================================
        // 2. Tenant B: Beta Retail
        // ==========================================
        $tenantB = Tenant::firstOrCreate(
            ['slug' => 'beta'],
            [
                'name' => 'Beta Retail',
                'domain' => 'beta.localhost',
                'status' => 'active',
            ]
        );

        $userB = User::firstOrCreate(
            ['email' => 'beta.admin@example.com'],
            [
                'tenant_id' => $tenantB->id,
                'name' => 'Beta Store Manager',
                'password' => Hash::make('password123'),
            ]
        );

        // Seed products for Tenant B
        $tenantManager->setTenant($tenantB);
        Product::firstOrCreate(
            ['sku' => 'BET-HEADPHONE', 'tenant_id' => $tenantB->id],
            [
                'name' => 'Wireless ANC Headphones',
                'price' => 199.99,
                'stock' => 50,
                'description' => 'Premium noise cancelling wireless over-ear headphones',
                'status' => 'active',
            ]
        );
        Product::firstOrCreate(
            ['sku' => 'BET-WATCH', 'tenant_id' => $tenantB->id],
            [
                'name' => 'Smart Fitness Watch V2',
                'price' => 129.50,
                'stock' => 85,
                'description' => 'OLED heart rate & fitness tracking smartwatch',
                'status' => 'active',
            ]
        );

        // Clear tenant context after seeding
        $tenantManager->clear();
    }
}
