<?php

namespace App\Traits;

use App\Models\Tenant;
use App\Scopes\TenantScope;
use App\Services\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    /**
     * Boot the BelongsToTenant trait for a model.
     */
    protected static function bootBelongsToTenant(): void
    {
        // Automatically apply global tenant scope
        static::addGlobalScope(new TenantScope);

        // Automatically assign tenant_id on model creation
        static::creating(function ($model) {
            $tenantManager = app(TenantManager::class);

            if ($tenantManager->check() && empty($model->tenant_id)) {
                $model->tenant_id = $tenantManager->getTenantId();
            }
        });
    }

    /**
     * Relationship to the Tenant model.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    /**
     * Scope query to exclude tenant filtering (e.g. for Super Admin operations).
     */
    public function scopeWithoutTenant(Builder $query): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }
}
