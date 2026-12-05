<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to ensure exact columns for Customer Management:
     * - customers (customer_code, customer_type, company_name, drug_license_number, credit_limit, credit_days, opening_balance, state_code, status)
     * - customer_addresses (tenant_id, customer_id, address_type, address, state_code, pincode)
     * - customer_contacts (id, customer_id, name, phone, email, designation)
     */
    public function up(): void
    {
        // 1. Ensure `customers` table has all exact fields
        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                if (! Schema::hasColumn('customers', 'customer_code')) {
                    $table->string('customer_code', 50)->nullable()->after('tenant_id');
                }
                if (! Schema::hasColumn('customers', 'customer_type')) {
                    $table->enum('customer_type', [
                        'Retailer',
                        'Distributor',
                        'Hospital',
                        'Clinic',
                        'Pharmacy',
                        'Institutional buyer',
                    ])->default('Retailer')->after('customer_code');
                }
                if (! Schema::hasColumn('customers', 'company_name')) {
                    $table->string('company_name')->nullable()->after('name');
                }
                if (! Schema::hasColumn('customers', 'drug_license_number')) {
                    $table->string('drug_license_number', 100)->nullable()->after('gstin');
                }
                if (! Schema::hasColumn('customers', 'credit_days')) {
                    $table->integer('credit_days')->default(30)->after('credit_limit');
                }
                if (! Schema::hasColumn('customers', 'opening_balance')) {
                    $table->decimal('opening_balance', 14, 2)->default(0.00)->after('credit_days');
                }
                if (! Schema::hasColumn('customers', 'state_code')) {
                    $table->string('state_code', 10)->nullable()->after('opening_balance');
                }
            });
        }

        // 2. Ensure `customer_addresses` table has required fields
        if (Schema::hasTable('customer_addresses')) {
            Schema::table('customer_addresses', function (Blueprint $table) {
                if (Schema::hasColumn('customer_addresses', 'address_line1')) {
                    $table->string('address_line1')->nullable()->change();
                }
                if (Schema::hasColumn('customer_addresses', 'type')) {
                    $table->string('type', 50)->nullable()->change();
                }
                if (! Schema::hasColumn('customer_addresses', 'tenant_id')) {
                    $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->cascadeOnDelete();
                }
                if (! Schema::hasColumn('customer_addresses', 'address_type')) {
                    $table->string('address_type', 50)->default('billing')->after('customer_id');
                }
                if (! Schema::hasColumn('customer_addresses', 'address')) {
                    $table->text('address')->nullable()->after('address_type');
                }
                if (! Schema::hasColumn('customer_addresses', 'state_code')) {
                    $table->string('state_code', 10)->nullable()->after('address');
                }
                if (! Schema::hasColumn('customer_addresses', 'pincode')) {
                    $table->string('pincode', 20)->nullable()->after('state_code');
                }
            });
        }

        // 3. Ensure `customer_contacts` table exists
        if (! Schema::hasTable('customer_contacts')) {
            Schema::create('customer_contacts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->string('name');
                $table->string('phone', 50);
                $table->string('email')->nullable();
                $table->string('designation', 100)->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'name']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_contacts');
    }
};
