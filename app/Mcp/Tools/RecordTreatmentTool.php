<?php

namespace App\Mcp\Tools;

use App\Actions\Records\RecordTreatment;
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

#[Name('record_treatment')]
#[Description('Zapíše ošetření včel (léčení, krmení apod.) na stanovišti nebo v konkrétním úlu. Uveď stanoviště, nebo úl.')]
class RecordTreatmentTool extends Tool
{
    public function handle(Request $request, RecordTreatment $action): Response
    {
        Gate::authorize(TenantPermission::TreatmentsManage->value);

        try {
            $treatment = $action->handle($request->all(), $request->user());
        } catch (ResolutionException $e) {
            return Response::error($e->getMessage());
        } catch (ValidationException $e) {
            return Response::error(collect($e->errors())->flatten()->implode(' '));
        }

        $treatment->load(['location:id,name', 'hive:id,name']);

        return Response::text(sprintf(
            'Zapsáno ošetření: %s, %s%s, %s (záznam #%d).',
            $treatment->product,
            $treatment->location->name,
            $treatment->hive ? ' / '.$treatment->hive->name : ' (celé stanoviště)',
            $treatment->treated_on->toDateString(),
            $treatment->id,
        ));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'product' => $schema->string()->description('Přípravek nebo druh ošetření, např. Formidol')->required(),
            'location' => $schema->string()->description('Název nebo ID stanoviště (když se ošetřilo celé stanoviště)'),
            'hive' => $schema->string()->description('Název nebo ID úlu (když se ošetřil jeden úl)'),
            'treated_on' => $schema->string()->description('Datum YYYY-MM-DD, výchozí dnes'),
            'dose' => $schema->string()->description('Dávka'),
            'batch' => $schema->string()->description('Šarže přípravku'),
            'supplier' => $schema->string()->description('Dodavatel'),
            'withdrawal_days' => $schema->integer()->description('Ochranná lhůta ve dnech'),
            'note' => $schema->string()->description('Poznámka'),
        ];
    }
}
