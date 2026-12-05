<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseWorkflowService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create a new Purchase Order with ordered products and calculated totals.
     *
     * @param  array{
     *     order_date?: string,
     *     expected_delivery_date?: string,
     *     po_number?: string,
     *     status?: string,
     *     notes?: string,
     *     items: array<array{
     *         medicine_id: int,
     *         quantity_ordered: int,
     *         unit_price: float,
     *         tax_rate?: float
     *     }>
     * }  $data
     */
    public function createPurchaseOrder(Supplier $supplier, array $data, ?int $userId = null): PurchaseOrder
    {
        if (empty($data['items'])) {
            throw new Exception("A purchase order must contain at least one line item.");
        }

        return DB::transaction(function () use ($supplier, $data, $userId) {
            $poNumber = $data['po_number'] ?? ('PO-' . date('Ymd') . '-' . strtoupper(Str::random(5)));

            $purchaseOrder = PurchaseOrder::create([
                'tenant_id' => $supplier->tenant_id,
                'supplier_id' => $supplier->id,
                'po_number' => $poNumber,
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => $data['status'] ?? 'ordered',
                'subtotal' => 0.00,
                'tax_amount' => 0.00,
                'total_amount' => 0.00,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $subtotalSum = 0.00;
            $taxAmountSum = 0.00;

            foreach ($data['items'] as $item) {
                $qty = (int) $item['quantity_ordered'];
                if ($qty <= 0) {
                    throw new Exception("Ordered quantity must be greater than zero.");
                }

                $unitPrice = (float) $item['unit_price'];
                $taxRate = isset($item['tax_rate']) ? (float) $item['tax_rate'] : 12.00; // standard pharma GST 12%

                $lineSubtotal = round($qty * $unitPrice, 2);
                $lineTax = round($lineSubtotal * ($taxRate / 100), 2);
                $lineTotal = round($lineSubtotal + $lineTax, 2);

                PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'medicine_id' => $item['medicine_id'],
                    'quantity_ordered' => $qty,
                    'quantity_received' => 0,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'subtotal' => $lineSubtotal,
                    'total_amount' => $lineTotal,
                ]);

                $subtotalSum += $lineSubtotal;
                $taxAmountSum += $lineTax;
            }

            $purchaseOrder->update([
                'subtotal' => $subtotalSum,
                'tax_amount' => $taxAmountSum,
                'total_amount' => round($subtotalSum + $taxAmountSum, 2),
            ]);

            return $purchaseOrder->load(['items.medicine', 'supplier']);
        });
    }

    /**
     * Process Goods Received Note (GRN):
     * Workflow: Goods Received (GRN) -> Batch & Expiry Entry -> Inventory Stock Increase -> Supplier Invoice Generation.
     *
     * @param  array{
     *     grn_number?: string,
     *     delivery_challan_number?: string,
     *     received_date?: string,
     *     invoice_number?: string,
     *     invoice_date?: string,
     *     due_date?: string,
     *     notes?: string,
     *     items: array<array{
     *         purchase_order_item_id?: int,
     *         medicine_id: int,
     *         batch_number: string,
     *         manufacturing_date?: string,
     *         expiry_date: string,
     *         quantity_received: int,
     *         mrp: float,
     *         purchase_price: float,
     *         selling_price?: float,
     *         tax_rate?: float
     *     }>
     * }  $data
     */
    public function receiveGoods(
        PurchaseOrder $purchaseOrder,
        StockLocation $location,
        array $data,
        ?int $userId = null
    ): GoodsReceipt {
        if ($purchaseOrder->status === 'cancelled') {
            throw new Exception("Cannot receive goods against a cancelled purchase order.");
        }

        if (empty($data['items'])) {
            throw new Exception("GRN must include at least one received batch item.");
        }

        return DB::transaction(function () use ($purchaseOrder, $location, $data, $userId) {
            $grnNumber = $data['grn_number'] ?? ('GRN-' . date('Ymd') . '-' . strtoupper(Str::random(5)));
            $receivedDate = $data['received_date'] ?? now()->toDateString();

            // 1. Create Goods Receipt (GRN) Master
            $goodsReceipt = GoodsReceipt::create([
                'tenant_id' => $purchaseOrder->tenant_id,
                'purchase_order_id' => $purchaseOrder->id,
                'supplier_id' => $purchaseOrder->supplier_id,
                'location_id' => $location->id,
                'grn_number' => $grnNumber,
                'delivery_challan_number' => $data['delivery_challan_number'] ?? null,
                'received_date' => $receivedDate,
                'received_by' => $userId,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
            ]);

            $invoiceSubtotal = 0.00;
            $invoiceTaxAmount = 0.00;

            // 2. Process each item: Batch & Expiry Entry + Stock Increase
            foreach ($data['items'] as $item) {
                $qtyReceived = (int) $item['quantity_received'];
                if ($qtyReceived <= 0) {
                    continue;
                }

                $medicineId = (int) $item['medicine_id'];
                $batchNumber = trim($item['batch_number']);
                $mfgDate = $item['manufacturing_date'] ?? null;
                $expiryDate = $item['expiry_date'];
                $mrp = (float) $item['mrp'];
                $purchasePrice = (float) $item['purchase_price'];
                $sellingPrice = isset($item['selling_price']) ? (float) $item['selling_price'] : round($mrp * 0.90, 2);

                // Upsert batch record
                $batch = MedicineBatch::firstOrCreate(
                    [
                        'tenant_id' => $purchaseOrder->tenant_id,
                        'medicine_id' => $medicineId,
                        'batch_number' => $batchNumber,
                    ],
                    [
                        'manufacturing_date' => $mfgDate,
                        'expiry_date' => $expiryDate,
                        'mrp' => $mrp,
                        'purchase_price' => $purchasePrice,
                        'selling_price' => $sellingPrice,
                        'status' => 'active',
                    ]
                );

                if (! $batch->wasRecentlyCreated) {
                    $batch->update([
                        'expiry_date' => $expiryDate,
                        'mrp' => $mrp,
                        'purchase_price' => $purchasePrice,
                        'selling_price' => $sellingPrice,
                        'status' => 'active',
                    ]);
                }

                // Increase physical stock at designated location
                $this->inventoryService->recordStockIn(
                    batch: $batch,
                    location: $location,
                    quantity: $qtyReceived,
                    transactionType: 'purchase_in',
                    referenceId: $goodsReceipt->grn_number,
                    referenceType: 'goods_receipt',
                    notes: "Stock in via GRN {$goodsReceipt->grn_number} for PO {$purchaseOrder->po_number}",
                    userId: $userId
                );

                // Create Goods Receipt Item
                $poItemId = $item['purchase_order_item_id'] ?? null;
                if (! $poItemId) {
                    $matchingPoItem = $purchaseOrder->items()->where('medicine_id', $medicineId)->first();
                    $poItemId = $matchingPoItem?->id;
                }

                GoodsReceiptItem::create([
                    'goods_receipt_id' => $goodsReceipt->id,
                    'purchase_order_item_id' => $poItemId,
                    'medicine_id' => $medicineId,
                    'batch_id' => $batch->id,
                    'batch_number' => $batchNumber,
                    'manufacturing_date' => $mfgDate,
                    'expiry_date' => $expiryDate,
                    'quantity_received' => $qtyReceived,
                    'mrp' => $mrp,
                    'purchase_price' => $purchasePrice,
                    'selling_price' => $sellingPrice,
                ]);

                // Update Purchase Order Item quantity received
                if ($poItemId) {
                    $poItem = PurchaseOrderItem::find($poItemId);
                    if ($poItem) {
                        $poItem->increment('quantity_received', $qtyReceived);
                    }
                }

                // Tally invoice figures
                $itemSubtotal = round($qtyReceived * $purchasePrice, 2);
                $taxRate = isset($item['tax_rate']) ? (float) $item['tax_rate'] : 12.00;
                $itemTax = round($itemSubtotal * ($taxRate / 100), 2);

                $invoiceSubtotal += $itemSubtotal;
                $invoiceTaxAmount += $itemTax;
            }

            // 3. Update Purchase Order Status
            $purchaseOrder->refresh();
            $totalOrdered = (int) $purchaseOrder->items()->sum('quantity_ordered');
            $totalReceived = (int) $purchaseOrder->items()->sum('quantity_received');

            if ($totalReceived >= $totalOrdered && $totalOrdered > 0) {
                $purchaseOrder->update(['status' => 'received']);
            } elseif ($totalReceived > 0) {
                $purchaseOrder->update(['status' => 'partially_received']);
            }

            // 4. Automatically generate Supplier Bill / Invoice
            $invoiceNumber = $data['invoice_number'] ?? ('INV-' . date('Ymd') . '-' . strtoupper(Str::random(5)));
            $invoiceDate = $data['invoice_date'] ?? $receivedDate;
            $paymentTerms = $purchaseOrder->supplier->payment_terms_days ?? 30;
            $dueDate = $data['due_date'] ?? Carbon::parse($invoiceDate)->addDays($paymentTerms)->toDateString();
            $totalAmount = round($invoiceSubtotal + $invoiceTaxAmount, 2);

            SupplierInvoice::create([
                'tenant_id' => $purchaseOrder->tenant_id,
                'supplier_id' => $purchaseOrder->supplier_id,
                'purchase_order_id' => $purchaseOrder->id,
                'goods_receipt_id' => $goodsReceipt->id,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'subtotal' => $invoiceSubtotal,
                'tax_amount' => $invoiceTaxAmount,
                'discount_amount' => 0.00,
                'total_amount' => $totalAmount,
                'paid_amount' => 0.00,
                'payment_status' => 'unpaid',
                'notes' => "Auto-generated from GRN {$goodsReceipt->grn_number}",
            ]);

            return $goodsReceipt->load([
                'items.medicine',
                'items.batch',
                'supplier',
                'location',
                'purchaseOrder',
                'invoice',
            ]);
        });
    }

    /**
     * Record payment to a supplier against an invoice.
     *
     * @param  array{
     *     amount: float,
     *     payment_date?: string,
     *     payment_method: string,
     *     transaction_reference?: string,
     *     notes?: string
     * }  $data
     */
    public function recordSupplierPayment(
        SupplierInvoice $invoice,
        array $data,
        ?int $userId = null
    ): SupplierPayment {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new Exception("Payment amount must be greater than zero.");
        }

        $balanceDue = $invoice->balance_due;
        if ($amount > ($balanceDue + 0.01)) {
            throw new Exception("Payment amount (₹{$amount}) cannot exceed the invoice balance due (₹{$balanceDue}).");
        }

        return DB::transaction(function () use ($invoice, $amount, $data, $userId) {
            $paymentNumber = 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(5));

            $payment = SupplierPayment::create([
                'tenant_id' => $invoice->tenant_id,
                'supplier_id' => $invoice->supplier_id,
                'supplier_invoice_id' => $invoice->id,
                'payment_number' => $paymentNumber,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'paid_by' => $userId,
                'notes' => $data['notes'] ?? null,
            ]);

            // Update Invoice paid_amount & status
            $newPaidAmount = round((float) $invoice->paid_amount + $amount, 2);
            $newStatus = ($newPaidAmount >= (float) $invoice->total_amount) ? 'paid' : 'partially_paid';

            $invoice->update([
                'paid_amount' => $newPaidAmount,
                'payment_status' => $newStatus,
            ]);

            return $payment->load(['supplier', 'invoice']);
        });
    }

    /**
     * Record a Purchase Return:
     * Workflow: Deducts batch inventory at location via InventoryService::recordStockOut & logs return.
     *
     * @param  array{
     *     supplier_invoice_id?: int,
     *     return_date?: string,
     *     reason: string,
     *     items: array<array{
     *         batch_id: int,
     *         quantity: int,
     *         unit_price?: float,
     *         tax_rate?: float,
     *         reason?: string
     *     }>
     * }  $data
     */
    public function createPurchaseReturn(
        Supplier $supplier,
        StockLocation $location,
        array $data,
        ?int $userId = null
    ): PurchaseReturn {
        if (empty($data['items'])) {
            throw new Exception("Purchase return must contain at least one returned batch.");
        }

        return DB::transaction(function () use ($supplier, $location, $data, $userId) {
            $returnNumber = 'PR-' . date('Ymd') . '-' . strtoupper(Str::random(5));
            $returnDate = $data['return_date'] ?? now()->toDateString();
            $reason = $data['reason'] ?? 'Returned to supplier';

            $purchaseReturn = PurchaseReturn::create([
                'tenant_id' => $supplier->tenant_id,
                'supplier_id' => $supplier->id,
                'supplier_invoice_id' => $data['supplier_invoice_id'] ?? null,
                'warehouse_id' => $location->id,
                'return_number' => $returnNumber,
                'return_date' => $returnDate,
                'status' => 'completed',
                'subtotal' => 0.00,
                'tax_amount' => 0.00,
                'grand_total' => 0.00,
                'total_amount' => 0.00,
                'reason' => $reason,
                'created_by' => $userId,
            ]);

            $subtotalSum = 0.00;
            $taxSum = 0.00;

            foreach ($data['items'] as $item) {
                $batchId = (int) $item['batch_id'];
                $qty = (float) $item['quantity'];
                if ($qty <= 0) {
                    throw new Exception("Returned quantity must be greater than zero.");
                }

                $batch = MedicineBatch::findOrFail($batchId);
                $unitPrice = isset($item['rate']) ? (float) $item['rate'] : (isset($item['unit_price']) ? (float) $item['unit_price'] : (float) $batch->purchase_price);
                $taxRate = isset($item['tax_rate']) ? (float) $item['tax_rate'] : 0.00;

                $lineSubtotal = round($qty * $unitPrice, 2);
                $lineTax = round($lineSubtotal * ($taxRate / 100), 2);
                $lineTotal = round($lineSubtotal + $lineTax, 2);

                // Reduce inventory stock at location with immutable transaction log
                $this->inventoryService->recordStockOut(
                    batch: $batch,
                    location: $location,
                    quantity: $qty,
                    transactionType: 'purchase_return',
                    referenceId: $purchaseReturn->return_number,
                    referenceType: 'purchase_return',
                    notes: "Purchase Return {$purchaseReturn->return_number} to {$supplier->name}: {$reason}",
                    userId: $userId
                );

                PurchaseReturnItem::create([
                    'purchase_return_id' => $purchaseReturn->id,
                    'medicine_id' => $batch->medicine_id,
                    'batch_id' => $batch->id,
                    'location_id' => $location->id,
                    'quantity' => $qty,
                    'rate' => $unitPrice,
                    'unit_price' => $unitPrice,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                    'total_amount' => $lineTotal,
                    'reason' => $item['reason'] ?? $reason,
                ]);

                $subtotalSum += $lineSubtotal;
                $taxSum += $lineTax;
            }

            $grandTotal = round($subtotalSum + $taxSum, 2);
            $purchaseReturn->update([
                'subtotal' => $subtotalSum,
                'tax_amount' => $taxSum,
                'grand_total' => $grandTotal,
                'total_amount' => $grandTotal,
            ]);

            return $purchaseReturn->load(['items.batch.medicine', 'supplier', 'invoice']);
        });
    }
}
