<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Manufacturer extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'manufacturers';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'address',
        'contact_email',
        'contact_phone',
        'license_number',
        'status',
    ];

    /**
     * Medicines produced by this manufacturer.
     */
    public function medicines(): HasMany
    {
        return $this->hasMany(Medicine::class, 'manufacturer_id');
    }
}
