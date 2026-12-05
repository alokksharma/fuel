<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PurchaseOrderController extends Controller
{
    public function __construct(
        protected PurchaseWorkflowService $purchaseWorkflowService
    ) {}

    /**
     * Display a listing of purchase orders.
     */
    public function index(Request $request): JsonResponse
    {
        $query = PurchaseOrder::with(['supplier:id,name,code,phone,city', 'items.medicine:id,name,generic_name,medicine_type,strength']);

        if ($supplierId = $request->query('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'purchase_orders' => $orders,
            ],
        ], 200);
    }

    /**
     * Store a newly created purchase order.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'order_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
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

        $supplier = Supplier::findOrFail($request->supplier_id);

        try {
            $po = $this->purchaseWorkflowService->createPurchaseOrder(
                supplier: $supplier,
                data: $request->all(),
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Purchase order created successfully.',
                'data' => [
                    'purchase_order' => $po,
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
     * Display the specified purchase order with all items and received status.
     */
    public function show(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $purchaseOrder->load([
            'supplier',
            'items.medicine',
            'goodsReceipts.items.batch',
            'invoices.payments',
            'user:id,name,email',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'purchase_order' => $purchaseOrder,
            ],
        ], 200);
    }

    /**
     * Cancel an unreceived purchase order.
     */
    public function cancel(PurchaseOrder $purchaseOrder): JsonResponse
    {
        if (in_array($purchaseOrder->status, ['received', 'partially_received'])) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel a purchase order that has already received inventory shipments.',
            ], 400);
        }

        $purchaseOrder->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Purchase order cancelled successfully.',
            'data' => [
                'purchase_order' => $purchaseOrder,
            ],
        ], 200);
    }
}
