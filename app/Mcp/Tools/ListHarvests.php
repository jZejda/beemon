<?php

namespace App\Mcp\Tools;

use App\Enums\TenantPermission;
use App\Models\Harvest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('list_harvests')]
#[Description('Vypíše vytočený med (nejnovější první), volitelně za jeden rok, a součet v kg.')]
class ListHarvests extends Tool
{
    public function handle(Request $request): Response
    {
        Gate::authorize(TenantPermission::HarvestsView->value);

        $rows = Harvest::with(['location:id,name', 'hive:id,name'])
            ->when($request->get('year'), fn ($q, $y) => $q->whereYear('harvested_on', (int) $y))
            ->orderByDesc('harvested_on')->limit(100)->get();

        if ($rows->isEmpty()) {
            return Response::text('Žádné záznamy o medu.');
        }

        $lines = $rows->map(fn ($h) => sprintf(
            '%s: %s kg, %s%s%s',
            $h->harvested_on->toDateString(),
            $h->amount_kg,
            $h->location?->name,
            $h->hive ? ' / '.$h->hive->name : '',
            $h->honey_type ? " ({$h->honey_type})" : '',
        ));

        return Response::text($lines->implode("\n")."\nCelkem: ".number_format((float) $rows->sum('amount_kg'), 2, ',', ' ').' kg');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['year' => $schema->integer()->description('Rok, např. 2026 (nepovinné)')];
    }
}
