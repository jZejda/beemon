<?php

namespace App\Mcp\Tools;

use App\Enums\TenantPermission;
use App\Models\Treatment;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('list_treatments')]
#[Description('Vypíše ošetření včelstev (nejnovější první), volitelně za jeden rok.')]
class ListTreatments extends Tool
{
    public function handle(Request $request): Response
    {
        Gate::authorize(TenantPermission::TreatmentsView->value);

        $rows = Treatment::with(['location:id,name', 'hive:id,name'])
            ->when($request->get('year'), fn ($q, $y) => $q->whereYear('treated_on', (int) $y))
            ->orderByDesc('treated_on')->limit(100)->get();

        if ($rows->isEmpty()) {
            return Response::text('Žádná ošetření.');
        }

        return Response::text($rows->map(fn ($t) => sprintf(
            '%s: %s, %s%s',
            $t->treated_on->toDateString(),
            $t->product,
            $t->location?->name,
            $t->hive ? ' / '.$t->hive->name : ' (celé stanoviště)',
        ))->implode("\n"));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['year' => $schema->integer()->description('Rok, např. 2026 (nepovinné)')];
    }
}
