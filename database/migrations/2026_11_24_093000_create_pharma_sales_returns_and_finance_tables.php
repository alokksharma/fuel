<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for:
     * G. Sales Management:
     *    - sales_orders (warehouse_id, expected_delivery_date, grand_total)
     *    - sales_order_items (unit_id, ordered_quantity, fulfilled_quantity, rate, discount_percentage, tax_percentage, line_total)
     *    - sales_invoices (warehouse_id, taxable_amount, cgst_amount, sgst_amount, igst_amount, grand_total, balance_amount, status)
     *    - sales_invoice_items (unit_id, rate, mrp, discount_amount, taxable_amount, cgst/sgst/igst %, cgst/sgst/igst amount, line_total)
     * H. Returns Management:
     *    - sales_returns (subtotal, tax_amount, grand_total)
     *    - sales_return_items (medicine_id, original_invoice_item_id, condition ['saleable', 'quarantined', 'damaged', 'expired'], return_rate, line_total)
     *    - purchase_returns (warehouse_id, subtotal, tax_amount, grand_total)
     *    - purchase_return_items (medicine_id, rate, line_total)
     * I. Finance and Payments:
     *    - payments (payment_number, party_type, party_id, payment_type ['received', 'paid', 'refund', 'advance'], amount, payment_method, reference_number, notes, status, created_by)
     *    - payment_allocations (payment_id, document_type, document_id, allocated_amount)
     *    - expense_categories (name, status)
     *    - expenses (warehouse_id, expense_category_id, expense_number, expense_date, amount, tax_amount, payment_method, description)
     */
    public function up(): void
    {
        // -------------------------------------------------------------
        // G. SALES MANAGEMENT ENHANCEMENTS
        // -------------------------------------------------------------
        if (Schema::hasTable('sales_orders')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_orders', 'warehouse_id')) {
                    $table->foreignId('warehouse_id')->nullable()->after('tenant_id')->constrained('stock_locations')->nullOnDelete();
                }
                if (! Schema::hasColumn('sales_orders', 'expected_delivery_date')) {
                    $table->date('expected_delivery_date')->nullable()->after('order_date');
                }
                if (! Schema::hasColumn('sales_orders', 'grand_total')) {
                    $table->decimal('grand_total', 14, 2)->default(0.00)->after('tax_amount');
                }
            });
        }

        if (Schema::hasTable('sales_order_items')) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_order_items', 'unit_id')) {
                    $table->foreignId('unit_id')->nullable()->after('medicine_id')->constrained('medicine_units')->nullOnDelete();
                }
                if (! Schema::hasColumn('sales_order_items', 'ordered_quantity')) {
                    $table->decimal('ordered_quantity', 12, 2)->default(0.00)->after('unit_id');
                }
                if (! Schema::hasColumn('sales_order_items', 'fulfilled_quantity')) {
                    $table->decimal('fulfilled_quantity', 12, 2)->default(0.00)->after('ordered_quantity');
                }
                if (! Schema::hasColumn('sales_order_items', 'rate')) {
                    $table->decimal('rate', 12, 2)->default(0.00)->after('fulfilled_quantity');
                }
                if (! Schema::hasColumn('sales_order_items', 'discount_percentage')) {
                    $table->decimal('discount_percentage', 5, 2)->default(0.00)->after('rate');
                }
                if (! Schema::hasColumn('sales_order_items', 'tax_percentage')) {
                    $table->decimal('tax_percentage', 5, 2)->default(0.00)->after('discount_percentage');
                }
                if (! Schema::hasColumn('sales_order_items', 'line_total')) {
                    $table->decimal('line_total', 14, 2)->default(0.00)->after('tax_amount');
                }
            });
        }

        if (Schema::hasTable('sales_invoices')) {
            Schema::table('sales_invoices', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_invoices', 'warehouse_id')) {
                    $table->foreignId('warehouse_id')->nullable()->after('tenant_id')->constrained('stock_locations')->nullOnDelete();
                }
                if (! Schema::hasColumn('sales_invoices', 'taxable_amount')) {
                    $table->decimal('taxable_amount', 14, 2)->default(0.00)->after('discount_amount');
                }
                if (! Schema::hasColumn('sales_invoices', 'cgst_amount')) {
                    $table->decimal('cgst_amount', 12, 2)->default(0.00)->after('taxable_amount');
                }
                if (! Schema::hasColumn('sales_invoices', 'sgst_amount')) {
                    $table->decimal('sgst_amount', 12, 2)->default(0.00)->after('cgst_amount');
                }
                if (! Schema::hasColumn('sales_invoices', 'igst_amount')) {
                    $table->decimal('igst_amount', 12, 2)->default(0.00)->after('sgst_amount');
                }
                if (! Schema::hasColumn('sales_invoices', 'grand_total')) {
                    $table->decimal('grand_total', 14, 2)->default(0.00)->after('igst_amount');
                }
                if (! Schema::hasColumn('sales_invoices', 'balance_amount')) {
                    $table->decimal('balance_amount', 14, 2)->default(0.00)->after('paid_amount');
                }
                if (! Schema::hasColumn('sales_invoices', 'status')) {
                    $table->string('status', 50)->default('unpaid')->after('balance_amount');
                }
            });
        }

        if (Schema::hasTable('sales_invoice_items')) {
            Schema::table('sales_invoice_items', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_invoice_items', 'unit_id')) {
                    $table->foreignId('unit_id')->nullable()->after('batch_id')->constrained('medicine_units')->nullOnDelete();
                }
                if (! Schema::hasColumn('sales_invoice_items', 'rate')) {
                    $table->decimal('rate', 12, 2)->default(0.00)->after('quantity');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'discount_amount')) {
                    $table->decimal('discount_amount', 12, 2)->default(0.00)->after('mrp');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'taxable_amount')) {
                    $table->decimal('taxable_amount', 14, 2)->default(0.00)->after('discount_amount');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'cgst_percentage')) {
                    $table->decimal('cgst_percentage', 5, 2)->default(0.00)->after('taxable_amount');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'cgst_amount')) {
                    $table->decimal('cgst_amount', 12, 2)->default(0.00)->after('cgst_percentage');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'sgst_percentage')) {
                    $table->decimal('sgst_percentage', 5, 2)->default(0.00)->after('cgst_amount');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'sgst_amount')) {
                    $table->decimal('sgst_amount', 12, 2)->default(0.00)->after('sgst_percentage');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'igst_percentage')) {
                    $table->decimal('igst_percentage', 5, 2)->default(0.00)->after('sgst_amount');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'igst_amount')) {
                    $table->decimal('igst_amount', 12, 2)->default(0.00)->after('igst_percentage');
                }
                if (! Schema::hasColumn('sales_invoice_items', 'line_total')) {
                    $table->decimal('line_total', 14, 2)->default(0.00)->after('igst_amount');
                }
            });
        }

        // -------------------------------------------------------------
        // H. RETURNS MANAGEMENT ENHANCEMENTS
        // -------------------------------------------------------------
        if (Schema::hasTable('sales_returns')) {
            Schema::table('sales_returns', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_returns', 'subtotal')) {
                    $table->decimal('subtotal', 14, 2)->default(0.00)->after('reason');
                }
                if (! Schema::hasColumn('sales_returns', 'tax_amount')) {
                    $table->decimal('tax_amount', 14, 2)->default(0.00)->after('subtotal');
                }
                if (! Schema::hasColumn('sales_returns', 'grand_total')) {
                    $table->decimal('grand_total', 14, 2)->default(0.00)->after('tax_amount');
                }
            });
        }

        if (Schema::hasTable('sales_return_items')) {
            Schema::table('sales_return_items', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_return_items', 'medicine_id')) {
                    $table->foreignId('medicine_id')->nullable()->after('sales_return_id')->constrained('medicines')->cascadeOnDelete();
                }
                if (! Schema::hasColumn('sales_return_items', 'original_invoice_item_id')) {
                    $table->foreignId('original_invoice_item_id')->nullable()->after('batch_id')->constrained('sales_invoice_items')->nullOnDelete();
                }
                if (! Schema::hasColumn('sales_return_items', 'condition')) {
                    $table->enum('condition', ['saleable', 'quarantined', 'damaged', 'expired'])->default('quarantined')->after('quantity');
                }
                if (! Schema::hasColumn('sales_return_items', 'return_rate')) {
                    $table->decimal('return_rate', 12, 2)->default(0.00)->after('condition');
                }
                if (! Schema::hasColumn('sales_return_items', 'tax_amount')) {
                    $table->decimal('tax_amount', 12, 2)->default(0.00)->after('return_rate');
                }
            });

            Schema::table('sales_return_items', function (Blueprint $table) {
                if (! Schema::hasColumn('sales_return_items', 'line_total')) {
                    $table->decimal('line_total', 14, 2)->default(0.00)->after('tax_amount');
                }
            });
        }

        if (Schema::hasTable('purchase_returns')) {
            Schema::table('purchase_returns', function (Blueprint $table) {
                if (! Schema::hasColumn('purchase_returns', 'warehouse_id')) {
                    $table->foreignId('warehouse_id')->nullable()->after('supplier_invoice_id')->constrained('stock_locations')->nullOnDelete();
                }
                if (! Schema::hasColumn('purchase_returns', 'subtotal')) {
                    $table->decimal('subtotal', 14, 2)->default(0.00)->after('reason');
                }
                if (! Schema::hasColumn('purchase_returns', 'tax_amount')) {
                    $table->decimal('tax_amount', 14, 2)->default(0.00)->after('subtotal');
                }
            });

            Schema::table('purchase_returns', function (Blueprint $table) {
                if (! Schema::hasColumn('purchase_returns', 'grand_total')) {
                    $table->decimal('grand_total', 14, 2)->default(0.00)->after('tax_amount');
                }
            });
        }

        if (Schema::hasTable('purchase_return_items')) {
            Schema::table('purchase_return_items', function (Blueprint $table) {
                if (! Schema::hasColumn('purchase_return_items', 'medicine_id')) {
                    $table->foreignId('medicine_id')->nullable()->after('purchase_return_id')->constrained('medicines')->cascadeOnDelete();
                }
                if (! Schema::hasColumn('purchase_return_items', 'rate')) {
                    $table->decimal('rate', 12, 2)->default(0.00)->after('quantity');
                }
                if (! Schema::hasColumn('purchase_return_items', 'tax_amount')) {
                    $table->decimal('tax_amount', 12, 2)->default(0.00)->after('rate');
                }
            });

            Schema::table('purchase_return_items', function (Blueprint $table) {
                if (! Schema::hasColumn('purchase_return_items', 'line_total')) {
                    $table->decimal('line_total', 14, 2)->default(0.00)->after('tax_amount');
                }
            });
        }

        // -------------------------------------------------------------
        // I. FINANCE AND PAYMENTS
        // -------------------------------------------------------------
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('payment_number')->unique();
                $table->string('party_type'); // customer, supplier, etc.
                $table->unsignedBigInteger('party_id');
                $table->enum('payment_type', ['received', 'paid', 'refund', 'advance']);
                $table->dateTime('payment_date');
                $table->decimal('amount', 14, 2);
                $table->string('payment_method'); // cash, upi, card, bank_transfer, cheque
                $table->string('reference_number')->nullable();
                $table->text('notes')->nullable();
                $table->string('status')->default('completed'); // completed, pending, cancelled
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['tenant_id', 'party_type', 'party_id']);
                $table->index(['tenant_id', 'payment_type']);
                $table->index(['payment_date']);
            });
        }

        if (! Schema::hasTable('payment_allocations')) {
            Schema::create('payment_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
                $table->string('document_type'); // sales_invoice, supplier_invoice, sales_return, purchase_return
                $table->unsignedBigInteger('document_id');
                $table->decimal('allocated_amount', 14, 2);
                $table->timestamps();

                $table->index(['tenant_id', 'document_type', 'document_id']);
                $table->index(['payment_id']);
            });
        }

        if (! Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->string('name');
                $table->boolean('status')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'name']);
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('warehouse_id')->nullable()->constrained('stock_locations')->nullOnDelete();
                $table->foreignId('expense_category_id')->constrained('expense_categories')->cascadeOnDelete();
                $table->string('expense_number')->unique();
                $table->dateTime('expense_date');
                $table->decimal('amount', 14, 2);
                $table->decimal('tax_amount', 14, 2)->default(0.00);
                $table->string('payment_method'); // cash, upi, bank_transfer, card, cheque
                $table->text('description')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'expense_date']);
                $table->index(['expense_category_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
    }
};
