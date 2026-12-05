<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineBatch extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'medicine_batches';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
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
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'expiry_date' => 'date',
            'mrp' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
        ];
    }

    /**
     * Medicine to which this batch belongs.
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    /**
     * Inventory stocks across different locations for this batch.
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class, 'batch_id');
    }

    /**
     * Stock audit transactions for this batch.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class, 'batch_id');
    }

    /**
     * Stock transfer line items.
     */
    public function transferItems(): HasMany
    {
        return $this->hasMany(StockTransferItem::class, 'batch_id');
    }

    /**
     * Calculate total quantity across all locations.
     */
    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->stocks()->sum('quantity');
    }

    /**
     * Check if batch has expired.
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date ? Carbon::parse($this->expiry_date)->isPast() : false;
    }

    /**
     * Days remaining until expiry.
     */
    public function getDaysToExpiryAttribute(): int
    {
        if (! $this->expiry_date) {
            return 99999;
        }

        return (int) Carbon::now()->diffInDays(Carbon::parse($this->expiry_date), false);
    }

    /**
     * Check if batch is expiring within 90 days.
     */
    public function getIsNearExpiryAttribute(): bool
    {
        return $this->days_to_expiry >= 0 && $this->days_to_expiry <= 90;
    }

    /**
     * Scope for FEFO ordering (First Expiry First Out).
     */
    public function scopeFefo(Builder $query): Builder
    {
        return $query->orderBy('expiry_date', 'asc');
    }

    /**
     * Scope for active batches (not expired, active status).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereDate('expiry_date', '>', Carbon::today());
    }

    /**
     * Scope for expired batches.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('expiry_date', '<=', Carbon::today());
    }

    /**
     * Scope for batches expiring soon (within $days).
     */
    public function scopeNearExpiry(Builder $query, int $days = 90): Builder
    {
        $today = Carbon::today();
        $targetDate = Carbon::today()->addDays($days);

        return $query->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $targetDate);
    }
}
