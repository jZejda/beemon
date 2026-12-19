<?php

namespace App\Mcp\Tools;

use App\Enums\TenantPermission;
use App\Models\Location;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('list_locations')]
#[Description('Vypíše stanoviště (lokality) včelařství s počtem úlů.')]
class ListLocations extends Tool
{
    public function handle(Request $request): Response
    {
        Gate::authorize(TenantPermission::LocationsView->value);

        $rows = Location::withCount('hives')->orderBy('name')->get()
            ->map(fn ($l) => "{$l->id}: {$l->name} ({$l->hives_count} úlů)");

        return Response::text($rows->isEmpty() ? 'Žádná stanoviště.' : $rows->implode("\n"));
    }
}
