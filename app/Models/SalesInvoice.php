<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoice extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'sales_invoices';

    protected $fillable = [
        'tenant_id',
        'warehouse_id',
        'location_id', // alias
        'customer_id',
        'doctor_id',
        'sales_order_id',
        'invoice_number',
        'invoice_date',
        'due_date',
        'subtotal',
        'discount_amount',
        'taxable_amount',
        'tax_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'grand_total',
        'total_amount', // alias
        'paid_amount',
        'balance_amount',
        'status',
        'payment_status', // alias
        'notes',
        'billed_by',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'balance_due',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'datetime',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SalesInvoice $model) {
            // warehouse_id <-> location_id
            if (empty($model->attributes['warehouse_id']) && ! empty($model->attributes['location_id'])) {
                $model->attributes['warehouse_id'] = $model->attributes['location_id'];
            }
            if (empty($model->attributes['location_id']) && ! empty($model->attributes['warehouse_id'])) {
                $model->attributes['location_id'] = $model->attributes['warehouse_id'];
            }

            // grand_total <-> total_amount
            if (empty($model->attributes['grand_total']) && ! empty($model->attributes['total_amount'])) {
                $model->attributes['grand_total'] = $model->attributes['total_amount'];
            }
            if (empty($model->attributes['total_amount']) && ! empty($model->attributes['grand_total'])) {
                $model->attributes['total_amount'] = $model->attributes['grand_total'];
            }

            // If balance_due was set in attributes, transfer to balance_amount and unset from attributes
            if (isset($model->attributes['balance_due'])) {
                if (! isset($model->attributes['balance_amount'])) {
                    $model->attributes['balance_amount'] = $model->attributes['balance_due'];
                }
                unset($model->attributes['balance_due']);
            }

            // status <-> payment_status
            if (empty($model->attributes['status']) && ! empty($model->attributes['payment_status'])) {
                $model->attributes['status'] = $model->attributes['payment_status'];
            }
            if (empty($model->attributes['payment_status']) && ! empty($model->attributes['status'])) {
                $model->attributes['payment_status'] = $model->attributes['status'];
            }
        });
    }

    /**
     * Compute remaining outstanding balance accessor.
     */
    public function getBalanceDueAttribute(): float
    {
        if (isset($this->attributes['balance_amount'])) {
            return (float) $this->attributes['balance_amount'];
        }
        return max(0, (float) ($this->grand_total ?? $this->total_amount ?? 0) - (float) ($this->paid_amount ?? 0));
    }

    /**
     * Set balance_due mutator pointing to balance_amount.
     */
    public function setBalanceDueAttribute($value): void
    {
        $this->attributes['balance_amount'] = $value;
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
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

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class, 'sales_invoice_id');
    }

    /**
     * Customer payments received against this sales invoice.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class, 'sales_invoice_id');
    }

    /**
     * Alias for customer payments.
     */
    public function customerPayments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class, 'sales_invoice_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class, 'sales_invoice_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'document_id')
            ->where('document_type', 'sales_invoice');
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'document_id')
            ->where('document_type', 'sales_invoice');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'billed_by');
    }
}
