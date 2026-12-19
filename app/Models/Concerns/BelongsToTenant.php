<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Support\TenantManager;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pro modely s tabulkou obsahující sloupec tenant_id. Dotazy se automaticky
 * omezují na aktuální včelařství a nové záznamy ho dostanou přiřazené.
 * Mimo request (příkazy, import) použij Model::withoutGlobalScope(TenantScope::class)
 * nebo nastav tenanta přes TenantManager.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model): void {
            if ($model->tenant_id === null) {
                $model->tenant_id = app(TenantManager::class)->id();
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
