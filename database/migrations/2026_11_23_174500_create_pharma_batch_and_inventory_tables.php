<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Pharma CRM Batch and Inventory Management.
     *
     * Tables created:
     * 1. stock_locations (warehouses, retail racks, cold storage 2-8°C, quarantine)
     * 2. medicine_batches (batch-level tracking: batch_number, expiry_date, manufacturing_date)
     * 3. inventory_stocks (batch_id, location_id, quantity)
     * 4. stock_transactions (audit log: purchase_in, sale_out, transfer, adjustment)
     * 5. stock_adjustments (physical audit discrepancies, damage, expired write-offs)
     * 6. stock_adjustment_items (adjustment line items per batch and location)
     * 7. stock_transfers (stock movements between locations)
     * 8. stock_transfer_items (transfer items per batch and quantity)
     */
    public function up(): void
    {
        // 1. Stock Locations Table (id, name, address)
        if (! Schema::hasTable('stock_locations')) {
            Schema::create('stock_locations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name'); // e.g. Main Warehouse, Retail Dispensary, Cold Storage
                $table->string('code', 50)->nullable(); // e.g. LOC-MAIN, LOC-COLD-01
                $table->text('address')->nullable();
                $table->boolean('is_cold_chain')->default(false); // 2-8°C for Insulins/Vaccines
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
            });
        }

        // 2. Medicine Batches Table (id, medicine_id, batch_number, expiry_date, manufacturing_date)
        if (! Schema::hasTable('medicine_batches')) {
            Schema::create('medicine_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->string('batch_number'); // e.g. PCM101, PCM102, AUG-2026-B1
                $table->date('manufacturing_date')->nullable();
                $table->date('expiry_date'); // Core for FEFO tracking (First Expiry First Out)
                $table->decimal('mrp', 10, 2)->nullable();
                $table->decimal('purchase_price', 10, 2)->nullable();
                $table->decimal('selling_price', 10, 2)->nullable();
                $table->string('barcode', 100)->nullable();
                $table->string('status')->default('active'); // active, near_expiry, expired, recalled, quarantine
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'medicine_id']);
                $table->index(['expiry_date']);
                $table->index(['batch_number']);
                $table->unique(['tenant_id', 'medicine_id', 'batch_number'], 'med_batches_unique');
            });
        }

        // 3. Inventory Stocks Table (id, batch_id, location_id, quantity)
        // Maintains precise stock at batch level across locations
        if (! Schema::hasTable('inventory_stocks')) {
            Schema::create('inventory_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('medicine_batches')->cascadeOnDelete();
                $table->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
                $table->integer('quantity')->default(0); // Available stock
                $table->integer('reserved_quantity')->default(0); // Reserved for open orders/transfers
                $table->timestamps();

                $table->unique(['batch_id', 'location_id']);
                $table->index(['tenant_id', 'batch_id']);
                $table->index(['tenant_id', 'location_id']);
            });
        }

        // 4. Stock Adjustments Table (id, adjustment_number, reason)
        if (! Schema::hasTable('stock_adjustments')) {
            Schema::create('stock_adjustments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('adjustment_number')->unique(); // e.g. ADJ-202611-001
                $table->text('reason'); // Audit discrepancy, damage, expired write-off
                $table->string('status')->default('completed'); // draft, completed, cancelled
                $table->foreignId('adjusted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'adjustment_number']);
            });
        }

        // 4b. Stock Adjustment Items Table
        if (! Schema::hasTable('stock_adjustment_items')) {
            Schema::create('stock_adjustment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('adjustment_id')->constrained('stock_adjustments')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('medicine_batches')->cascadeOnDelete();
                $table->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
                $table->string('adjustment_type'); // add, subtract
                $table->integer('quantity');
                $table->integer('previous_quantity')->default(0);
                $table->integer('new_quantity')->default(0);
                $table->timestamps();
            });
        }

        // 5. Stock Transfers Table (id, from_location_id, to_location_id, status)
        if (! Schema::hasTable('stock_transfers')) {
            Schema::create('stock_transfers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('transfer_number')->unique(); // e.g. TRF-202611-001
                $table->foreignId('from_location_id')->constrained('stock_locations')->cascadeOnDelete();
                $table->foreignId('to_location_id')->constrained('stock_locations')->cascadeOnDelete();
                $table->string('status')->default('pending'); // pending, completed, cancelled
                $table->text('notes')->nullable();
                $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
            });
        }

        // 6. Stock Transfer Items Table (id, transfer_id, batch_id, quantity)
        if (! Schema::hasTable('stock_transfer_items')) {
            Schema::create('stock_transfer_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transfer_id')->constrained('stock_transfers')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('medicine_batches')->cascadeOnDelete();
                $table->integer('quantity');
                $table->timestamps();
            });
        }

        // 7. Stock Transactions Table (id, batch_id, transaction_type, quantity, reference_id)
        // Immutable ledger for all physical inventory movements
        if (! Schema::hasTable('stock_transactions')) {
            Schema::create('stock_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('medicine_batches')->cascadeOnDelete();
                $table->foreignId('location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
                $table->string('transaction_type'); // purchase_in, sale_out, transfer_in, transfer_out, adjustment_add, adjustment_deduct, damage_writeoff, expired_writeoff
                $table->integer('quantity'); // Positive for additions, negative for deductions
                $table->integer('balance_after')->default(0); // Cumulative stock balance at location after event
                $table->string('reference_id')->nullable(); // Invoice #, PO #, Transfer #, Adjustment #
                $table->string('reference_type')->nullable(); // Polymorphic type or category
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'batch_id']);
                $table->index(['transaction_type']);
                $table->index(['created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_adjustment_items');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('inventory_stocks');
        Schema::dropIfExists('medicine_batches');
        Schema::dropIfExists('stock_locations');
    }
};
