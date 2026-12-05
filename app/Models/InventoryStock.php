<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class InventoryStock extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'inventory_stocks';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'batch_id',
        'location_id',
        'quantity',
        'reserved_quantity',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reserved_quantity' => 'integer',
        ];
    }

    /**
     * Medicine batch associated with this stock entry.
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'batch_id');
    }

    /**
     * Physical warehouse or rack location.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    /**
     * Medicine associated with this stock via its batch.
     */
    public function medicine(): HasOneThrough
    {
        return $this->hasOneThrough(
            Medicine::class,
            MedicineBatch::class,
            'id', // Foreign key on medicine_batches table...
            'id', // Foreign key on medicines table...
            'batch_id', // Local key on inventory_stocks table...
            'medicine_id' // Local key on medicine_batches table...
        );
    }

    /**
     * Net available quantity after subtracting reservations.
     */
    public function getAvailableQuantityAttribute(): int
    {
        return max(0, $this->quantity - $this->reserved_quantity);
    }
}
