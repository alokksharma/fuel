<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupplierInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierInvoiceController extends Controller
{
    /**
     * Display a listing of supplier bills/invoices.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SupplierInvoice::with([
            'supplier:id,name,code,gstin',
            'purchaseOrder:id,po_number',
            'goodsReceipt:id,grn_number',
            'payments:id,supplier_invoice_id,payment_number,amount,payment_date',
        ]);

        if ($supplierId = $request->query('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($status = $request->query('payment_status')) {
            $query->where('payment_status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->latest('invoice_date')->paginate(15);

        // Append computed balance_due to each invoice model
        $invoices->getCollection()->transform(function ($invoice) {
            $invoice->append('balance_due');
            return $invoice;
        });

        return response()->json([
            'success' => true,
            'data' => [
                'invoices' => $invoices,
            ],
        ], 200);
    }

    /**
     * Display the specified supplier invoice.
     */
    public function show(SupplierInvoice $supplierInvoice): JsonResponse
    {
        $supplierInvoice->load([
            'supplier',
            'purchaseOrder.items.medicine',
            'goodsReceipt.items.medicine',
            'payments.user:id,name',
        ]);

        $supplierInvoice->append('balance_due');

        return response()->json([
            'success' => true,
            'data' => [
                'invoice' => $supplierInvoice,
            ],
        ], 200);
    }
}
