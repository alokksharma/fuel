<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Medicine extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'medicines';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'category_id',
        'brand_id',
        'manufacturer_id',
        'name',
        'composition',
        'generic_name',
        'medicine_type',
        'strength',
        'hsn_code',
        'prescription_required',
        'schedule_classification',
        'barcode',
        'min_stock_level',
        'storage_temperature',
        'side_effects',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prescription_required' => 'boolean',
            'min_stock_level' => 'integer',
        ];
    }

    /**
     * Category relationship.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Brand relationship.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * Manufacturer relationship.
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class, 'manufacturer_id');
    }

    /**
     * Units of measurement for this medicine (Box, Strip, Tablet, etc.).
     */
    public function units(): HasMany
    {
        return $this->hasMany(MedicineUnit::class, 'medicine_id');
    }

    /**
     * Base unit of measurement (e.g., 1 Tablet).
     */
    public function baseUnit(): HasOne
    {
        return $this->hasOne(MedicineUnit::class, 'medicine_id')->where('is_base_unit', true);
    }

    /**
     * Price records for this medicine (history & batches).
     */
    public function prices(): HasMany
    {
        return $this->hasMany(MedicinePrice::class, 'medicine_id');
    }

    /**
     * Latest price record.
     */
    public function latestPrice(): HasOne
    {
        return $this->hasOne(MedicinePrice::class, 'medicine_id')->latestOfMany();
    }

    /**
     * Tax rates applicable to this medicine.
     */
    public function taxRates(): BelongsToMany
    {
        return $this->belongsToMany(TaxRate::class, 'medicine_tax_rates', 'medicine_id', 'tax_rate_id')
            ->withTimestamps();
    }

    /**
     * Batches of this medicine (each with its own expiry and stock).
     */
    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class, 'medicine_id');
    }

    /**
     * Purchase order items for this medicine.
     */
    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'medicine_id');
    }

    /**
     * Goods receipt items for this medicine.
     */
    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class, 'medicine_id');
    }

    /**
     * Sales order items for this medicine.
     */
    public function salesOrderItems(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'medicine_id');
    }

    /**
     * Sales invoice items for this medicine.
     */
    public function salesInvoiceItems(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class, 'medicine_id');
    }

    /**
     * Active unexpired batches sorted in FEFO order (First Expiry First Out).
     */
    public function fefoBatches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class, 'medicine_id')
            ->active()
            ->fefo();
    }

    /**
     * Physical inventory stock records across all batches and locations.
     */
    public function inventoryStocks(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(
            InventoryStock::class,
            MedicineBatch::class,
            'medicine_id',
            'batch_id',
            'id',
            'id'
        );
    }

    /**
     * Total stock quantity on hand across all batches and locations.
     */
    public function getTotalStockAttribute(): int
    {
        return (int) $this->inventoryStocks()->sum('inventory_stocks.quantity');
    }

    /**
     * Scope for filtering by prescription requirement.
     */
    public function scopePrescriptionRequired(Builder $query, bool $required = true): Builder
    {
        return $query->where('prescription_required', $required);
    }

    /**
     * Scope for filtering by schedule classification (Schedule H, Schedule X, OTC, etc.).
     */
    public function scopeSchedule(Builder $query, string $schedule): Builder
    {
        return $query->where('schedule_classification', $schedule);
    }

    /**
     * Scope for filtering by medicine type (tablet, capsule, syrup, injection).
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('medicine_type', $type);
    }
}
