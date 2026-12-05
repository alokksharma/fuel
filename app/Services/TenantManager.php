<?php

namespace App\Services;

use App\Models\Tenant;

class TenantManager
{
    /**
     * The currently active tenant.
     */
    protected ?Tenant $tenant = null;

    /**
     * Set the current active tenant.
     */
    public function setTenant(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    /**
     * Get the current active tenant.
     */
    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    /**
     * Get the current active tenant ID.
     */
    public function getTenantId(): ?int
    {
        return $this->tenant?->id;
    }

    /**
     * Check if a tenant context is currently set.
     */
    public function check(): bool
    {
        return ! is_null($this->tenant);
    }

    /**
     * Clear the current tenant context.
     */
    public function clear(): void
    {
        $this->tenant = null;
    }
}
