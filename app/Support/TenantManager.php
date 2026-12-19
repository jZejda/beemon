<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Drží aktuální včelařství pro běžící request a nastavuje team pro Spatie permission.
 */
class TenantManager
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
        setPermissionsTeamId($tenant?->getKey());
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->getKey();
    }
}
