<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'doctors';

    protected $fillable = [
        'tenant_id',
        'name',
        'registration_number',
        'specialization',
        'clinic_hospital',
        'phone',
        'email',
        'status',
    ];

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'doctor_id');
    }

    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'doctor_id');
    }
}
