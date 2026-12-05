<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockLocation;
use App\Models\StockTransfer;
use App\Services\InventoryService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StockTransferController extends Controller
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    /**
     * Display a listing of stock transfers.
     */
    public function index(Request $request): JsonResponse
    {
        $transfers = StockTransfer::with([
            'fromLocation:id,name',
            'toLocation:id,name',
            'user:id,name',
            'items.batch.medicine:id,name',
        ])
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => [
                'transfers' => $transfers,
            ],
        ], 200);
    }

    /**
     * Store and execute a new stock transfer between locations.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'from_location_id' => ['required', 'exists:stock_locations,id'],
            'to_location_id' => ['required', 'exists:stock_locations,id', 'different:from_location_id'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.batch_id' => ['required', 'exists:medicine_batches,id'],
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
            $fromLocation = StockLocation::findOrFail($request->input('from_location_id'));
            $toLocation = StockLocation::findOrFail($request->input('to_location_id'));

            $transfer = $this->inventoryService->transferStock(
                $fromLocation,
                $toLocation,
                $request->input('items'),
                $request->input('notes'),
                $request->user()?->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Stock transfer completed successfully',
                'data' => [
                    'transfer' => $transfer,
                ],
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Stock transfer failed: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Display the specified stock transfer.
     */
    public function show(StockTransfer $stockTransfer): JsonResponse
    {
        $stockTransfer->load([
            'fromLocation',
            'toLocation',
            'user:id,name,email',
            'items.batch.medicine',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'transfer' => $stockTransfer,
            ],
        ], 200);
    }
}
