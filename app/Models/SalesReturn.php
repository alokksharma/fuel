<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesReturn extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'sales_returns';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'sales_invoice_id',
        'return_number',
        'return_date',
        'reason',
        'subtotal',
        'tax_amount',
        'grand_total',
        'total_amount', // alias
        'status',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SalesReturn $model) {
            if (empty($model->attributes['grand_total']) && ! empty($model->attributes['total_amount'])) {
                $model->attributes['grand_total'] = $model->attributes['total_amount'];
            }
            if (empty($model->attributes['total_amount']) && ! empty($model->attributes['grand_total'])) {
                $model->attributes['total_amount'] = $model->attributes['grand_total'];
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class, 'sales_invoice_id');
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class, 'sales_invoice_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class, 'sales_return_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
