<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\StockLocation;
use App\Services\SalesWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SalesReturnController extends Controller
{
    public function __construct(
        protected SalesWorkflowService $salesWorkflowService
    ) {}

    /**
     * Display a listing of sales returns.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SalesReturn::with([
            'customer:id,name,code',
            'invoice:id,invoice_number,total_amount',
            'items.batch.medicine:id,name,generic_name,strength',
            'items.location:id,name',
            'user:id,name',
        ]);

        if ($customerId = $request->query('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        $returns = $query->latest('return_date')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'sales_returns' => $returns,
            ],
        ], 200);
    }

    /**
     * Store a newly created sales return with automatic batch restocking.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'sales_invoice_id' => ['required', 'exists:sales_invoices,id'],
            'location_id' => ['required', 'exists:stock_locations,id'],
            'reason' => ['required', 'string', 'max:500'],
            'return_date' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.batch_id' => ['required', 'exists:medicine_batches,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $invoice = SalesInvoice::findOrFail($request->sales_invoice_id);
        $location = StockLocation::findOrFail($request->location_id);

        try {
            $return = $this->salesWorkflowService->processSalesReturn(
                invoice: $invoice,
                location: $location,
                data: $request->all(),
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Sales return processed successfully and medicine batches restocked.',
                'data' => [
                    'sales_return' => $return,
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
     * Display the specified return.
     */
    public function show(SalesReturn $salesReturn): JsonResponse
    {
        $salesReturn->load(['customer', 'invoice', 'items.batch.medicine', 'items.location', 'user:id,name,email']);

        return response()->json([
            'success' => true,
            'data' => [
                'sales_return' => $salesReturn,
            ],
        ], 200);
    }
}
