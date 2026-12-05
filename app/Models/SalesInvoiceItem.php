<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesInvoiceItem extends Model
{
    use HasFactory;

    protected $table = 'sales_invoice_items';

    protected $fillable = [
        'sales_invoice_id',
        'sales_order_item_id',
        'medicine_id',
        'batch_id',
        'unit_id',
        'quantity',
        'rate',
        'unit_price', // alias
        'mrp',
        'discount_amount',
        'taxable_amount',
        'tax_rate', // alias
        'tax_amount',
        'cgst_percentage',
        'cgst_amount',
        'sgst_percentage',
        'sgst_amount',
        'igst_percentage',
        'igst_amount',
        'subtotal',
        'line_total',
        'total_amount', // alias
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'rate' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'mrp' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'cgst_percentage' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_percentage' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_percentage' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'line_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SalesInvoiceItem $model) {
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

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class, 'sales_invoice_id');
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class, 'sales_order_item_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'batch_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(MedicineUnit::class, 'unit_id');
    }
}
