<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryStock;
use App\Models\MedicineBatch;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryStockController extends Controller
{
    /**
     * Master Inventory Overview matching the Pharma CRM structure:
     * Medicine | Batch | Expiry | Quantity | Location
     */
    public function index(Request $request): JsonResponse
    {
        $query = InventoryStock::with([
            'batch.medicine:id,name,generic_name,medicine_type,strength,hsn_code',
            'location:id,name,code,is_cold_chain',
        ]);

        // Filter by Medicine
        if ($request->filled('medicine_id')) {
            $query->whereHas('batch', function ($q) use ($request) {
                $q->where('medicine_id', $request->query('medicine_id'));
            });
        }

        // Filter by Location
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->query('location_id'));
        }

        // Filter by Search (Medicine name or Batch number)
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('batch.medicine', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('generic_name', 'like', "%{$search}%");
                })->orWhereHas('batch', function ($sub) use ($search) {
                    $sub->where('batch_number', 'like', "%{$search}%");
                });
            });
        }

        // Filter out zero quantities unless explicitly requested
        if (! $request->boolean('include_zero', false)) {
            $query->where('quantity', '>', 0);
        }

        $stocks = $query->paginate((int) $request->query('per_page', 25));

        // Format clean table-friendly data for the CRM UI
        $tableData = $stocks->getCollection()->map(function ($stock) {
            $batch = $stock->batch;
            $medicine = $batch?->medicine;

            return [
                'stock_id' => $stock->id,
                'medicine_id' => $medicine?->id,
                'medicine_name' => $medicine?->name,
                'medicine_type' => $medicine?->medicine_type,
                'strength' => $medicine?->strength,
                'batch_id' => $batch?->id,
                'batch_number' => $batch?->batch_number,
                'expiry_date' => $batch?->expiry_date?->format('Y-m-d'),
                'expiry_display' => $batch?->expiry_date?->format('m/Y'),
                'days_to_expiry' => $batch?->days_to_expiry,
                'is_expired' => $batch?->is_expired,
                'is_near_expiry' => $batch?->is_near_expiry,
                'quantity' => $stock->quantity,
                'reserved_quantity' => $stock->reserved_quantity,
                'available_quantity' => $stock->available_quantity,
                'location_id' => $stock->location?->id,
                'location_name' => $stock->location?->name,
                'mrp' => $batch?->mrp,
                'purchase_price' => $batch?->purchase_price,
                'selling_price' => $batch?->selling_price,
            ];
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
                'pagination' => [
                    'current_page' => $stocks->currentPage(),
                    'last_page' => $stocks->lastPage(),
                    'per_page' => $stocks->perPage(),
                    'total' => $stocks->total(),
                ],
                'stocks' => $tableData,
            ],
        ], 200);
    }

    /**
     * Executive Inventory Metrics Summary & Valuation.
     */
    public function summary(): JsonResponse
    {
        $stocks = InventoryStock::with('batch.medicine', 'location')
            ->where('quantity', '>', 0)
            ->get();

        $totalUnits = $stocks->sum('quantity');
        $totalCostValue = 0;
        $totalMrpValue = 0;
        $coldStorageUnits = 0;

        foreach ($stocks as $stock) {
            $batch = $stock->batch;
            $qty = $stock->quantity;
            $purchasePrice = (float) ($batch?->purchase_price ?? 0);
            $mrp = (float) ($batch?->mrp ?? $batch?->selling_price ?? 0);

            $totalCostValue += ($qty * $purchasePrice);
            $totalMrpValue += ($qty * $mrp);

            if ($stock->location?->is_cold_chain) {
                $coldStorageUnits += $qty;
            }
        }

        $now = Carbon::today();
        $expiredBatches = MedicineBatch::whereDate('expiry_date', '<', $now)
            ->whereHas('stocks', fn ($q) => $q->where('quantity', '>', 0))
            ->count();

        $nearExpiryBatches = MedicineBatch::whereDate('expiry_date', '>=', $now)
            ->whereDate('expiry_date', '<=', $now->copy()->addDays(90))
            ->whereHas('stocks', fn ($q) => $q->where('quantity', '>', 0))
            ->count();

        $lowStockMedicines = \App\Models\Medicine::all()->filter(function ($m) {
            return ($m->total_stock ?? 0) <= $m->min_stock_level;
        })->count();

        $locationsCount = \App\Models\StockLocation::where('status', 'active')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_units' => $totalUnits,
                'total_cost_value' => round($totalCostValue, 2),
                'total_mrp_value' => round($totalMrpValue, 2),
                'expired_batches_count' => $expiredBatches,
                'near_expiry_batches_count' => $nearExpiryBatches,
                'cold_storage_units' => $coldStorageUnits,
                'low_stock_medicines_count' => $lowStockMedicines,
                'locations_count' => $locationsCount,
            ],
        ], 200);
    }

    /**
     * Near-Expiry Inventory Alert (Within 30, 60, 90, 180 days).
     */
    public function nearExpiry(Request $request): JsonResponse
    {
        $days = (int) $request->query('days', 90);

        $batches = MedicineBatch::with([
            'medicine:id,name,generic_name,strength',
            'stocks.location:id,name',
        ])
            ->nearExpiry($days)
            ->whereHas('stocks', function ($q) {
                $q->where('quantity', '>', 0);
            })
            ->fefo()
            ->get();

        $result = $batches->map(function ($batch) {
            return [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'medicine_name' => $batch->medicine?->name,
                'expiry_date' => $batch->expiry_date->format('Y-m-d'),
                'expiry_display' => $batch->expiry_date->format('m/Y'),
                'days_remaining' => $batch->days_to_expiry,
                'total_quantity' => $batch->total_quantity,
                'stocks' => $batch->stocks->map(fn ($s) => [
                    'location' => $s->location?->name,
                    'quantity' => $s->quantity,
                ]),
            ];
        });

        return response()->json([
            'success' => true,
            'filter_days' => $days,
            'total_near_expiry_batches' => $result->count(),
            'data' => [
                'batches' => $result,
            ],
        ], 200);
    }

    /**
     * Expired Inventory Alert: Batches that have passed expiry and must be quarantined or disposed.
     */
    public function expired(Request $request): JsonResponse
    {
        $batches = MedicineBatch::with([
            'medicine:id,name,generic_name',
            'stocks.location:id,name',
        ])
            ->expired()
            ->whereHas('stocks', function ($q) {
                $q->where('quantity', '>', 0);
            })
            ->get();

        $result = $batches->map(function ($batch) {
            return [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'medicine_name' => $batch->medicine?->name,
                'expiry_date' => $batch->expiry_date->format('Y-m-d'),
                'expired_days_ago' => abs($batch->days_to_expiry),
                'total_quantity' => $batch->total_quantity,
                'stocks' => $batch->stocks->map(fn ($s) => [
                    'location' => $s->location?->name,
                    'quantity' => $s->quantity,
                ]),
            ];
        });

        return response()->json([
            'success' => true,
            'total_expired_batches' => $result->count(),
            'data' => [
                'batches' => $result,
            ],
        ], 200);
    }

    /**
     * Stock Audit Trail / Ledger Transactions.
     */
    public function transactions(Request $request): JsonResponse
    {
        $query = StockTransaction::with([
            'batch.medicine:id,name',
            'location:id,name',
            'user:id,name,email',
        ]);

        if ($request->filled('batch_id')) {
            $query->where('batch_id', $request->query('batch_id'));
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->query('location_id'));
        }

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->query('transaction_type'));
        }

        $transactions = $query->latest()->paginate((int) $request->query('per_page', 25));

        return response()->json([
            'success' => true,
            'data' => [
                'transactions' => $transactions,
            ],
        ], 200);
    }
}
