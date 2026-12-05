<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\StockLocation;
use App\Services\SalesWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SalesOrderController extends Controller
{
    public function __construct(
        protected SalesWorkflowService $salesWorkflowService
    ) {}

    /**
     * Display a listing of sales orders.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SalesOrder::with(['customer:id,name,code,phone', 'doctor:id,name,specialization', 'items.medicine:id,name,generic_name,medicine_type,strength']);

        if ($customerId = $request->query('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->latest('order_date')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'sales_orders' => $orders,
            ],
        ], 200);
    }

    /**
     * Store a newly created sales order.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => ['required', 'exists:customers,id'],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'order_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.quantity_ordered' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $customer = Customer::findOrFail($request->customer_id);

        try {
            $order = $this->salesWorkflowService->createSalesOrder(
                customer: $customer,
                data: $request->all(),
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Sales order created successfully.',
                'data' => [
                    'sales_order' => $order,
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
     * Generate Sales Invoice from Order (triggers FEFO batch allocation & inventory deduction).
     */
    public function generateInvoice(Request $request, SalesOrder $salesOrder): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'location_id' => ['required', 'exists:stock_locations,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $location = StockLocation::findOrFail($request->location_id);

        try {
            $invoice = $this->salesWorkflowService->generateInvoiceFromOrder(
                order: $salesOrder,
                location: $location,
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Invoice generated and stock successfully deducted using FEFO batch selection.',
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
     * Display the specified sales order.
     */
    public function show(SalesOrder $salesOrder): JsonResponse
    {
        $salesOrder->load([
            'customer',
            'doctor',
            'items.medicine',
            'invoices.items.batch',
            'user:id,name,email',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'sales_order' => $salesOrder,
            ],
        ], 200);
    }
}
