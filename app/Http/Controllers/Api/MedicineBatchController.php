<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\StockLocation;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MedicineBatchController extends Controller
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    /**
     * Display a listing of medicine batches with expiry and stock tracking.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MedicineBatch::with([
            'medicine:id,name,generic_name,medicine_type,strength',
            'stocks.location:id,name,code',
        ]);

        // Filter by Medicine ID
        if ($request->filled('medicine_id')) {
            $query->where('medicine_id', $request->query('medicine_id'));
        }

        // Search by Batch Number
        if ($search = $request->query('search')) {
            $query->where('batch_number', 'like', "%{$search}%");
        }

        // Filter by Expiry Status
        $status = $request->query('expiry_status');
        if ($status === 'expired') {
            $query->expired();
        } elseif ($status === 'near_expiry') {
            $days = (int) $request->query('days', 90);
            $query->nearExpiry($days);
        } elseif ($status === 'active') {
            $query->active();
        }

        // FEFO Order by default
        $batches = $query->fefo()->paginate((int) $request->query('per_page', 25));

        // Append computed stock and expiry indicators to each batch
        $batches->getCollection()->transform(function ($batch) {
            $batch->total_quantity = $batch->total_quantity;
            $batch->is_expired = $batch->is_expired;
            $batch->is_near_expiry = $batch->is_near_expiry;
            $batch->days_to_expiry = $batch->days_to_expiry;

            return $batch;
        });

        $tenant = app(\App\Services\TenantManager::class)->getTenant();

        return response()->json([
            'success' => true,
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ] : null,
            'data' => [
                'batches' => $batches,
            ],
        ], 200);
    }

    /**
     * Store a newly created batch (and optionally inject initial stock).
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'medicine_id' => ['required', 'exists:medicines,id'],
            'batch_number' => ['required', 'string', 'max:100'],
            'manufacturing_date' => ['nullable', 'date'],
            'expiry_date' => ['required', 'date'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,quarantine,recalled'],
            'notes' => ['nullable', 'string'],

            // Optional Initial Stock In
            'initial_quantity' => ['nullable', 'integer', 'min:1'],
            'initial_location_id' => ['required_with:initial_quantity', 'exists:stock_locations,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $batch = MedicineBatch::create($request->only([
            'medicine_id',
            'batch_number',
            'manufacturing_date',
            'expiry_date',
            'mrp',
            'purchase_price',
            'selling_price',
            'barcode',
            'status',
            'notes',
        ]));

        // Record initial stock in if provided
        if ($request->filled('initial_quantity') && $request->filled('initial_location_id')) {
            $location = StockLocation::findOrFail($request->input('initial_location_id'));
            $this->inventoryService->recordStockIn(
                $batch,
                $location,
                (int) $request->input('initial_quantity'),
                'purchase_in',
                'INIT-' . $batch->batch_number,
                'initial_opening_balance',
                'Opening Stock Intake',
                $request->user()?->id
            );
        }

        $batch->load(['medicine', 'stocks.location']);

        return response()->json([
            'success' => true,
            'message' => 'Medicine batch created successfully',
            'data' => [
                'batch' => $batch,
                'total_quantity' => $batch->total_quantity,
            ],
        ], 201);
    }

    /**
     * Display the specified batch with location stocks and transaction ledger.
     */
    public function show(MedicineBatch $medicineBatch): JsonResponse
    {
        $medicineBatch->load([
            'medicine.category',
            'medicine.brand',
            'medicine.manufacturer',
            'stocks.location',
            'transactions.location',
            'transactions.user:id,name',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'batch' => $medicineBatch,
                'total_quantity' => $medicineBatch->total_quantity,
                'is_expired' => $medicineBatch->is_expired,
                'is_near_expiry' => $medicineBatch->is_near_expiry,
                'days_to_expiry' => $medicineBatch->days_to_expiry,
            ],
        ], 200);
    }

    /**
     * Update the specified batch.
     */
    public function update(Request $request, MedicineBatch $medicineBatch): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'batch_number' => ['sometimes', 'required', 'string', 'max:100'],
            'manufacturing_date' => ['nullable', 'date'],
            'expiry_date' => ['sometimes', 'required', 'date'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,near_expiry,expired,quarantine,recalled'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $medicineBatch->update($request->only([
            'batch_number',
            'manufacturing_date',
            'expiry_date',
            'mrp',
            'purchase_price',
            'selling_price',
            'barcode',
            'status',
            'notes',
        ]));

        $medicineBatch->load(['medicine', 'stocks.location']);

        return response()->json([
            'success' => true,
            'message' => 'Batch updated successfully',
            'data' => [
                'batch' => $medicineBatch,
            ],
        ], 200);
    }

    /**
     * Remove the specified batch.
     */
    public function destroy(MedicineBatch $medicineBatch): JsonResponse
    {
        if ($medicineBatch->total_quantity > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete batch with active stock quantity. Perform a stock adjustment first.',
            ], 400);
        }

        $medicineBatch->delete();

        return response()->json([
            'success' => true,
            'message' => 'Medicine batch deleted successfully',
        ], 200);
    }

    /**
     * FEFO Dispensing Helper: Get recommended batches for a medicine sorted by earliest expiry.
     */
    public function fefoRecommendation(Request $request, int $medicineId): JsonResponse
    {
        $medicine = Medicine::findOrFail($medicineId);
        $locationId = $request->query('location_id');

        $batches = $this->inventoryService->getFefoBatches($medicineId, $locationId ? (int) $locationId : null);

        return response()->json([
            'success' => true,
            'medicine' => [
                'id' => $medicine->id,
                'name' => $medicine->name,
                'generic_name' => $medicine->generic_name,
            ],
            'data' => [
                'fefo_batches' => $batches,
            ],
        ], 200);
    }
}
