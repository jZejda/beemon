<?php

namespace App\Mcp\Tools;

use App\Enums\TenantPermission;
use App\Models\Hive;
use App\Models\Location;
use App\Support\NameResolver;
use App\Support\ResolutionException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('list_hives')]
#[Description('Vypíše úly včetně označení na štítku (kód v hranatých závorkách), volitelně jen z jednoho stanoviště. Úl jde dohledat i podle označení.')]
class ListHives extends Tool
{
    public function handle(Request $request): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        try {
            $location = $request->get('location') ? NameResolver::location($request->get('location')) : null;
        } catch (ResolutionException $e) {
            return Response::error($e->getMessage());
        }

        $rows = Hive::with('location:id,name')
            ->when($location instanceof Location, fn ($q) => $q->where('location_id', $location->id))
            ->orderBy('name')->get()
            ->map(fn ($h) => "{$h->id}: {$h->name}".($h->code ? " [{$h->code}]" : '')." (stanoviště {$h->location?->name})");

        return Response::text($rows->isEmpty() ? 'Žádné úly.' : $rows->implode("\n"));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'location' => $schema->string()->description('Název nebo ID stanoviště (nepovinné)'),
        ];
    }
}
