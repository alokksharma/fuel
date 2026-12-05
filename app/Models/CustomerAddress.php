<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'customer_addresses';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'address_type',
        'address',
        'state_code',
        'pincode',
        // Backward-compatibility attributes
        'type',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postal_code',
        'is_default',
    ];

    /**
     * Boot model events to synchronize legacy and enhanced address fields.
     */
    protected static function booted(): void
    {
        static::saving(function (CustomerAddress $model) {
            // Ensure address and address_line1 are always synchronized
            if (empty($model->attributes['address_line1']) && ! empty($model->attributes['address'])) {
                $model->attributes['address_line1'] = $model->attributes['address'];
            }
            if (empty($model->attributes['address']) && ! empty($model->attributes['address_line1'])) {
                $model->attributes['address'] = $model->attributes['address_line1'];
            }

            // Ensure address_type and type are always synchronized
            if (empty($model->attributes['type']) && ! empty($model->attributes['address_type'])) {
                $model->attributes['type'] = $model->attributes['address_type'];
            }
            if (empty($model->attributes['address_type']) && ! empty($model->attributes['type'])) {
                $model->attributes['address_type'] = $model->attributes['type'];
            }

            // Ensure pincode and postal_code are always synchronized
            if (empty($model->attributes['postal_code']) && ! empty($model->attributes['pincode'])) {
                $model->attributes['postal_code'] = $model->attributes['pincode'];
            }
            if (empty($model->attributes['pincode']) && ! empty($model->attributes['postal_code'])) {
                $model->attributes['pincode'] = $model->attributes['postal_code'];
            }
        });
    }

    /**
     * Alias address_line1 <-> address
     */
    protected function addressLine1(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['address_line1'] ?? ($attributes['address'] ?? null),
            set: fn ($value) => [
                'address_line1' => $value,
                'address' => $value,
            ],
        );
    }

    /**
     * Alias address <-> address_line1
     */
    protected function address(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['address'] ?? ($attributes['address_line1'] ?? null),
            set: fn ($value) => [
                'address' => $value,
                'address_line1' => $value,
            ],
        );
    }

    /**
     * Alias type <-> address_type
     */
    protected function type(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['type'] ?? ($attributes['address_type'] ?? 'billing'),
            set: fn ($value) => [
                'type' => $value,
                'address_type' => $value,
            ],
        );
    }

    protected function addressType(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['address_type'] ?? ($attributes['type'] ?? 'billing'),
            set: fn ($value) => [
                'address_type' => $value,
                'type' => $value,
            ],
        );
    }

    /**
     * Alias postal_code <-> pincode
     */
    protected function postalCode(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['postal_code'] ?? ($attributes['pincode'] ?? null),
            set: fn ($value) => [
                'postal_code' => $value,
                'pincode' => $value,
            ],
        );
    }

    protected function pincode(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['pincode'] ?? ($attributes['postal_code'] ?? null),
            set: fn ($value) => [
                'pincode' => $value,
                'postal_code' => $value,
            ],
        );
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
