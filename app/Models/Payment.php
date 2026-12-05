<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'payments';

    protected $fillable = [
        'tenant_id',
        'payment_number',
        'party_type',
        'party_id',
        'payment_type', // received, paid, refund, advance
        'payment_date',
        'amount',
        'payment_method',
        'reference_number',
        'notes',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'payment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Polymorphic party accessor (Customer or Supplier)
     */
    public function getPartyAttribute()
    {
        if ($this->party_type === 'customer') {
            return Customer::find($this->party_id);
        }
        if ($this->party_type === 'supplier') {
            return Supplier::find($this->party_id);
        }

        return null;
    }
}
