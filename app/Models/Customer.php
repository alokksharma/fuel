<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'customers';

    protected $fillable = [
        'tenant_id',
        'customer_code',
        'code', // alias
        'customer_type',
        'name',
        'company_name',
        'gstin',
        'drug_license_number',
        'phone',
        'email',
        'credit_limit',
        'credit_days',
        'opening_balance',
        'current_balance',
        'state_code',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'credit_limit' => 'decimal:2',
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'credit_days' => 'integer',
        ];
    }

    /**
     * Boot model events to synchronize legacy and enhanced customer fields.
     */
    protected static function booted(): void
    {
        static::saving(function (Customer $model) {
            if (empty($model->attributes['code']) && ! empty($model->attributes['customer_code'])) {
                $model->attributes['code'] = $model->attributes['customer_code'];
            }
            if (empty($model->attributes['customer_code']) && ! empty($model->attributes['code'])) {
                $model->attributes['customer_code'] = $model->attributes['code'];
            }
        });
    }

    /**
     * Backward-compatibility alias: $customer->code maps to customer_code.
     */
    protected function code(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['customer_code'] ?? ($attributes['code'] ?? null),
            set: fn ($value) => [
                'customer_code' => $value,
                'code' => $value,
            ],
        );
    }

    protected function customerCode(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['customer_code'] ?? ($attributes['code'] ?? null),
            set: fn ($value) => [
                'customer_code' => $value,
                'code' => $value,
            ],
        );
    }

    /**
     * Backward-compatibility mutator: accept 'active'/'inactive' strings or booleans.
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => (bool) $value,
            set: fn ($value) => is_string($value) ? strtolower($value) === 'active' : (bool) $value,
        );
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class, 'customer_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class, 'customer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'customer_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'customer_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class, 'customer_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class, 'customer_id');
    }
}
