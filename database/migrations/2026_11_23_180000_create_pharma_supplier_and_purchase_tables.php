<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Supplier and Purchase Management.
     *
     * Tables created:
     * 1. suppliers: Supplier / distributor information
     * 2. purchase_orders: Purchase order master
     * 3. purchase_order_items: Ordered products
     * 4. goods_receipts: Goods received note (GRN) master
     * 5. goods_receipt_items: Received batch & expiry entry
     * 6. supplier_invoices: Supplier bills
     * 7. supplier_payments: Payments to suppliers
     * 8. purchase_returns: Purchase return master
     * 9. purchase_return_items: Returned products
     */
    public function up(): void
    {
        // 1. Suppliers Table (Supplier information)
        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name'); // e.g. Apollo Wholesale Pharma, MedPlus Distributors
                $table->string('code', 50)->nullable(); // e.g. SUP-001
                $table->string('contact_person')->nullable();
                $table->string('email')->nullable();
                $table->string('phone', 50)->nullable();
                $table->text('address')->nullable();
                $table->string('city', 100)->nullable();
                $table->string('gstin', 25)->nullable(); // GST Identification Number
                $table->string('drug_license_no', 100)->nullable(); // Mandatory Pharma 20B/21B Drug License
                $table->integer('payment_terms_days')->default(30); // Net 15, 30, 60
                $table->string('status')->default('active'); // active, inactive
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['name']);
            });
        }

        // 2. Purchase Orders Table (PO Master)
        if (! Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->string('po_number')->unique(); // e.g. PO-202611-0001
                $table->date('order_date');
                $table->date('expected_delivery_date')->nullable();
                $table->string('status')->default('draft'); // draft, ordered, partially_received, received, cancelled
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->decimal('tax_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['supplier_id']);
            });
        }

        // 3. Purchase Order Items Table (Ordered Products)
        if (! Schema::hasTable('purchase_order_items')) {
            Schema::create('purchase_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->integer('quantity_ordered');
                $table->integer('quantity_received')->default(0);
                $table->decimal('unit_price', 10, 2); // Purchase rate per unit
                $table->decimal('tax_rate', 5, 2)->default(12.00); // GST %
                $table->decimal('tax_amount', 10, 2)->default(0.00);
                $table->decimal('subtotal', 10, 2)->default(0.00);
                $table->decimal('total_amount', 10, 2)->default(0.00);
                $table->timestamps();

                $table->index(['purchase_order_id', 'medicine_id']);
            });
        }

        // 4. Goods Receipts Table (GRN - Goods Received Note Master)
        if (! Schema::hasTable('goods_receipts')) {
            Schema::create('goods_receipts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete(); // Receiving warehouse/shelf
                $table->string('grn_number')->unique(); // e.g. GRN-202611-0001
                $table->string('delivery_challan_number')->nullable();
                $table->date('received_date');
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('completed'); // draft, completed, cancelled
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['supplier_id']);
            });
        }

        // 5. Goods Receipt Items Table (Received Batch & Expiry Entry)
        if (! Schema::hasTable('goods_receipt_items')) {
            Schema::create('goods_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->cascadeOnDelete();
                $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items')->nullOnDelete();
                $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
                $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
                $table->string('batch_number'); // e.g. PCM101, AUG2026-B1
                $table->date('manufacturing_date')->nullable();
                $table->date('expiry_date'); // Crucial for pharma FEFO
                $table->integer('quantity_received');
                $table->decimal('mrp', 10, 2);
                $table->decimal('purchase_price', 10, 2);
                $table->decimal('selling_price', 10, 2);
                $table->timestamps();

                $table->index(['goods_receipt_id', 'medicine_id']);
                $table->index(['batch_number']);
            });
        }

        // 6. Supplier Invoices Table (Supplier Bills)
        if (! Schema::hasTable('supplier_invoices')) {
            Schema::create('supplier_invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
                $table->foreignId('goods_receipt_id')->nullable()->constrained('goods_receipts')->nullOnDelete();
                $table->string('invoice_number'); // Supplier's tax invoice number
                $table->date('invoice_date');
                $table->date('due_date');
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->decimal('tax_amount', 12, 2)->default(0.00);
                $table->decimal('discount_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->decimal('paid_amount', 12, 2)->default(0.00);
                $table->string('payment_status')->default('unpaid'); // unpaid, partially_paid, paid, overdue
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'payment_status']);
                $table->index(['supplier_id', 'invoice_number']);
            });
        }

        // 7. Supplier Payments Table (Payments to Suppliers)
        if (! Schema::hasTable('supplier_payments')) {
            Schema::create('supplier_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->foreignId('supplier_invoice_id')->nullable()->constrained('supplier_invoices')->nullOnDelete();
                $table->string('payment_number')->unique(); // e.g. PAY-202611-0001
                $table->date('payment_date');
                $table->decimal('amount', 12, 2);
                $table->string('payment_method'); // bank_transfer, cheque, upi, cash, neft, rtgs
                $table->string('transaction_reference')->nullable(); // UTR, Cheque #
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'supplier_id']);
                $table->index(['payment_date']);
            });
        }

        // 8. Purchase Returns Table (Purchase Return Master)
        if (! Schema::hasTable('purchase_returns')) {
            Schema::create('purchase_returns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
                $table->foreignId('supplier_invoice_id')->nullable()->constrained('supplier_invoices')->nullOnDelete();
                $table->string('return_number')->unique(); // e.g. PR-202611-0001
                $table->date('return_date');
                $table->string('status')->default('completed'); // draft, completed, rejected
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->text('reason'); // Expired batches, damaged containers, shipment defect
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'supplier_id']);
                $table->index(['return_number']);
            });
        }

        // 9. Purchase Return Items Table (Returned Products)
        if (! Schema::hasTable('purchase_return_items')) {
            Schema::create('purchase_return_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_return_id')->constrained('purchase_returns')->cascadeOnDelete();
                $table->foreignId('batch_id')->constrained('medicine_batches')->cascadeOnDelete();
                $table->foreignId('location_id')->constrained('stock_locations')->cascadeOnDelete();
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('tax_rate', 5, 2)->default(0.00);
                $table->decimal('total_amount', 10, 2);
                $table->string('reason')->nullable();
                $table->timestamps();

                $table->index(['purchase_return_id', 'batch_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_return_items');
        Schema::dropIfExists('purchase_returns');
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('supplier_invoices');
        Schema::dropIfExists('goods_receipt_items');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
    }
};
