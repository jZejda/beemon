<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Hive;
use App\Models\Location;
use App\Support\EnvironmentSeries;
use App\Support\HiveOverview;
use App\Support\Journal;
use App\Support\JournalForm;
use App\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HiveController extends Controller
{
    private const RANGES = ['24h' => 86400, '7d' => 604800, '30d' => 2592000];

    /** Cílový počet bodů v grafu, delší období se průměruje do intervalů. */
    private const CHART_POINTS = 300;

    public function index(): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        return Inertia::render('hives/index', [
            'hives' => HiveOverview::all(),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Tisknutelné štítky s QR kódem: všechny úly, nebo jen vybrané (?hives[]=ID). */
    public function labels(Request $request): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        $ids = collect($request->query('hives', []))->map(fn ($id) => (int) $id)->filter();

        $hives = Hive::with('location:id,name')
            ->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids->all()))
            ->orderBy('name')->limit(300)->get();

        return Inertia::render('hives/labels', [
            'labels' => $hives->map(fn (Hive $h) => [
                'id' => $h->id,
                'name' => $h->name,
                'code' => $h->code,
                'location' => $h->location?->name,
                'qr_url' => $h->qrUrl(),
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        Hive::create($this->validated($request));

        return back();
    }

    public function show(Request $request, Hive $hive): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        $range = array_key_exists($request->query('range'), self::RANGES) ? $request->query('range') : '7d';

        return Inertia::render('hives/show', [
            'hive' => $hive->load('location:id,name')->only(['id', 'name', 'code', 'description', 'location_id', 'location']) + ['qr_url' => $hive->qrUrl()],
            'locations' => Location::orderBy('name')->get(['id', 'name']),
            'range' => $range,
            'points' => $this->points($hive, self::RANGES[$range]),
            'devices' => $hive->devices()->with('gateway:id,name,location_id')->orderBy('name')->get()
                ->map(fn ($d) => [
                    ...$d->only(['id', 'name', 'api_key_hint', 'active', 'last_seen_at', 'channel']),
                    'gateway' => $d->gateway?->only(['id', 'name', 'location_id']),
                    'silent' => $d->isSilent(),
                ]),
            'environment' => EnvironmentSeries::by('location_id', $hive->location_id, self::RANGES[$range]),
            'moveTargets' => Hive::with('location:id,name')->whereKeyNot($hive->id)->orderBy('name')->get()
                ->map(fn (Hive $h) => ['id' => $h->id, 'name' => $h->name, 'code' => $h->code, 'location' => $h->location?->name, 'location_id' => $h->location_id]),
            'newKey' => session('new_key'),
            'journal' => Gate::allows(TenantPermission::JournalView->value) ? Journal::entries(['hive' => $hive], 15) : null,
            'journalForm' => Gate::allows(TenantPermission::JournalManage->value) ? JournalForm::data() : null,
        ]);
    }

    public function update(Request $request, Hive $hive): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        $hive->update($this->validated($request, $hive));

        return back();
    }

    public function destroy(Hive $hive): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        $hive->delete();

        return to_route('hives.index');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Hive $hive = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // Označení na štítku, v rámci včelařství jedinečné (ignoruje se u prázdného).
            'code' => ['nullable', 'string', 'max:50', Rule::unique('hives', 'code')
                ->where('tenant_id', app(TenantManager::class)->id())
                ->ignore($hive?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            // Vazba na stanoviště jen v rámci včelařství (Location má tenant scope).
            'location_id' => ['required', Rule::exists('locations', 'id')->where('tenant_id', app(TenantManager::class)->id())],
        ]);
    }

    /**
     * @return Collection<int, array{t: string, weight_g: int, temperature_c: float|null}>
     */
    private function points(Hive $hive, int $seconds): Collection
    {
        $bucket = max(1, intdiv($seconds, self::CHART_POINTS));

        return $hive->readings()
            ->where('measured_at', '>=', now()->subSeconds($seconds))
            ->orderBy('measured_at')
            ->get(['measured_at', 'weight_g', 'temperature_c'])
            ->groupBy(fn ($r) => intdiv($r->measured_at->getTimestamp(), $bucket))
            ->map(fn (Collection $rows) => [
                't' => $rows->first()->measured_at->toIso8601String(),
                'weight_g' => (int) round($rows->avg('weight_g')),
                'temperature_c' => $rows->whereNotNull('temperature_c')->isEmpty()
                    ? null
                    : round((float) $rows->whereNotNull('temperature_c')->avg('temperature_c'), 1),
            ])
            ->values();
    }
}
