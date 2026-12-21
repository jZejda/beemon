<?php

namespace App\Mcp\Tools;

use App\Actions\Records\RecordIntervention;
use App\Enums\InterventionType;
use App\Enums\TenantPermission;
use App\Support\ResolutionException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('record_intervention')]
#[Description('Zapíše zásah včelaře do deníku: krmení, prohlídka, matka, nástavky, přesun rámků či včelstva apod. Cílem je jeden nebo více úlů (hives), nebo celé stanoviště (location).')]
class RecordInterventionTool extends Tool
{
    public function handle(Request $request, RecordIntervention $action): Response
    {
        Gate::authorize(TenantPermission::JournalManage->value);

        try {
            $count = $action->handle($request->all(), $request->user());
        } catch (ResolutionException|ValidationException $e) {
            return Response::error($e->getMessage());
        }

        return Response::text("Zapsáno záznamů: {$count}.");
    }

    public function schema(JsonSchema $schema): array
    {
        $fields = collect(InterventionType::cases())->map(fn (InterventionType $t) => $t->value.' ('.$t->label().'): '.(collect($t->fields())
            ->map(fn (array $f) => $f['name'].($f['required'] ? '*' : '').($f['options'] ? ' ['.implode('|', $f['options']).']' : ''))
            ->implode(', ') ?: 'bez polí'))->implode('; ');

        return [
            'type' => $schema->string()->enum(array_column(InterventionType::cases(), 'value'))->required(),
            'hives' => $schema->array()->items($schema->string())->description('Názvy, označení nebo ID úlů'),
            'location' => $schema->string()->description('Stanoviště; bez hives platí pro všechny jeho úly'),
            'occurred_on' => $schema->string()->description('Datum YYYY-MM-DD, výchozí dnes'),
            'data' => $schema->object()->description('Pole podle typu, hvězdička = povinné. '.$fields),
            'related_hive' => $schema->string()->description('Cílový úl u frames a merge (povinný), u split nepovinný'),
            'to_location' => $schema->string()->description('Cílové stanoviště u move'),
            'note' => $schema->string()->description('Poznámka, povinná u other'),
        ];
    }
}
