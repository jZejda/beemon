<?php

namespace App\Console\Commands;

use App\Actions\Tenants\CreateTenant;
use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('beemon:sync-roles')]
#[Description('Znovu nastaví oprávnění výchozích rolí ve všech včelařstvích podle TenantRole (po přidání nového modulu).')]
class SyncTenantRoles extends Command
{
    public function handle(CreateTenant $createTenant): int
    {
        Tenant::each(function (Tenant $tenant) use ($createTenant) {
            $createTenant->createDefaultRoles($tenant);
            $this->line("Role aktualizovány: {$tenant->name}");
        });

        return self::SUCCESS;
    }
}
