<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Pharma Product Management.
     *
     * Tables created:
     * 1. categories (hierarchical parent-child support)
     * 2. brands
     * 3. manufacturers
     * 4. tax_rates
     * 5. medicines (with complete pharma classification and stock controls)
     * 6. medicine_units (unit conversion factors: Box, Strip, Tablet, Bottle)
     * 7. medicine_prices (MRP, purchase price, selling price)
     * 8. medicine_tax_rates (pivot mapping between medicines and tax rates)
     */
    public function up(): void
    {
        // 1. Categories Table (Hierarchical: id, name, parent_id)
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->string('name');
                $table->string('slug')->nullable();
                $table->text('description')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['tenant_id', 'parent_id']);
                $table->index(['name']);
            });
        }

        // 2. Brands Table (id, name)
        if (! Schema::hasTable('brands')) {
            Schema::create('brands', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name');
                $table->string('slug')->nullable();
                $table->text('description')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['tenant_id', 'name']);
            });
        }

        // 3. Manufacturers Table (id, name, address)
        if (! Schema::hasTable('manufacturers')) {
            Schema::create('manufacturers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name');
                $table->text('address')->nullable();
                $table->string('contact_email')->nullable();
                $table->string('contact_phone')->nullable();
                $table->string('license_number')->nullable(); // Pharma Drug Manufacturing License #
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['tenant_id', 'name']);
            });
        }

        // 4. Tax Rates Table (id, name, percentage)
        if (! Schema::hasTable('tax_rates')) {
            Schema::create('tax_rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name'); // e.g. GST 5%, GST 12%, GST 18%, Exempt 0%
                $table->decimal('percentage', 5, 2); // e.g. 5.00, 12.00, 18.00
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
            });
        }

        // 5. Medicines Table
        // id, category_id, brand_id, manufacturer_id, name, composition
        // Additional pharma fields:
        // generic_name, medicine_type, strength, hsn_code, prescription_required,
        // schedule_classification, barcode, min_stock_level
        if (! Schema::hasTable('medicines')) {
            Schema::create('medicines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
                $table->foreignId('manufacturer_id')->nullable()->constrained('manufacturers')->nullOnDelete();
                $table->string('name');
                $table->text('composition'); // e.g. Amoxicillin (500mg) + Clavulanic Acid (125mg)
                $table->string('generic_name')->nullable(); // e.g. Amoxicillin and Potassium Clavulanate
                $table->string('medicine_type'); // tablet, capsule, syrup, injection, ointment, drops, etc.
                $table->string('strength')->nullable(); // 500mg, 250mg, 625mg, 100ml
                $table->string('hsn_code', 20)->nullable(); // e.g. 3004
                $table->boolean('prescription_required')->default(false);
                $table->string('schedule_classification', 50)->nullable(); // Schedule H, Schedule H1, Schedule X, Schedule G, OTC
                $table->string('barcode', 100)->nullable()->index();
                $table->integer('min_stock_level')->default(10); // Minimum stock level for alert triggers
                $table->string('storage_temperature')->nullable(); // e.g. Store below 25°C, 2-8°C Refrigerated
                $table->text('side_effects')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['tenant_id', 'category_id']);
                $table->index(['tenant_id', 'brand_id']);
                $table->index(['tenant_id', 'manufacturer_id']);
                $table->index(['tenant_id', 'medicine_type']);
                $table->index(['tenant_id', 'prescription_required']);
                $table->index(['tenant_id', 'schedule_classification']);
            });
        }

        // 6. Medicine Units Table (id, medicine_id, unit_name, conversion_factor)
        if (! Schema::hasTable('medicine_units')) {
            Schema::create('medicine_units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->string('unit_name'); // Strip, Box, Tablet, Bottle, Ampoule, Vial, Carton
                $table->decimal('conversion_factor', 10, 2)->default(1.00); // Conversion ratio relative to base unit
                $table->boolean('is_base_unit')->default(false); // e.g., 1 Tablet is base unit
                $table->timestamps();

                $table->index(['medicine_id', 'unit_name']);
            });
        }

        // 7. Medicine Prices Table (id, medicine_id, mrp, purchase_price, selling_price)
        if (! Schema::hasTable('medicine_prices')) {
            Schema::create('medicine_prices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->decimal('mrp', 10, 2); // Maximum Retail Price
                $table->decimal('purchase_price', 10, 2); // Cost price from distributor
                $table->decimal('selling_price', 10, 2); // Standard selling price
                $table->string('batch_number', 100)->nullable();
                $table->timestamps();

                $table->index(['medicine_id', 'created_at']);
            });
        }

        // 8. Medicine Tax Rates Pivot Table (id, medicine_id, tax_rate_id)
        if (! Schema::hasTable('medicine_tax_rates')) {
            Schema::create('medicine_tax_rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->foreignId('tax_rate_id')->constrained('tax_rates')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['medicine_id', 'tax_rate_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medicine_tax_rates');
        Schema::dropIfExists('medicine_prices');
        Schema::dropIfExists('medicine_units');
        Schema::dropIfExists('medicines');
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('manufacturers');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
};
