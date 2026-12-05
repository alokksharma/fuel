<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnItem extends Model
{
    use HasFactory;

    protected $table = 'sales_return_items';

    protected $fillable = [
        'sales_return_id',
        'medicine_id',
        'batch_id',
        'location_id', // alias/warehouse
        'original_invoice_item_id',
        'quantity',
        'condition', // saleable, quarantined, damaged, expired
        'return_rate',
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
            'return_rate' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SalesReturnItem $model) {
            // return_rate <-> unit_price
            if (empty($model->attributes['return_rate']) && ! empty($model->attributes['unit_price'])) {
                $model->attributes['return_rate'] = $model->attributes['unit_price'];
            }
            if (empty($model->attributes['unit_price']) && ! empty($model->attributes['return_rate'])) {
                $model->attributes['unit_price'] = $model->attributes['return_rate'];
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

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class, 'sales_return_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'batch_id');
    }

    public function originalInvoiceItem(): BelongsTo
    {
        return $this->belongsTo(SalesInvoiceItem::class, 'original_invoice_item_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
}
