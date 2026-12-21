<?php

namespace App\Mcp\Tools;

use App\Enums\TenantPermission;
use App\Support\Journal;
use App\Support\NameResolver;
use App\Support\ResolutionException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('list_journal')]
#[Description('Vypíše deník (zásahy, ošetření, med; nejnovější první), volitelně pro úl, stanoviště a rok.')]
class ListJournal extends Tool
{
    public function handle(Request $request): Response
    {
        Gate::authorize(TenantPermission::JournalView->value);

        try {
            $entries = Journal::entries([
                'hive' => $request->get('hive') ? NameResolver::hive($request->get('hive')) : null,
                'location' => $request->get('location') ? NameResolver::location($request->get('location')) : null,
                'year' => $request->get('year') ? (int) $request->get('year') : null,
            ], 200);
        } catch (ResolutionException $e) {
            return Response::error($e->getMessage());
        }

        if ($entries->isEmpty()) {
            return Response::text('Deník je prázdný.');
        }

        return Response::text($entries->map(fn (array $e) => implode(' | ', array_filter([
            $e['date'], $e['label'], $e['hive'] ?? "{$e['location']} (celé stanoviště)", $e['summary'], $e['note'],
        ])))->implode("\n"));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'hive' => $schema->string()->description('Úl (nepovinné)'),
            'location' => $schema->string()->description('Stanoviště (nepovinné)'),
            'year' => $schema->integer()->description('Rok (nepovinné)'),
        ];
    }
}
