<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturnItem extends Model
{
    use HasFactory;

    protected $table = 'purchase_return_items';

    protected $fillable = [
        'purchase_return_id',
        'medicine_id',
        'batch_id',
        'location_id',
        'quantity',
        'rate',
        'unit_price', // alias
        'tax_rate',
        'tax_amount',
        'line_total',
        'total_amount', // alias
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'rate' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PurchaseReturnItem $model) {
            // rate <-> unit_price
            if (empty($model->attributes['rate']) && ! empty($model->attributes['unit_price'])) {
                $model->attributes['rate'] = $model->attributes['unit_price'];
            }
            if (empty($model->attributes['unit_price']) && ! empty($model->attributes['rate'])) {
                $model->attributes['unit_price'] = $model->attributes['rate'];
            }

            // line_total <-> total_amount
            if (empty($model->attributes['line_total']) && ! empty($model->attributes['total_amount'])) {
                $model->attributes['line_total'] = $model->attributes['total_amount'];
            }
            if (empty($model->attributes['total_amount']) && ! empty($model->attributes['line_total'])) {
                $model->attributes['total_amount'] = $model->attributes['line_total'];
            }
        });
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class, 'purchase_return_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'batch_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
}
