<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Services\SalesWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function __construct(
        protected SalesWorkflowService $salesWorkflowService
    ) {}

    /**
     * Display a listing of payments.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['allocations', 'user'])->latest('payment_date');

        if ($partyType = $request->query('party_type')) {
            $query->where('party_type', $partyType);
        }

        if ($paymentType = $request->query('payment_type')) {
            $query->where('payment_type', $paymentType);
        }

        if ($partyId = $request->query('party_id')) {
            $query->where('party_id', $partyId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $payments = $request->boolean('all') ? $query->get() : $query->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'payments' => $payments,
            ],
        ], 200);
    }

    /**
     * Record a payment and allocate against invoices.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'party_type' => ['required', 'string', 'in:customer,supplier'],
            'party_id' => ['required', 'integer'],
            'payment_type' => ['required', 'string', 'in:received,paid,refund,advance'],
            'payment_date' => ['nullable', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:50'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.document_type' => ['required_with:allocations', 'string', 'in:sales_invoice,supplier_invoice,sales_return,purchase_return'],
            'allocations.*.document_id' => ['required_with:allocations', 'integer'],
            'allocations.*.allocated_amount' => ['required_with:allocations', 'numeric', 'min:0.01'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $payment = $this->salesWorkflowService->recordPayment($request->all(), $request->user()?->id);

            return response()->json([
                'success' => true,
                'message' => 'Payment recorded and allocated successfully.',
                'data' => [
                    'payment' => $payment,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Display the specified payment.
     */
    public function show(Payment $payment): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'payment' => $payment->load(['allocations', 'user']),
            ],
        ], 200);
    }
}
