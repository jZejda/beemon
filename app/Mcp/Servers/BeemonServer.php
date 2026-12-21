<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\HiveWeightSummary;
use App\Mcp\Tools\ListHarvests;
use App\Mcp\Tools\ListHives;
use App\Mcp\Tools\ListJournal;
use App\Mcp\Tools\ListLocations;
use App\Mcp\Tools\ListTreatments;
use App\Mcp\Tools\RecordHarvestTool;
use App\Mcp\Tools\RecordInterventionTool;
use App\Mcp\Tools\RecordTreatmentTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Beemon')]
#[Version('1.0.0')]
#[Instructions('Správa včelařství: stanoviště, úly, váhy, vytočený med, ošetření a deník zásahů (krmení, prohlídky, matky, přesuny). Před zápisem zjisti názvy stanovišť a úlů přes list_locations a list_hives. Datum posílej ve formátu YYYY-MM-DD, když uživatel neřekl konkrétní den, zeptej se, nebo použij dnešek jen pokud to dává smysl. Množství medu je v kilogramech.')]
class BeemonServer extends Server
{
    protected array $tools = [
        ListLocations::class,
        ListHives::class,
        HiveWeightSummary::class,
        ListHarvests::class,
        RecordHarvestTool::class,
        ListTreatments::class,
        RecordTreatmentTool::class,
        ListJournal::class,
        RecordInterventionTool::class,
    ];
}
