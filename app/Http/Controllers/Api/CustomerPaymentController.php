<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerPayment;
use App\Models\SalesInvoice;
use App\Services\SalesWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerPaymentController extends Controller
{
    public function __construct(
        protected SalesWorkflowService $salesWorkflowService
    ) {}

    /**
     * Display a listing of customer payments.
     */
    public function index(Request $request): JsonResponse
    {
        $query = CustomerPayment::with([
            'customer:id,name,code,phone',
            'invoice:id,invoice_number,total_amount,paid_amount,payment_status',
            'user:id,name',
        ]);

        if ($customerId = $request->query('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($invoiceId = $request->query('sales_invoice_id')) {
            $query->where('sales_invoice_id', $invoiceId);
        }

        if ($method = $request->query('payment_method')) {
            $query->where('payment_method', $method);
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
     * Record a customer payment against an invoice.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'sales_invoice_id' => ['required', 'exists:sales_invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'in:cash,upi,card,bank_transfer'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $invoice = SalesInvoice::findOrFail($request->sales_invoice_id);

        try {
            $payment = $this->salesWorkflowService->recordCustomerPayment(
                invoice: $invoice,
                data: $request->all(),
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Customer payment recorded successfully.',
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
    public function show(CustomerPayment $customerPayment): JsonResponse
    {
        $customerPayment->load(['customer', 'invoice', 'user:id,name,email']);

        return response()->json([
            'success' => true,
            'data' => [
                'payment' => $customerPayment,
            ],
        ], 200);
    }
}
