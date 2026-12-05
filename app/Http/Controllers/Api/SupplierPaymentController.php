<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Services\PurchaseWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SupplierPaymentController extends Controller
{
    public function __construct(
        protected PurchaseWorkflowService $purchaseWorkflowService
    ) {}

    /**
     * Display a listing of supplier payments.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SupplierPayment::with([
            'supplier:id,name,code',
            'invoice:id,invoice_number,total_amount,paid_amount,payment_status',
            'user:id,name',
        ]);

        if ($supplierId = $request->query('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($invoiceId = $request->query('supplier_invoice_id')) {
            $query->where('supplier_invoice_id', $invoiceId);
        }

        if ($method = $request->query('payment_method')) {
            $query->where('payment_method', $method);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $payments = $query->latest('payment_date')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'payments' => $payments,
            ],
        ], 200);
    }

    /**
     * Store a newly created supplier payment against an invoice.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_invoice_id' => ['required', 'exists:supplier_invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['required', 'string', 'in:bank_transfer,cheque,upi,cash,neft,rtgs'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $invoice = SupplierInvoice::findOrFail($request->supplier_invoice_id);

        try {
            $payment = $this->purchaseWorkflowService->recordSupplierPayment(
                invoice: $invoice,
                data: $request->all(),
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment recorded successfully.',
                'data' => [
                    'payment' => $payment,
                ],
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Display the specified payment.
     */
    public function show(SupplierPayment $supplierPayment): JsonResponse
    {
        $supplierPayment->load([
            'supplier',
            'invoice.purchaseOrder',
            'user:id,name,email',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'payment' => $supplierPayment,
            ],
        ], 200);
    }
}
