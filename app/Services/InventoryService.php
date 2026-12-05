<?php

namespace App\Services;

use App\Models\InventoryStock;
use App\Models\MedicineBatch;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockLocation;
use App\Models\StockTransaction;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryService
{
    /**
     * Increase batch stock at a specific location and log immutable transaction.
     */
    public function recordStockIn(
        MedicineBatch $batch,
        StockLocation $location,
        int $quantity,
        string $transactionType = 'purchase_in',
        ?string $referenceId = null,
        ?string $referenceType = null,
        ?string $notes = null,
        ?int $userId = null
    ): InventoryStock {
        if ($quantity <= 0) {
            throw new Exception("Stock in quantity must be greater than zero.");
        }

        return DB::transaction(function () use ($batch, $location, $quantity, $transactionType, $referenceId, $referenceType, $notes, $userId) {
            $stock = InventoryStock::firstOrCreate(
                [
                    'batch_id' => $batch->id,
                    'location_id' => $location->id,
                ],
                [
                    'tenant_id' => $batch->tenant_id,
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                ]
            );

            $stock->increment('quantity', $quantity);
            $stock->refresh();

            // Record audit transaction
            StockTransaction::create([
                'tenant_id' => $batch->tenant_id,
                'batch_id' => $batch->id,
                'location_id' => $location->id,
                'transaction_type' => $transactionType,
                'quantity' => $quantity,
                'balance_after' => $stock->quantity,
                'reference_id' => $referenceId,
                'reference_type' => $referenceType,
                'user_id' => $userId,
                'notes' => $notes,
            ]);

            return $stock;
        });
    }

    /**
     * Decrease batch stock at a specific location and log immutable transaction.
     */
    public function recordStockOut(
        MedicineBatch $batch,
        StockLocation $location,
        int $quantity,
        string $transactionType = 'sale_out',
        ?string $referenceId = null,
        ?string $referenceType = null,
        ?string $notes = null,
        ?int $userId = null
    ): InventoryStock {
        if ($quantity <= 0) {
            throw new Exception("Stock out quantity must be greater than zero.");
        }

        return DB::transaction(function () use ($batch, $location, $quantity, $transactionType, $referenceId, $referenceType, $notes, $userId) {
            $stock = InventoryStock::where('batch_id', $batch->id)
                ->where('location_id', $location->id)
                ->lockForUpdate()
                ->first();

            if (! $stock || $stock->available_quantity < $quantity) {
                $available = $stock ? $stock->available_quantity : 0;
                throw new Exception("Insufficient stock for batch {$batch->batch_number} at {$location->name}. Requested: {$quantity}, Available: {$available}");
            }

            $stock->decrement('quantity', $quantity);
            $stock->refresh();

            // Record audit transaction with negative quantity
            StockTransaction::create([
                'tenant_id' => $batch->tenant_id,
                'batch_id' => $batch->id,
                'location_id' => $location->id,
                'transaction_type' => $transactionType,
                'quantity' => -$quantity,
                'balance_after' => $stock->quantity,
                'reference_id' => $referenceId,
                'reference_type' => $referenceType,
                'user_id' => $userId,
                'notes' => $notes,
            ]);

            return $stock;
        });
    }

    /**
     * Transfer stock between two locations (e.g. Warehouse -> Retail Shelf).
     */
    public function transferStock(
        StockLocation $fromLocation,
        StockLocation $toLocation,
        array $items,
        ?string $notes = null,
        ?int $userId = null
    ): StockTransfer {
        if ($fromLocation->id === $toLocation->id) {
            throw new Exception("Source and destination locations must be different.");
        }

        return DB::transaction(function () use ($fromLocation, $toLocation, $items, $notes, $userId) {
            $transferNumber = 'TRF-' . strtoupper(Str::random(8));

            $transfer = StockTransfer::create([
                'tenant_id' => $fromLocation->tenant_id,
                'transfer_number' => $transferNumber,
                'from_location_id' => $fromLocation->id,
                'to_location_id' => $toLocation->id,
                'status' => 'completed',
                'notes' => $notes,
                'transferred_by' => $userId,
                'completed_at' => Carbon::now(),
            ]);

            foreach ($items as $item) {
                $batch = MedicineBatch::findOrFail($item['batch_id']);
                $qty = (int) $item['quantity'];

                // 1. Deduct from source
                $this->recordStockOut(
                    $batch,
                    $fromLocation,
                    $qty,
                    'transfer_out',
                    $transferNumber,
                    'stock_transfers',
                    "Transferred to {$toLocation->name}",
                    $userId
                );

                // 2. Add to destination
                $this->recordStockIn(
                    $batch,
                    $toLocation,
                    $qty,
                    'transfer_in',
                    $transferNumber,
                    'stock_transfers',
                    "Transferred from {$fromLocation->name}",
                    $userId
                );

                // 3. Save transfer line item
                StockTransferItem::create([
                    'transfer_id' => $transfer->id,
                    'batch_id' => $batch->id,
                    'quantity' => $qty,
                ]);
            }

            return $transfer->load(['fromLocation', 'toLocation', 'items.batch.medicine']);
        });
    }

    /**
     * Adjust stock for audit corrections, damages, expired write-offs.
     */
    public function adjustStock(
        array $items,
        string $reason,
        ?int $userId = null
    ): StockAdjustment {
        return DB::transaction(function () use ($items, $reason, $userId) {
            $adjustmentNumber = 'ADJ-' . strtoupper(Str::random(8));

            $adjustment = StockAdjustment::create([
                'adjustment_number' => $adjustmentNumber,
                'reason' => $reason,
                'status' => 'completed',
                'adjusted_by' => $userId,
            ]);

            foreach ($items as $item) {
                $batch = MedicineBatch::findOrFail($item['batch_id']);
                $location = StockLocation::findOrFail($item['location_id']);
                $type = $item['adjustment_type']; // 'add' or 'subtract'
                $qty = (int) $item['quantity'];

                $stock = InventoryStock::firstOrCreate(
                    ['batch_id' => $batch->id, 'location_id' => $location->id],
                    ['tenant_id' => $batch->tenant_id, 'quantity' => 0]
                );

                $previousQty = $stock->quantity;

                if ($type === 'add') {
                    $this->recordStockIn(
                        $batch,
                        $location,
                        $qty,
                        'adjustment_add',
                        $adjustmentNumber,
                        'stock_adjustments',
                        $reason,
                        $userId
                    );
                    $newQty = $previousQty + $qty;
                } else {
                    $this->recordStockOut(
                        $batch,
                        $location,
                        $qty,
                        'adjustment_deduct',
                        $adjustmentNumber,
                        'stock_adjustments',
                        $reason,
                        $userId
                    );
                    $newQty = $previousQty - $qty;
                }

                StockAdjustmentItem::create([
                    'adjustment_id' => $adjustment->id,
                    'batch_id' => $batch->id,
                    'location_id' => $location->id,
                    'adjustment_type' => $type,
                    'quantity' => $qty,
                    'previous_quantity' => $previousQty,
                    'new_quantity' => $newQty,
                ]);
            }

            return $adjustment->load(['items.batch.medicine', 'items.location']);
        });
    }

    /**
     * FEFO (First Expiry First Out) Batch Selection Algorithm for a Medicine.
     * Essential for pharmacy dispensing and prescription filling.
     */
    public function getFefoBatches(int $medicineId, ?int $locationId = null): Collection
    {
        $query = MedicineBatch::with(['stocks' => function ($q) use ($locationId) {
            if ($locationId) {
                $q->where('location_id', $locationId);
            }
            $q->where('quantity', '>', 0);
        }, 'stocks.location'])
            ->where('medicine_id', $medicineId)
            ->where('status', 'active')
            ->whereDate('expiry_date', '>', Carbon::today())
            ->whereHas('stocks', function ($q) use ($locationId) {
                if ($locationId) {
                    $q->where('location_id', $locationId);
                }
                $q->where('quantity', '>', 0);
            })
            ->orderBy('expiry_date', 'asc');

        return $query->get();
    }
}
