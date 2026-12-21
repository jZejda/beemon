<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Gateway;
use App\Models\Hive;
use App\Models\Location;
use App\Support\EnvironmentSeries;
use App\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GatewayController extends Controller
{
    private const RANGES = ['24h' => 86400, '7d' => 604800, '30d' => 2592000];

    public function index(): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        return Inertia::render('gateways/index', [
            'gateways' => Gateway::with(['location:id,name', 'latestEnvironment'])->withCount('devices')->orderBy('name')->get()
                ->map(fn (Gateway $g) => $this->summary($g)),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        $gateway = new Gateway([...$this->validated($request), 'active' => true]);
        $key = $gateway->issueKey();
        $gateway->save();

        return to_route('gateways.show', $gateway)->with('new_key', ['device' => $gateway->name, 'key' => $key]);
    }

    public function show(Request $request, Gateway $gateway): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        $range = array_key_exists($request->query('range'), self::RANGES) ? $request->query('range') : '7d';
        $gateway->load(['location:id,name', 'latestEnvironment']);
        $devices = $gateway->devices()->with('hive.location:id,name')->get()->sortBy('channel', SORT_NATURAL)->values();

        return Inertia::render('gateways/show', [
            'gateway' => $this->summary($gateway),
            'channels' => $devices->map(fn (Device $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'channel' => $d->channel,
                'active' => $d->active,
                'silent' => $d->isSilent(),
                'last_seen_at' => $d->last_seen_at,
                'hive' => ['id' => $d->hive_id, 'name' => $d->hive?->name],
                'weight_g' => $d->hive?->readings()->where('device_id', $d->id)->latest('measured_at')->value('weight_g'),
                'other_location' => $d->hive?->location_id !== $gateway->location_id ? $d->hive?->location?->name : null,
            ]),
            // Na bránu jdou přiřadit jen úly ze stejného stanoviště.
            'hives' => Hive::where('location_id', $gateway->location_id)->orderBy('name')->get(['id', 'name', 'code']),
            'unknownChannels' => collect($gateway->unknown_channels ?? [])
                ->map(fn (string $seen, int|string $channel) => ['channel' => (string) $channel, 'seen_at' => $seen])
                ->values(),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
            'range' => $range,
            'environment' => EnvironmentSeries::by('gateway_id', $gateway->id, self::RANGES[$range]),
            'newKey' => session('new_key'),
        ]);
    }

    public function update(Request $request, Gateway $gateway): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        $gateway->update($this->validated($request, partial: true));

        return back();
    }

    public function regenerate(Gateway $gateway): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        $key = $gateway->issueKey();
        $gateway->save();

        return back()->with('new_key', ['device' => $gateway->name, 'key' => $key]);
    }

    public function destroy(Gateway $gateway): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        if ($gateway->devices()->exists()) {
            return back()->withErrors(['gateway' => 'Brána s váhami nejde smazat. Nejdřív odeber váhy, nebo bránu jen vypni.']);
        }

        $gateway->delete();

        return to_route('gateways.index');
    }

    /** Přiřadí kanál brány k úlu, tím vznikne váha. */
    public function storeChannel(Request $request, Gateway $gateway): RedirectResponse
    {
        Gate::authorize(TenantPermission::DevicesManage->value);

        $data = $request->validate([
            'channel' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,20}$/', Rule::unique('devices', 'channel')->where('gateway_id', $gateway->id)],
            'hive_id' => ['required', Rule::exists('hives', 'id')
                ->where('tenant_id', app(TenantManager::class)->id())
                ->where('location_id', $gateway->location_id)],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $device = new Device([
            'hive_id' => (int) $data['hive_id'],
            'name' => $data['name'] ?? "{$gateway->name} · kanál {$data['channel']}",
            'active' => true,
        ]);
        $device->gateway_id = $gateway->id;
        $device->channel = $data['channel'];
        $device->save();

        $pending = $gateway->unknown_channels ?? [];
        unset($pending[$data['channel']]);
        $gateway->forceFill(['unknown_channels' => $pending ?: null])->save();

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $partial = false): array
    {
        $sometimes = $partial ? ['sometimes'] : [];

        return $request->validate([
            'name' => [...$sometimes, 'required', 'string', 'max:255'],
            'location_id' => [...$sometimes, 'required', Rule::exists('locations', 'id')->where('tenant_id', app(TenantManager::class)->id())],
            'active' => ['sometimes', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function summary(Gateway $gateway): array
    {
        $env = $gateway->latestEnvironment;

        return [
            ...$gateway->only(['id', 'name', 'location_id', 'api_key_hint', 'active', 'last_seen_at']),
            'location' => $gateway->location?->name,
            'silent' => $gateway->isSilent(),
            'scales' => $gateway->devices_count ?? $gateway->devices()->count(),
            'temperature_c' => $env?->temperature_c,
            'humidity_pct' => $env?->humidity_pct,
            'battery_v' => $env?->battery_v,
        ];
    }
}
