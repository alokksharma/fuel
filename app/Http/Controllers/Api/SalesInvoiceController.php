<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\StockLocation;
use App\Services\SalesWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SalesInvoiceController extends Controller
{
    public function __construct(
        protected SalesWorkflowService $salesWorkflowService
    ) {}

    /**
     * Display a listing of sales invoices.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SalesInvoice::with([
            'customer:id,name,code,phone',
            'doctor:id,name',
            'location:id,name,code',
            'salesOrder:id,order_number',
            'items.medicine:id,name,generic_name,medicine_type,strength',
            'items.batch:id,batch_number,expiry_date',
            'payments:id,sales_invoice_id,payment_number,amount,payment_method,payment_date',
        ]);

        if ($customerId = $request->query('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($status = $request->query('payment_status')) {
            $query->where('payment_status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->latest('invoice_date')->paginate(15);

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
     * Direct Over-the-counter Counter Sale (POS).
     * Automatically prioritizes batches with earliest expiry dates (FEFO) and deducts inventory.
     */
    public function counterSale(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => ['required', 'exists:customers,id'],
            'location_id' => ['required', 'exists:stock_locations,id'],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'in:cash,upi,card,bank_transfer'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customer = Customer::findOrFail($request->customer_id);
        $location = StockLocation::findOrFail($request->location_id);

        try {
            $invoice = $this->salesWorkflowService->createDirectSale(
                customer: $customer,
                location: $location,
                data: $request->all(),
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Counter sale processed successfully. Inventory deducted according to FEFO.',
                'data' => [
                    'invoice' => $invoice,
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
     * Display the specified invoice.
     */
    public function show(SalesInvoice $salesInvoice): JsonResponse
    {
        $salesInvoice->load([
            'customer.addresses',
            'doctor',
            'location',
            'salesOrder',
            'items.medicine',
            'items.batch',
            'payments.user:id,name',
            'user:id,name,email',
        ]);

        $salesInvoice->append('balance_due');

        return response()->json([
            'success' => true,
            'data' => [
                'invoice' => $salesInvoice,
            ],
        ], 200);
    }
}
