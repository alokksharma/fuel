<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockAdjustment;
use App\Services\InventoryService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StockAdjustmentController extends Controller
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    /**
     * Display a listing of stock adjustments.
     */
    public function index(Request $request): JsonResponse
    {
        $adjustments = StockAdjustment::with([
            'user:id,name',
            'items.batch.medicine:id,name',
            'items.location:id,name',
        ])
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => [
                'adjustments' => $adjustments,
            ],
        ], 200);
    }

    /**
     * Store and execute a new stock adjustment.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'reason' => ['required', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.batch_id' => ['required', 'exists:medicine_batches,id'],
            'items.*.location_id' => ['required', 'exists:stock_locations,id'],
            'items.*.adjustment_type' => ['required', 'string', 'in:add,subtract'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $adjustment = $this->inventoryService->adjustStock(
                $request->input('items'),
                $request->input('reason'),
                $request->user()?->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Stock adjustment completed successfully',
                'data' => [
                    'adjustment' => $adjustment,
                ],
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Stock adjustment failed: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Display the specified stock adjustment.
     */
    public function show(StockAdjustment $stockAdjustment): JsonResponse
    {
        $stockAdjustment->load([
            'user:id,name,email',
            'items.batch.medicine',
            'items.location',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'adjustment' => $stockAdjustment,
            ],
        ], 200);
    }
}
