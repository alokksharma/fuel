<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to add onboarding and license document fields to tenants table.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('phone', 50)->nullable()->after('domain');
            $table->string('email')->nullable()->after('phone');
            $table->string('drug_license_no', 100)->nullable()->after('email'); // Form 20B/21B License
            $table->string('document_path')->nullable()->after('drug_license_no'); // Uploaded PDF or Image
            $table->string('plan')->default('free_trial')->after('document_path');
            $table->timestamp('trial_ends_at')->nullable()->after('plan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'email',
                'drug_license_no',
                'document_path',
                'plan',
                'trial_ends_at',
            ]);
        });
    }
};
