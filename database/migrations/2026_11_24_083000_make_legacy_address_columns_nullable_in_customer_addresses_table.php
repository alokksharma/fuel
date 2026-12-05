<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to ensure legacy columns in customer_addresses are nullable.
     */
    public function up(): void
    {
        if (Schema::hasTable('customer_addresses')) {
            Schema::table('customer_addresses', function (Blueprint $table) {
                if (Schema::hasColumn('customer_addresses', 'address_line1')) {
                    $table->string('address_line1')->nullable()->change();
                }
                if (Schema::hasColumn('customer_addresses', 'type')) {
                    $table->string('type', 50)->nullable()->change();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op rollback
    }
};
