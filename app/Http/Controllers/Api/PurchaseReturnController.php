<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseReturn;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Services\PurchaseWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PurchaseReturnController extends Controller
{
    public function __construct(
        protected PurchaseWorkflowService $purchaseWorkflowService
    ) {}

    /**
     * Display a listing of purchase returns.
     */
    public function index(Request $request): JsonResponse
    {
        $query = PurchaseReturn::with([
            'supplier:id,name,code',
            'invoice:id,invoice_number,total_amount',
            'items.batch.medicine:id,name,generic_name,strength',
            'items.location:id,name',
            'user:id,name',
        ]);

        if ($supplierId = $request->query('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $returns = $query->latest('return_date')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'purchase_returns' => $returns,
            ],
        ], 200);
    }

    /**
     * Store a newly created purchase return with automatic inventory deduction.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'location_id' => ['required', 'exists:stock_locations,id'],
            'supplier_invoice_id' => ['nullable', 'exists:supplier_invoices,id'],
            'return_date' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.batch_id' => ['required', 'exists:medicine_batches,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier = Supplier::findOrFail($request->supplier_id);
        $location = StockLocation::findOrFail($request->location_id);

        try {
            $return = $this->purchaseWorkflowService->createPurchaseReturn(
                supplier: $supplier,
                location: $location,
                data: $request->all(),
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Purchase return processed successfully and inventory stock reduced.',
                'data' => [
                    'purchase_return' => $return,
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
     * Display the specified purchase return.
     */
    public function show(PurchaseReturn $purchaseReturn): JsonResponse
    {
        $purchaseReturn->load([
            'supplier',
            'invoice',
            'items.batch.medicine',
            'items.location',
            'user:id,name,email',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'purchase_return' => $purchaseReturn,
            ],
        ], 200);
    }
}
