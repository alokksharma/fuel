<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\StockLocation;
use App\Services\PurchaseWorkflowService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GoodsReceiptController extends Controller
{
    public function __construct(
        protected PurchaseWorkflowService $purchaseWorkflowService
    ) {}

    /**
     * Display a listing of Goods Received Notes (GRNs).
     */
    public function index(Request $request): JsonResponse
    {
        $query = GoodsReceipt::with([
            'supplier:id,name,code',
            'location:id,name,code',
            'purchaseOrder:id,po_number,status',
            'invoice:id,invoice_number,total_amount,payment_status',
            'items.medicine:id,name,generic_name,medicine_type,strength',
            'items.batch:id,batch_number,expiry_date',
        ]);

        if ($supplierId = $request->query('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }

        if ($poId = $request->query('purchase_order_id')) {
            $query->where('purchase_order_id', $poId);
        }

        if ($locationId = $request->query('location_id')) {
            $query->where('location_id', $locationId);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('grn_number', 'like', "%{$search}%")
                    ->orWhere('delivery_challan_number', 'like', "%{$search}%");
            });
        }

        $receipts = $query->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'goods_receipts' => $receipts,
            ],
        ], 200);
    }

    /**
     * Store a newly created GRN (Goods Received Note).
     * Automatically completes batch creation, inventory stock increase, and supplier invoice generation.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'purchase_order_id' => ['required', 'exists:purchase_orders,id'],
            'location_id' => ['required', 'exists:stock_locations,id'],
            'delivery_challan_number' => ['nullable', 'string', 'max:100'],
            'received_date' => ['nullable', 'date'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'exists:medicines,id'],
            'items.*.purchase_order_item_id' => ['nullable', 'exists:purchase_order_items,id'],
            'items.*.batch_number' => ['required', 'string', 'max:50'],
            'items.*.manufacturing_date' => ['nullable', 'date'],
            'items.*.expiry_date' => ['required', 'date'],
            'items.*.quantity_received' => ['required', 'integer', 'min:1'],
            'items.*.mrp' => ['required', 'numeric', 'min:0'],
            'items.*.purchase_price' => ['required', 'numeric', 'min:0'],
            'items.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $purchaseOrder = PurchaseOrder::findOrFail($request->purchase_order_id);
        $location = StockLocation::findOrFail($request->location_id);

        try {
            $grn = $this->purchaseWorkflowService->receiveGoods(
                purchaseOrder: $purchaseOrder,
                location: $location,
                data: $request->all(),
                userId: auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Goods received note (GRN) created successfully. Inventory stock increased and invoice generated.',
                'data' => [
                    'goods_receipt' => $grn,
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
     * Display the specified Goods Received Note.
     */
    public function show(GoodsReceipt $goodsReceipt): JsonResponse
    {
        $goodsReceipt->load([
            'supplier',
            'location',
            'purchaseOrder.items.medicine',
            'items.medicine',
            'items.batch',
            'invoice.payments',
            'user:id,name,email',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'goods_receipt' => $goodsReceipt,
            ],
        ], 200);
    }
}
