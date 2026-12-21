<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\EnvironmentReading;
use App\Models\Gateway;
use App\Models\Hive;
use App\Models\IngestError;
use App\Models\WeightReading;
use App\Support\TenantManager;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class IngestLogController extends Controller
{
    private const PER_PAGE = 50;

    public function __invoke(Request $request): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        $request->validate([
            'tab' => ['nullable', 'in:readings,environment,errors'],
            'gateway' => ['nullable', 'integer'],
            'hive' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $tab = $request->string('tab')->value() ?: 'readings';

        $page = match ($tab) {
            'environment' => $this->environment($request),
            'errors' => $this->errors($request),
            default => $this->readings($request),
        };

        return Inertia::render('ingest-log/index', [
            'tab' => $tab,
            'filters' => [
                'gateway' => $request->integer('gateway') ?: null,
                'hive' => $request->integer('hive') ?: null,
                'from' => $request->string('from')->value() ?: null,
                'to' => $request->string('to')->value() ?: null,
            ],
            'rows' => $page->items(),
            'previousUrl' => $page->previousPageUrl(),
            'nextUrl' => $page->nextPageUrl(),
            'gateways' => Gateway::orderBy('name')->get(['id', 'name']),
            'hives' => Hive::orderBy('name')->get(['id', 'name']),
            'keepDays' => IngestError::KEEP_DAYS,
        ]);
    }

    /** @return Paginator<int, covariant array<string, mixed>> */
    private function readings(Request $request): Paginator
    {
        $query = WeightReading::query()
            ->select('weight_readings.*')
            ->addSelect(['previous_g' => DB::table('weight_readings as prev')
                ->select('prev.weight_g')
                ->whereColumn('prev.device_id', 'weight_readings.device_id')
                ->whereColumn('prev.measured_at', '<', 'weight_readings.measured_at')
                ->orderByDesc('prev.measured_at')
                ->limit(1)])
            ->when($request->integer('hive'), fn (Builder $q, int $id) => $q->where('hive_id', $id))
            ->when($request->integer('gateway'), fn (Builder $q, int $id) => $q->whereIn('device_id', Device::where('gateway_id', $id)->select('id')));

        $this->period($query, $request, 'measured_at');

        $devices = Device::with('gateway:id,name')->get()->keyBy('id');
        $hives = Hive::pluck('name', 'id');

        return $query->orderByDesc('measured_at')->orderByDesc('id')->simplePaginate(self::PER_PAGE)->withQueryString()
            ->through(function (WeightReading $r) use ($devices, $hives) {
                $device = $devices->get($r->device_id);
                $previous = $r->getAttribute('previous_g');

                return [
                    'id' => $r->id,
                    'measured_at' => $r->measured_at,
                    'received_at' => $r->getAttribute('created_at'),
                    'source' => $device?->gateway ? "{$device->gateway->name}, kanál {$device->channel}" : $device?->name,
                    'hive' => $hives->get($r->hive_id),
                    'weight_g' => $r->weight_g,
                    'delta_g' => $previous === null ? null : $r->weight_g - (int) $previous,
                    'battery_v' => $r->battery_v,
                    'temperature_c' => $r->temperature_c,
                ];
            });
    }

    /** @return Paginator<int, covariant array<string, mixed>> */
    private function environment(Request $request): Paginator
    {
        $query = EnvironmentReading::query()
            ->when($request->integer('gateway'), fn (Builder $q, int $id) => $q->where('gateway_id', $id))
            ->when($request->integer('hive'), fn (Builder $q, int $id) => $q->whereIn('location_id', Hive::whereKey($id)->select('location_id')));

        $this->period($query, $request, 'measured_at');

        $gateways = Gateway::pluck('name', 'id');

        return $query->orderByDesc('measured_at')->orderByDesc('id')->simplePaginate(self::PER_PAGE)->withQueryString()
            ->through(fn (EnvironmentReading $r) => [
                'id' => $r->id,
                'measured_at' => $r->measured_at,
                'received_at' => $r->getAttribute('created_at'),
                'source' => $gateways->get($r->gateway_id),
                'temperature_c' => $r->temperature_c,
                'humidity_pct' => $r->humidity_pct,
                'battery_v' => $r->battery_v,
            ]);
    }

    /** @return Paginator<int, covariant array<string, mixed>> */
    private function errors(Request $request): Paginator
    {
        $tenant = app(TenantManager::class)->id();
        $superAdmin = (bool) $request->user()?->is_super_admin;
        $canSeeIp = Gate::allows(TenantPermission::DevicesManage->value);

        $query = IngestError::with(['device:id,name', 'gateway:id,name'])
            ->where(fn (Builder $q) => $q->where('tenant_id', $tenant)
                ->when($superAdmin, fn (Builder $q) => $q->orWhereNull('tenant_id')))
            ->where('created_at', '>=', now()->subDays(IngestError::KEEP_DAYS))
            ->when($request->integer('gateway'), fn (Builder $q, int $id) => $q->where('gateway_id', $id))
            ->when($request->integer('hive'), fn (Builder $q, int $id) => $q->whereIn('device_id', Device::where('hive_id', $id)->select('id')));

        $this->period($query, $request, 'created_at');

        return $query->latest('id')->simplePaginate(self::PER_PAGE)->withQueryString()
            ->through(fn (IngestError $e) => [
                'id' => $e->id,
                'received_at' => $e->created_at,
                'source' => $e->gateway->name ?? $e->device->name ?? ($e->key_hint ? "neznámý klíč {$e->key_hint}…" : 'bez klíče'),
                'endpoint' => $e->endpoint,
                'status' => $e->status,
                'reason' => $e->reason,
                'payload' => $e->payload,
                'ip' => $canSeeIp ? $e->ip : null,
            ]);
    }

    /**
     * Dny se zadávají v místním čase, v databázi je UTC.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    private function period(Builder $query, Request $request, string $column): void
    {
        $zone = (string) config('app.display_timezone', 'Europe/Prague');

        if ($from = $request->string('from')->value()) {
            $query->where($column, '>=', Carbon::parse($from, $zone)->startOfDay()->utc());
        }

        if ($to = $request->string('to')->value()) {
            $query->where($column, '<=', Carbon::parse($to, $zone)->endOfDay()->utc());
        }
    }
}
