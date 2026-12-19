<?php

namespace App\Mcp\Tools;

use App\Actions\Records\RecordHarvest;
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

#[Name('record_harvest')]
#[Description('Zapíše vytočený med na stanovišti (případně z konkrétního úlu). Např. „v květnu jsme na louce vytočili 50 kg“.')]
class RecordHarvestTool extends Tool
{
    public function handle(Request $request, RecordHarvest $action): Response
    {
        Gate::authorize(TenantPermission::HarvestsManage->value);

        try {
            $harvest = $action->handle($request->all(), $request->user());
        } catch (ResolutionException $e) {
            return Response::error($e->getMessage());
        } catch (ValidationException $e) {
            return Response::error(collect($e->errors())->flatten()->implode(' '));
        }

        $harvest->load(['location:id,name', 'hive:id,name']);

        return Response::text(sprintf(
            'Zapsáno: %s kg medu, %s%s, %s (záznam #%d).',
            $harvest->amount_kg,
            $harvest->location->name,
            $harvest->hive ? ' / '.$harvest->hive->name : '',
            $harvest->harvested_on->toDateString(),
            $harvest->id,
        ));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'location' => $schema->string()->description('Název nebo ID stanoviště')->required(),
            'amount_kg' => $schema->number()->description('Vytočené množství v kg')->required(),
            'harvested_on' => $schema->string()->description('Datum vytočení YYYY-MM-DD, výchozí dnes'),
            'hive' => $schema->string()->description('Název nebo ID úlu, pokud med pochází z jednoho úlu'),
            'honey_type' => $schema->string()->description('Druh medu, např. květový, lesní'),
            'note' => $schema->string()->description('Poznámka'),
        ];
    }
}
