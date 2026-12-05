<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\InventoryStock;
use App\Models\MedicineBatch;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockLocation;
use App\Models\StockTransaction;
use App\Models\SupplierInvoice;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SalesWorkflowService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create Sales Order with item tax, rate, and delivery date.
     */
    public function createSalesOrder(Customer $customer, array $data, ?int $userId = null): SalesOrder
    {
        if (empty($data['items'])) {
            throw new Exception("Sales order must contain at least one medicine item.");
        }

        return DB::transaction(function () use ($customer, $data, $userId) {
            $orderNumber = $data['order_number'] ?? ('SO-' . date('Ymd') . '-' . strtoupper(Str::random(5)));
            $warehouseId = $data['warehouse_id'] ?? null;

            $order = SalesOrder::create([
                'tenant_id' => $customer->tenant_id,
                'warehouse_id' => $warehouseId,
                'customer_id' => $customer->id,
                'doctor_id' => $data['doctor_id'] ?? null,
                'order_number' => $orderNumber,
                'order_date' => $data['order_date'] ?? now(),
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => 'pending',
                'subtotal' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => $data['discount_amount'] ?? 0.00,
                'grand_total' => 0.00,
                'total_amount' => 0.00,
                'prescription_file' => $data['prescription_file'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $subtotalSum = 0.00;
            $taxAmountSum = 0.00;

            foreach ($data['items'] as $item) {
                $qty = (float) ($item['ordered_quantity'] ?? ($item['quantity_ordered'] ?? 0));
                if ($qty <= 0) {
                    continue;
                }

                $rate = (float) ($item['rate'] ?? ($item['unit_price'] ?? 0));
                $discountPct = (float) ($item['discount_percentage'] ?? 0);
                $taxPct = isset($item['tax_percentage']) ? (float) $item['tax_percentage'] : (isset($item['tax_rate']) ? (float) $item['tax_rate'] : 12.00);

                $lineSubtotal = round($qty * $rate, 2);
                $discountAmount = round($lineSubtotal * ($discountPct / 100), 2);
                $taxableAmount = max(0, $lineSubtotal - $discountAmount);
                $lineTax = round($taxableAmount * ($taxPct / 100), 2);
                $lineTotal = round($taxableAmount + $lineTax, 2);

                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'medicine_id' => $item['medicine_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'ordered_quantity' => $qty,
                    'quantity_ordered' => $qty,
                    'fulfilled_quantity' => 0,
                    'quantity_invoiced' => 0,
                    'rate' => $rate,
                    'unit_price' => $rate,
                    'discount_percentage' => $discountPct,
                    'tax_percentage' => $taxPct,
                    'tax_rate' => $taxPct,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineSubtotal,
                    'line_total' => $lineTotal,
                    'total_amount' => $lineTotal,
                ]);

                $subtotalSum += $lineSubtotal;
                $taxAmountSum += $lineTax;
            }

            $discount = (float) ($data['discount_amount'] ?? 0.00);
            $grandTotal = max(0, round($subtotalSum + $taxAmountSum - $discount, 2));

            $order->update([
                'subtotal' => $subtotalSum,
                'tax_amount' => $taxAmountSum,
                'grand_total' => $grandTotal,
                'total_amount' => $grandTotal,
            ]);

            return $order->load(['items.medicine', 'customer', 'doctor', 'warehouse']);
        });
    }

    /**
     * Generate Sales Invoice from Sales Order with automatic FEFO Batch Selection & Inventory Deduction.
     * Captures batch-level information. Creates one invoice item row per batch.
     */
    public function generateInvoiceFromOrder(
        SalesOrder $order,
        StockLocation $location,
        ?array $manualAllocations = null,
        ?int $userId = null
    ): SalesInvoice {
        if ($order->status === 'cancelled') {
            throw new Exception("Cannot invoice a cancelled sales order.");
        }

        if ($order->status === 'invoiced') {
            throw new Exception("Sales order has already been fully invoiced.");
        }

        return DB::transaction(function () use ($order, $location, $manualAllocations, $userId) {
            $invoiceNumber = 'INV-SALE-' . date('Ymd') . '-' . strtoupper(Str::random(5));
            $customer = $order->customer;

            // Determine GST Type: intra-state (CGST + SGST) vs inter-state (IGST)
            $warehouseState = '27'; // Default Maharashtra state code
            $customerState = $customer?->state_code ?? '27';
            $isInterState = ($customerState !== $warehouseState);

            $invoice = SalesInvoice::create([
                'tenant_id' => $order->tenant_id,
                'invoice_number' => $invoiceNumber,
                'sales_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'doctor_id' => $order->doctor_id,
                'warehouse_id' => $location->id,
                'location_id' => $location->id,
                'invoice_date' => now(),
                'due_date' => Carbon::now()->addDays($customer?->credit_days ?? 30)->toDateString(),
                'subtotal' => 0.00,
                'discount_amount' => $order->discount_amount,
                'taxable_amount' => 0.00,
                'cgst_amount' => 0.00,
                'sgst_amount' => 0.00,
                'igst_amount' => 0.00,
                'tax_amount' => 0.00,
                'grand_total' => 0.00,
                'total_amount' => 0.00,
                'paid_amount' => 0.00,
                'balance_amount' => 0.00,
                'status' => 'unpaid',
                'payment_status' => 'unpaid',
                'notes' => "Generated from Sales Order {$order->order_number}",
                'billed_by' => $userId,
            ]);

            $invoiceSubtotal = 0.00;
            $invoiceTaxable = 0.00;
            $invoiceCgst = 0.00;
            $invoiceSgst = 0.00;
            $invoiceIgst = 0.00;
            $invoiceTax = 0.00;

            foreach ($order->items as $orderItem) {
                $neededQty = (float) (($orderItem->ordered_quantity ?: $orderItem->quantity_ordered) - ($orderItem->fulfilled_quantity ?: $orderItem->quantity_invoiced));
                if ($neededQty <= 0) {
                    continue;
                }

                // FEFO: Fetch active batches ordered by expiry date ascending
                $availableStocks = InventoryStock::where('location_id', $location->id)
                    ->where('quantity', '>', 0)
                    ->whereHas('batch', function ($q) use ($orderItem, $order) {
                        $q->where('medicine_id', $orderItem->medicine_id)
                            ->where('tenant_id', $order->tenant_id)
                            ->where('status', 'active')
                            ->where('expiry_date', '>', now()->toDateString());
                    })
                    ->join('medicine_batches', 'inventory_stocks.batch_id', '=', 'medicine_batches.id')
                    ->orderBy('medicine_batches.expiry_date', 'asc') // FEFO Priority!
                    ->select('inventory_stocks.*')
                    ->get();

                $totalAvailable = $availableStocks->sum('quantity');
                if ($totalAvailable < $neededQty) {
                    $medName = $orderItem->medicine->name ?? "Medicine #{$orderItem->medicine_id}";
                    throw new Exception("Insufficient stock for [{$medName}] at location [{$location->name}]. Required: {$neededQty}, Available (Unexpired): {$totalAvailable}");
                }

                $remainingToAllocate = $neededQty;

                foreach ($availableStocks as $stock) {
                    if ($remainingToAllocate <= 0) {
                        break;
                    }

                    $batch = MedicineBatch::find($stock->batch_id);
                    $takeQty = min($remainingToAllocate, (float) $stock->quantity);

                    // Deduct stock via InventoryService with immutable transaction
                    $this->inventoryService->recordStockOut(
                        batch: $batch,
                        location: $location,
                        quantity: $takeQty,
                        transactionType: 'sale_out',
                        referenceId: $invoice->invoice_number,
                        referenceType: 'sales_invoice',
                        notes: "FEFO Dispensed on Invoice {$invoice->invoice_number} (Batch: {$batch->batch_number}, Exp: {$batch->expiry_date})",
                        userId: $userId
                    );

                    $rate = (float) ($orderItem->rate ?: $orderItem->unit_price);
                    $taxPct = (float) ($orderItem->tax_percentage ?: $orderItem->tax_rate ?: 12.00);
                    $lineSubtotal = round($takeQty * $rate, 2);
                    $lineTaxable = $lineSubtotal;

                    // GST Breakdown
                    $cgstPct = 0.00;
                    $cgstAmt = 0.00;
                    $sgstPct = 0.00;
                    $sgstAmt = 0.00;
                    $igstPct = 0.00;
                    $igstAmt = 0.00;

                    if ($isInterState) {
                        $igstPct = $taxPct;
                        $igstAmt = round($lineTaxable * ($igstPct / 100), 2);
                    } else {
                        $cgstPct = round($taxPct / 2, 2);
                        $sgstPct = round($taxPct / 2, 2);
                        $cgstAmt = round($lineTaxable * ($cgstPct / 100), 2);
                        $sgstAmt = round($lineTaxable * ($sgstPct / 100), 2);
                    }

                    $lineTax = round($cgstAmt + $sgstAmt + $igstAmt, 2);
                    $lineTotal = round($lineTaxable + $lineTax, 2);

                    SalesInvoiceItem::create([
                        'sales_invoice_id' => $invoice->id,
                        'sales_order_item_id' => $orderItem->id,
                        'medicine_id' => $orderItem->medicine_id,
                        'batch_id' => $batch->id,
                        'unit_id' => $orderItem->unit_id,
                        'quantity' => $takeQty,
                        'rate' => $rate,
                        'unit_price' => $rate,
                        'mrp' => $batch->mrp ?? ($rate * 1.2),
                        'discount_amount' => 0.00,
                        'taxable_amount' => $lineTaxable,
                        'cgst_percentage' => $cgstPct,
                        'cgst_amount' => $cgstAmt,
                        'sgst_percentage' => $sgstPct,
                        'sgst_amount' => $sgstAmt,
                        'igst_percentage' => $igstPct,
                        'igst_amount' => $igstAmt,
                        'tax_rate' => $taxPct,
                        'tax_amount' => $lineTax,
                        'subtotal' => $lineSubtotal,
                        'line_total' => $lineTotal,
                        'total_amount' => $lineTotal,
                    ]);

                    $invoiceSubtotal += $lineSubtotal;
                    $invoiceTaxable += $lineTaxable;
                    $invoiceCgst += $cgstAmt;
                    $invoiceSgst += $sgstAmt;
                    $invoiceIgst += $igstAmt;
                    $invoiceTax += $lineTax;

                    $remainingToAllocate -= $takeQty;
                }

                $orderItem->increment('fulfilled_quantity', $neededQty);
                $orderItem->increment('quantity_invoiced', $neededQty);
            }

            $order->update(['status' => 'invoiced']);

            $discount = (float) $invoice->discount_amount;
            $grandTotal = max(0, round($invoiceTaxable + $invoiceTax - $discount, 2));

            $invoice->update([
                'subtotal' => $invoiceSubtotal,
                'taxable_amount' => $invoiceTaxable,
                'cgst_amount' => $invoiceCgst,
                'sgst_amount' => $invoiceSgst,
                'igst_amount' => $invoiceIgst,
                'tax_amount' => $invoiceTax,
                'grand_total' => $grandTotal,
                'total_amount' => $grandTotal,
                'balance_amount' => $grandTotal,
            ]);

            return $invoice->load(['items.medicine', 'items.batch', 'customer', 'doctor', 'warehouse']);
        });
    }

    /**
     * Direct Counter Sale (POS):
     * Dispenses medicines over-the-counter with automatic FEFO batch selection, inventory deduction, and instant payment.
     */
    public function createDirectSale(
        Customer $customer,
        StockLocation $location,
        array $data,
        ?int $userId = null
    ): SalesInvoice {
        if (empty($data['items'])) {
            throw new Exception("Direct sale must contain at least one medicine item.");
        }

        return DB::transaction(function () use ($customer, $location, $data, $userId) {
            $invoiceNumber = 'INV-POS-' . date('Ymd') . '-' . strtoupper(Str::random(5));

            $warehouseState = '27';
            $customerState = $customer->state_code ?? '27';
            $isInterState = ($customerState !== $warehouseState);

            $invoice = SalesInvoice::create([
                'tenant_id' => $customer->tenant_id,
                'invoice_number' => $invoiceNumber,
                'customer_id' => $customer->id,
                'doctor_id' => $data['doctor_id'] ?? null,
                'warehouse_id' => $location->id,
                'location_id' => $location->id,
                'invoice_date' => now(),
                'subtotal' => 0.00,
                'discount_amount' => $data['discount_amount'] ?? 0.00,
                'taxable_amount' => 0.00,
                'cgst_amount' => 0.00,
                'sgst_amount' => 0.00,
                'igst_amount' => 0.00,
                'tax_amount' => 0.00,
                'grand_total' => 0.00,
                'total_amount' => 0.00,
                'paid_amount' => 0.00,
                'balance_amount' => 0.00,
                'status' => 'unpaid',
                'payment_status' => 'unpaid',
                'notes' => $data['notes'] ?? 'Over-the-counter dispensary sale',
                'billed_by' => $userId,
            ]);

            $subtotalSum = 0.00;
            $taxableSum = 0.00;
            $cgstSum = 0.00;
            $sgstSum = 0.00;
            $igstSum = 0.00;
            $taxSum = 0.00;

            foreach ($data['items'] as $item) {
                $medId = (int) $item['medicine_id'];
                $qty = (float) $item['quantity'];
                if ($qty <= 0) continue;

                $availableStocks = InventoryStock::where('location_id', $location->id)
                    ->where('quantity', '>', 0)
                    ->whereHas('batch', function ($q) use ($medId, $customer) {
                        $q->where('medicine_id', $medId)
                            ->where('tenant_id', $customer->tenant_id)
                            ->where('status', 'active')
                            ->where('expiry_date', '>', now()->toDateString());
                    })
                    ->join('medicine_batches', 'inventory_stocks.batch_id', '=', 'medicine_batches.id')
                    ->orderBy('medicine_batches.expiry_date', 'asc') // FEFO
                    ->select('inventory_stocks.*')
                    ->get();

                $totalAvailable = $availableStocks->sum('quantity');
                if ($totalAvailable < $qty) {
                    throw new Exception("Insufficient unexpired stock for Medicine #{$medId}. Required: {$qty}, Available: {$totalAvailable}");
                }

                $remaining = $qty;
                foreach ($availableStocks as $stock) {
                    if ($remaining <= 0) break;
                    $batch = MedicineBatch::find($stock->batch_id);
                    $takeQty = min($remaining, (float) $stock->quantity);

                    $this->inventoryService->recordStockOut(
                        batch: $batch,
                        location: $location,
                        quantity: $takeQty,
                        transactionType: 'sale_out',
                        referenceId: $invoice->invoice_number,
                        referenceType: 'sales_invoice',
                        notes: "POS Counter Sale {$invoice->invoice_number} (Batch: {$batch->batch_number}, Exp: {$batch->expiry_date})",
                        userId: $userId
                    );

                    $rate = isset($item['unit_price']) ? (float) $item['unit_price'] : (float) ($batch->selling_price ?? $batch->mrp);
                    $taxPct = isset($item['tax_rate']) ? (float) $item['tax_rate'] : 12.00;
                    $lineSubtotal = round($takeQty * $rate, 2);
                    $lineTaxable = $lineSubtotal;

                    $cgstPct = 0.00;
                    $cgstAmt = 0.00;
                    $sgstPct = 0.00;
                    $sgstAmt = 0.00;
                    $igstPct = 0.00;
                    $igstAmt = 0.00;

                    if ($isInterState) {
                        $igstPct = $taxPct;
                        $igstAmt = round($lineTaxable * ($igstPct / 100), 2);
                    } else {
                        $cgstPct = round($taxPct / 2, 2);
                        $sgstPct = round($taxPct / 2, 2);
                        $cgstAmt = round($lineTaxable * ($cgstPct / 100), 2);
                        $sgstAmt = round($lineTaxable * ($sgstPct / 100), 2);
                    }

                    $lineTax = round($cgstAmt + $sgstAmt + $igstAmt, 2);
                    $lineTotal = round($lineTaxable + $lineTax, 2);

                    SalesInvoiceItem::create([
                        'sales_invoice_id' => $invoice->id,
                        'medicine_id' => $medId,
                        'batch_id' => $batch->id,
                        'unit_id' => $item['unit_id'] ?? null,
                        'quantity' => $takeQty,
                        'rate' => $rate,
                        'unit_price' => $rate,
                        'mrp' => $batch->mrp ?? ($rate * 1.2),
                        'discount_amount' => 0.00,
                        'taxable_amount' => $lineTaxable,
                        'cgst_percentage' => $cgstPct,
                        'cgst_amount' => $cgstAmt,
                        'sgst_percentage' => $sgstPct,
                        'sgst_amount' => $sgstAmt,
                        'igst_percentage' => $igstPct,
                        'igst_amount' => $igstAmt,
                        'tax_rate' => $taxPct,
                        'tax_amount' => $lineTax,
                        'subtotal' => $lineSubtotal,
                        'line_total' => $lineTotal,
                        'total_amount' => $lineTotal,
                    ]);

                    $subtotalSum += $lineSubtotal;
                    $taxableSum += $lineTaxable;
                    $cgstSum += $cgstAmt;
                    $sgstSum += $sgstAmt;
                    $igstSum += $igstAmt;
                    $taxSum += $lineTax;

                    $remaining -= $takeQty;
                }
            }

            $discount = (float) ($data['discount_amount'] ?? 0.00);
            $grandTotal = max(0, round($taxableSum + $taxSum - $discount, 2));

            $invoice->update([
                'subtotal' => $subtotalSum,
                'taxable_amount' => $taxableSum,
                'cgst_amount' => $cgstSum,
                'sgst_amount' => $sgstSum,
                'igst_amount' => $igstSum,
                'tax_amount' => $taxSum,
                'grand_total' => $grandTotal,
                'total_amount' => $grandTotal,
                'balance_amount' => $grandTotal,
            ]);

            // Instant payment recording via unified Payments system
            $paidAmount = isset($data['paid_amount']) ? (float) $data['paid_amount'] : (isset($data['payment_method']) ? $grandTotal : 0.00);
            if ($paidAmount > 0) {
                $this->recordPayment([
                    'tenant_id' => $customer->tenant_id,
                    'party_type' => 'customer',
                    'party_id' => $customer->id,
                    'payment_type' => 'received',
                    'amount' => $paidAmount,
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'reference_number' => $data['transaction_reference'] ?? null,
                    'notes' => 'Settled at POS counter',
                    'allocations' => [
                        [
                            'document_type' => 'sales_invoice',
                            'document_id' => $invoice->id,
                            'allocated_amount' => $paidAmount,
                        ],
                    ],
                ], $userId);
            }

            return $invoice->load(['items.medicine', 'items.batch', 'customer', 'doctor', 'warehouse']);
        });
    }

    /**
     * Process Sales Return with inspection condition:
     * Condition: 'saleable', 'quarantined', 'damaged', 'expired'.
     * Returned medicines should NOT automatically go into sellable inventory unless classified as saleable.
     */
    public function processSalesReturn(
        SalesInvoice $invoice,
        StockLocation $location,
        array $data,
        ?int $userId = null
    ): SalesReturn {
        if (empty($data['items'])) {
            throw new Exception("Sales return must contain at least one returned batch.");
        }

        return DB::transaction(function () use ($invoice, $location, $data, $userId) {
            $returnNumber = $data['return_number'] ?? ('SR-' . date('Ymd') . '-' . strtoupper(Str::random(5)));
            $reason = $data['reason'] ?? 'Customer medicine return';

            $return = SalesReturn::create([
                'tenant_id' => $invoice->tenant_id,
                'customer_id' => $invoice->customer_id,
                'sales_invoice_id' => $invoice->id,
                'return_number' => $returnNumber,
                'return_date' => $data['return_date'] ?? now()->toDateString(),
                'reason' => $reason,
                'subtotal' => 0.00,
                'tax_amount' => 0.00,
                'grand_total' => 0.00,
                'total_amount' => 0.00,
                'status' => 'inspected',
                'received_by' => $userId,
            ]);

            $subtotalSum = 0.00;
            $taxSum = 0.00;

            foreach ($data['items'] as $item) {
                $batchId = (int) $item['batch_id'];
                $qty = (float) $item['quantity'];
                if ($qty <= 0) continue;

                $batch = MedicineBatch::findOrFail($batchId);
                $unitPrice = isset($item['return_rate']) ? (float) $item['return_rate'] : (isset($item['unit_price']) ? (float) $item['unit_price'] : (float) ($batch->selling_price ?? $batch->mrp));
                $lineSubtotal = round($qty * $unitPrice, 2);
                $lineTax = round($lineSubtotal * 0.12, 2);
                $lineTotal = round($lineSubtotal + $lineTax, 2);

                $condition = $item['condition'] ?? 'quarantined'; // saleable, quarantined, damaged, expired

                if ($condition === 'saleable') {
                    // Restock ONLY if inspected and classified as saleable
                    $this->inventoryService->recordStockIn(
                        batch: $batch,
                        location: $location,
                        quantity: $qty,
                        transactionType: 'sale_return',
                        referenceId: $return->return_number,
                        referenceType: 'sales_return',
                        notes: "Restocked saleable return from {$return->return_number} (Invoice: {$invoice->invoice_number})",
                        userId: $userId
                    );
                } else {
                    // Record quarantine/damage audit log WITHOUT increasing sellable inventory
                    StockTransaction::create([
                        'tenant_id' => $invoice->tenant_id,
                        'batch_id' => $batch->id,
                        'location_id' => $location->id,
                        'transaction_type' => 'quarantine_return',
                        'quantity' => $qty,
                        'reference_id' => $return->return_number,
                        'reference_type' => 'sales_return_' . $condition,
                        'notes' => "Returned under [{$condition}] condition - Held in quarantine, not in sellable inventory",
                        'user_id' => $userId,
                    ]);
                }

                SalesReturnItem::create([
                    'sales_return_id' => $return->id,
                    'medicine_id' => $batch->medicine_id,
                    'batch_id' => $batch->id,
                    'location_id' => $location->id,
                    'original_invoice_item_id' => $item['original_invoice_item_id'] ?? null,
                    'quantity' => $qty,
                    'condition' => $condition,
                    'return_rate' => $unitPrice,
                    'unit_price' => $unitPrice,
                    'tax_rate' => 12.00,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                    'total_amount' => $lineTotal,
                    'reason' => $item['reason'] ?? $reason,
                ]);

                $subtotalSum += $lineSubtotal;
                $taxSum += $lineTax;
            }

            $grandTotal = round($subtotalSum + $taxSum, 2);
            $return->update([
                'subtotal' => $subtotalSum,
                'tax_amount' => $taxSum,
                'grand_total' => $grandTotal,
                'total_amount' => $grandTotal,
            ]);

            return $return->load(['items.batch.medicine', 'customer', 'invoice']);
        });
    }

    /**
     * Unified Payment Recording & Allocations.
     * Supports one payment against multiple invoices and partial payments.
     */
    public function recordPayment(array $data, ?int $userId = null): Payment
    {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new Exception("Payment amount must be greater than zero.");
        }

        return DB::transaction(function () use ($data, $amount, $userId) {
            $paymentNumber = $data['payment_number'] ?? ('PAY-' . date('Ymd') . '-' . strtoupper(Str::random(5)));
            $tenantId = $data['tenant_id'] ?? null;

            $payment = Payment::create([
                'tenant_id' => $tenantId,
                'payment_number' => $paymentNumber,
                'party_type' => $data['party_type'], // customer, supplier
                'party_id' => $data['party_id'],
                'payment_type' => $data['payment_type'] ?? 'received', // received, paid, refund, advance
                'payment_date' => $data['payment_date'] ?? now(),
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => $data['status'] ?? 'completed',
                'created_by' => $userId,
            ]);

            if (! empty($data['allocations'])) {
                foreach ($data['allocations'] as $alloc) {
                    $allocAmount = (float) $alloc['allocated_amount'];
                    if ($allocAmount <= 0) continue;

                    PaymentAllocation::create([
                        'tenant_id' => $tenantId,
                        'payment_id' => $payment->id,
                        'document_type' => $alloc['document_type'], // sales_invoice, supplier_invoice
                        'document_id' => $alloc['document_id'],
                        'allocated_amount' => $allocAmount,
                    ]);

                    if ($alloc['document_type'] === 'sales_invoice') {
                        $invoice = SalesInvoice::find($alloc['document_id']);
                        if ($invoice) {
                            $newPaid = round((float) $invoice->paid_amount + $allocAmount, 2);
                            $grandTotal = (float) ($invoice->grand_total ?: $invoice->total_amount);
                            $newBalance = max(0, round($grandTotal - $newPaid, 2));
                            $newStatus = ($newBalance <= 0) ? 'paid' : 'partially_paid';

                            $invoice->update([
                                'paid_amount' => $newPaid,
                                'balance_amount' => $newBalance,
                                'status' => $newStatus,
                                'payment_status' => $newStatus,
                            ]);
                        }
                    } elseif ($alloc['document_type'] === 'supplier_invoice') {
                        $invoice = SupplierInvoice::find($alloc['document_id']);
                        if ($invoice) {
                            $newPaid = round((float) $invoice->paid_amount + $allocAmount, 2);
                            $grandTotal = (float) ($invoice->total_amount);
                            $newStatus = ($newPaid >= $grandTotal) ? 'paid' : 'partially_paid';

                            $invoice->update([
                                'paid_amount' => $newPaid,
                                'payment_status' => $newStatus,
                            ]);
                        }
                    }
                }
            }

            return $payment->load(['allocations', 'user']);
        });
    }

    /**
     * Backward-compatibility wrapper for CustomerPayment
     */
    public function recordCustomerPayment(
        SalesInvoice $invoice,
        array $data,
        ?int $userId = null
    ): CustomerPayment {
        $amount = (float) $data['amount'];

        $this->recordPayment([
            'tenant_id' => $invoice->tenant_id,
            'party_type' => 'customer',
            'party_id' => $invoice->customer_id,
            'payment_type' => 'received',
            'amount' => $amount,
            'payment_method' => $data['payment_method'] ?? 'cash',
            'reference_number' => $data['transaction_reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'allocations' => [
                [
                    'document_type' => 'sales_invoice',
                    'document_id' => $invoice->id,
                    'allocated_amount' => $amount,
                ],
            ],
        ], $userId);

        $paymentNumber = 'CPAY-' . date('Ymd') . '-' . strtoupper(Str::random(5));
        return CustomerPayment::create([
            'tenant_id' => $invoice->tenant_id,
            'customer_id' => $invoice->customer_id,
            'sales_invoice_id' => $invoice->id,
            'payment_number' => $paymentNumber,
            'payment_date' => $data['payment_date'] ?? now()->toDateString(),
            'amount' => $amount,
            'payment_method' => $data['payment_method'] ?? 'cash',
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'received_by' => $userId,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
