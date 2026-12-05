<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItem extends Model
{
    use HasFactory;

    protected $table = 'sales_order_items';

    protected $fillable = [
        'sales_order_id',
        'medicine_id',
        'unit_id',
        'ordered_quantity',
        'quantity_ordered', // alias
        'fulfilled_quantity',
        'quantity_invoiced', // alias
        'rate',
        'unit_price', // alias
        'discount_percentage',
        'tax_percentage',
        'tax_rate', // alias
        'tax_amount',
        'subtotal',
        'line_total',
        'total_amount', // alias
    ];

    protected function casts(): array
    {
        return [
            'ordered_quantity' => 'decimal:2',
            'quantity_ordered' => 'decimal:2',
            'fulfilled_quantity' => 'decimal:2',
            'quantity_invoiced' => 'decimal:2',
            'rate' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'tax_percentage' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'line_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SalesOrderItem $model) {
            // ordered_quantity <-> quantity_ordered
            if (empty($model->attributes['ordered_quantity']) && ! empty($model->attributes['quantity_ordered'])) {
                $model->attributes['ordered_quantity'] = $model->attributes['quantity_ordered'];
            }
            if (empty($model->attributes['quantity_ordered']) && ! empty($model->attributes['ordered_quantity'])) {
                $model->attributes['quantity_ordered'] = $model->attributes['ordered_quantity'];
            }

            // fulfilled_quantity <-> quantity_invoiced
            if (empty($model->attributes['fulfilled_quantity']) && ! empty($model->attributes['quantity_invoiced'])) {
                $model->attributes['fulfilled_quantity'] = $model->attributes['quantity_invoiced'];
            }
            if (empty($model->attributes['quantity_invoiced']) && ! empty($model->attributes['fulfilled_quantity'])) {
                $model->attributes['quantity_invoiced'] = $model->attributes['fulfilled_quantity'];
            }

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

            // tax_percentage <-> tax_rate
            if (empty($model->attributes['tax_percentage']) && ! empty($model->attributes['tax_rate'])) {
                $model->attributes['tax_percentage'] = $model->attributes['tax_rate'];
            }
            if (empty($model->attributes['tax_rate']) && ! empty($model->attributes['tax_percentage'])) {
                $model->attributes['tax_rate'] = $model->attributes['tax_percentage'];
            }
        });
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(MedicineUnit::class, 'unit_id');
    }
}
