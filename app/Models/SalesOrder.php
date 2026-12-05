<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrder extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'sales_orders';

    protected $fillable = [
        'tenant_id',
        'warehouse_id',
        'customer_id',
        'doctor_id',
        'order_number',
        'order_date',
        'expected_delivery_date',
        'status',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'grand_total',
        'total_amount', // alias
        'prescription_file',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'datetime',
            'expected_delivery_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * Synchronize grand_total and total_amount
     */
    protected static function booted(): void
    {
        static::saving(function (SalesOrder $model) {
            if (empty($model->attributes['grand_total']) && ! empty($model->attributes['total_amount'])) {
                $model->attributes['grand_total'] = $model->attributes['total_amount'];
            }
            if (empty($model->attributes['total_amount']) && ! empty($model->attributes['grand_total'])) {
                $model->attributes['total_amount'] = $model->attributes['grand_total'];
            }
        });
    }

    protected function grandTotal(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['grand_total'] ?? ($attributes['total_amount'] ?? 0.00),
            set: fn ($value) => [
                'grand_total' => $value,
                'total_amount' => $value,
            ],
        );
    }

    protected function totalAmount(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['total_amount'] ?? ($attributes['grand_total'] ?? 0.00),
            set: fn ($value) => [
                'total_amount' => $value,
                'grand_total' => $value,
            ],
        );
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'warehouse_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'sales_order_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'sales_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
