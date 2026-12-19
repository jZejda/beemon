<?php

namespace App\Models\Scopes;

use App\Support\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** @implements Scope<Model> */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = app(TenantManager::class)->id();

        // Bez nastaveného tenanta (konzole, front fronta) nevrací nic, ne všechno.
        $builder->where($model->qualifyColumn('tenant_id'), $tenantId ?? 0);
    }
}
