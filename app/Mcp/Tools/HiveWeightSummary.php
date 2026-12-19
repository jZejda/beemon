<?php

namespace App\Mcp\Tools;

use App\Enums\TenantPermission;
use App\Models\WeightReading;
use App\Support\NameResolver;
use App\Support\ResolutionException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('hive_weight_summary')]
#[Description('Shrnutí vážení úlu: poslední váha a změna za zvolený počet dní.')]
class HiveWeightSummary extends Tool
{
    public function handle(Request $request): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        $data = $request->validate([
            'hive' => ['required'],
            'days' => ['nullable', 'integer', 'between:1,365'],
        ]);

        try {
            $hive = NameResolver::hive($data['hive']);
        } catch (ResolutionException $e) {
            return Response::error($e->getMessage());
        }

        $days = (int) ($data['days'] ?? 7);
        $latest = $hive->readings()->orderByDesc('measured_at')->first();

        if (! $latest) {
            return Response::text("Úl {$hive->name} zatím nemá žádná měření.");
        }

        $first = WeightReading::where('hive_id', $hive->id)
            ->where('measured_at', '>=', now()->subDays($days))
            ->orderBy('measured_at')->first();

        $text = sprintf('Úl %s: poslední váha %.2f kg (%s).', $hive->name, $latest->weight_g / 1000, $latest->measured_at->toDateTimeString().' UTC');

        if ($first && $first->id !== $latest->id) {
            $text .= sprintf(' Změna za %d dní: %+.2f kg.', $days, ($latest->weight_g - $first->weight_g) / 1000);
        }

        return Response::text($text);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'hive' => $schema->string()->description('Název nebo ID úlu')->required(),
            'days' => $schema->integer()->description('Za kolik dní spočítat změnu, výchozí 7'),
        ];
    }
}
