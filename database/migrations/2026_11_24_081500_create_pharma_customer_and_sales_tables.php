<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for E. Customer and Sales Management.
     *
     * Tables created:
     * 1. customers: Customer / Patient / Hospital / Distributor master
     * 2. customer_addresses: Billing and shipping addresses
     * 3. customer_contacts: Contact persons (Procurement, Pharmacist, Accounts)
     * 4. doctors: Prescribing physicians & registration numbers
     * 5. sales_orders: Sales order master
     * 6. sales_order_items: Sales products
     * 7. sales_invoices: Invoice details & payment status
     * 8. sales_invoice_items: Batch-wise invoice items (FEFO)
     * 9. customer_payments: Customer payments & receipts
     * 10. sales_returns: Sales return master
     * 11. sales_return_items: Returned products (restocking)
     */
    public function up(): void
    {
        // 1. Customers Table
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('customer_code', 50)->index();
                $table->enum('customer_type', [
                    'Retailer',
                    'Distributor',
                    'Hospital',
                    'Clinic',
                    'Pharmacy',
                    'Institutional buyer',
                ])->default('Retailer');
                $table->string('name');
                $table->string('company_name')->nullable();
                $table->string('gstin', 25)->nullable();
                $table->string('drug_license_number', 100)->nullable();
                $table->string('phone', 50);
                $table->string('email')->nullable();
                $table->decimal('credit_limit', 14, 2)->default(0.00);
                $table->integer('credit_days')->default(30);
                $table->decimal('opening_balance', 14, 2)->default(0.00);
                $table->decimal('current_balance', 14, 2)->default(0.00);
                $table->string('state_code', 10)->nullable();
                $table->boolean('status')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['tenant_id', 'customer_type']);
                $table->index(['name']);
                $table->index(['phone']);
            });
        }

        // 2. Customer Addresses Table
        if (! Schema::hasTable('customer_addresses')) {
            Schema::create('customer_addresses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->string('address_type', 50)->default('billing'); // billing, shipping
                $table->text('address');
                $table->string('state_code', 10)->nullable();
                $table->string('pincode', 20)->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'address_type']);
            });
        }

        // 3. Customer Contacts Table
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

        // 3. Doctors Table (Doctor Information)
        if (! Schema::hasTable('doctors')) {
            Schema::create('doctors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name'); // e.g. Dr. Rajesh Kulkarni, MD
                $table->string('registration_number', 100)->nullable(); // MCI / State Medical Council Reg No
                $table->string('specialization', 100)->nullable(); // General Physician, Cardiologist, etc.
                $table->string('clinic_hospital')->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();

                $table->index(['tenant_id', 'name']);
            });
        }

        // 4. Sales Orders Table (Sales Order Master)
        if (! Schema::hasTable('sales_orders')) {
            Schema::create('sales_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->string('order_number')->unique(); // e.g. SO-202611-0001
                $table->date('order_date');
                $table->string('status')->default('pending'); // pending, confirmed, invoiced, cancelled
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->decimal('tax_amount', 12, 2)->default(0.00);
                $table->decimal('discount_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->string('prescription_file')->nullable(); // Uploaded doctor prescription
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['customer_id']);
            });
        }

        // 5. Sales Order Items Table (Sales Products)
        if (! Schema::hasTable('sales_order_items')) {
            Schema::create('sales_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->integer('quantity_ordered');
                $table->integer('quantity_invoiced')->default(0);
                $table->decimal('unit_price', 10, 2);
                $table->decimal('tax_rate', 5, 2)->default(12.00);
                $table->decimal('tax_amount', 10, 2)->default(0.00);
                $table->decimal('subtotal', 10, 2)->default(0.00);
                $table->decimal('total_amount', 10, 2)->default(0.00);
                $table->timestamps();

                $table->index(['sales_order_id', 'medicine_id']);
            });
        }

        // 6. Sales Invoices Table (Invoice Details)
        if (! Schema::hasTable('sales_invoices')) {
            Schema::create('sales_invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('invoice_number')->unique(); // e.g. INV-SALE-202611-0001
                $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
                $table->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete(); // Location stock deducted from
                $table->date('invoice_date');
                $table->date('due_date')->nullable();
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->decimal('tax_amount', 12, 2)->default(0.00);
                $table->decimal('discount_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->decimal('paid_amount', 12, 2)->default(0.00);
                $table->string('payment_status')->default('unpaid'); // unpaid, partially_paid, paid
                $table->text('notes')->nullable();
                $table->foreignId('billed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'payment_status']);
                $table->index(['customer_id']);
            });
        }

        // 7. Sales Invoice Items Table (Batch-wise Invoice Items - FEFO)
        if (! Schema::hasTable('sales_invoice_items')) {
            Schema::create('sales_invoice_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_invoice_id')->constrained('sales_invoices')->cascadeOnDelete();
                $table->foreignId('sales_order_item_id')->nullable()->constrained('sales_order_items')->nullOnDelete();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('medicine_batches')->cascadeOnDelete(); // Crucial FEFO batch link
                $table->integer('quantity');
                $table->decimal('mrp', 10, 2);
                $table->decimal('unit_price', 10, 2);
                $table->decimal('tax_rate', 5, 2)->default(12.00);
                $table->decimal('tax_amount', 10, 2)->default(0.00);
                $table->decimal('subtotal', 10, 2)->default(0.00);
                $table->decimal('total_amount', 10, 2)->default(0.00);
                $table->timestamps();

                $table->index(['sales_invoice_id', 'batch_id']);
            });
        }

        // 8. Customer Payments Table (Customer Payments)
        if (! Schema::hasTable('customer_payments')) {
            Schema::create('customer_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('sales_invoice_id')->nullable()->constrained('sales_invoices')->nullOnDelete();
                $table->string('payment_number')->unique(); // e.g. CPAY-202611-0001
                $table->date('payment_date');
                $table->decimal('amount', 12, 2);
                $table->string('payment_method'); // cash, upi, card, bank_transfer
                $table->string('transaction_reference')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'customer_id']);
                $table->index(['payment_date']);
            });
        }

        // 9. Sales Returns Table (Sales Return Master)
        if (! Schema::hasTable('sales_returns')) {
            Schema::create('sales_returns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('sales_invoice_id')->nullable()->constrained('sales_invoices')->nullOnDelete();
                $table->string('return_number')->unique(); // e.g. SR-202611-0001
                $table->date('return_date');
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->string('reason');
                $table->string('status')->default('completed');
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'customer_id']);
            });
        }

        // 10. Sales Return Items Table (Returned Products)
        if (! Schema::hasTable('sales_return_items')) {
            Schema::create('sales_return_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_return_id')->constrained('sales_returns')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('medicine_batches')->cascadeOnDelete();
                $table->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('tax_rate', 5, 2)->default(0.00);
                $table->decimal('total_amount', 10, 2);
                $table->string('reason')->nullable();
                $table->timestamps();

                $table->index(['sales_return_id', 'batch_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
        Schema::dropIfExists('customer_payments');
        Schema::dropIfExists('sales_invoice_items');
        Schema::dropIfExists('sales_invoices');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('doctors');
        Schema::dropIfExists('customer_contacts');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customers');
    }
};
