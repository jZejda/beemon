<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Records\ArrangeBoxes;
use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Box;
use App\Models\BoxPlacement;
use App\Models\Hive;
use App\Models\Location;
use App\Support\FrameCatalog;
use App\Support\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BoxController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        $locations = Location::orderBy('name')->get(['id', 'name']);
        $locationId = $locations->firstWhere('id', $request->integer('location'))->id ?? $locations->first()?->id;
        $today = today()->toDateString();
        $asked = $request->string('date')->value();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $asked) && $asked < $today ? $asked : $today;

        $hives = Hive::orderBy('name')->get()->filter(fn (Hive $h) => $h->locationOn($date) === $locationId);
        $placements = BoxPlacement::with('box')->on($date)->orderBy('position')->get();

        $sizes = FrameCatalog::all();

        return Inertia::render('boxes/index', [
            'locations' => $locations,
            'locationId' => $locationId,
            'date' => $date,
            'isToday' => $date === $today,
            'stacks' => $hives->map(fn (Hive $h) => [
                'hive_id' => $h->id,
                'name' => $h->name,
                'code' => $h->code,
                'boxes' => $placements->where('hive_id', $h->id)
                    ->map(fn (BoxPlacement $p) => $this->box($p->box, $sizes->get($p->box->frame_size), $p))->values(),
            ])->values(),
            'storage' => Box::whereNull('retired_on')->whereNotIn('id', $placements->pluck('box_id'))->orderBy('code')->get()
                ->map(fn (Box $b) => $this->box($b, $sizes->get($b->frame_size))),
            'sizes' => $sizes->values(),
        ]);
    }

    /** Založí jeden či více nástavků do skladu, označení čísluje samo. */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        $data = $request->validate([
            'frame_size' => ['required', Rule::in(FrameCatalog::all()->keys()->all())],
            'count' => ['required', 'integer', 'min:1', 'max:50'],
            'frames' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $number = Box::pluck('code')->map(fn (string $c) => preg_match('/^N-(\d+)$/', $c, $m) ? (int) $m[1] : 0)->max() ?? 0;

        for ($i = 1; $i <= (int) $data['count']; $i++) {
            Box::create(['code' => 'N-'.($number + $i), 'frame_size' => $data['frame_size'], 'frames' => $data['frames'] ?? Box::DEFAULT_FRAMES]);
        }

        return back();
    }

    /** Nástavek bez historie se smaže, použitý se jen vyřadí. */
    public function destroy(Box $box): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        if ($box->placements()->whereNull('to_date')->exists()) {
            return back()->withErrors(['boxes' => 'Nástavek je v úlu, nejdřív ho přesuň do skladu.']);
        }

        $box->placements()->exists() ? $box->update(['retired_on' => today()]) : $box->delete();

        return back();
    }

    public function arrange(Request $request, ArrangeBoxes $action): RedirectResponse
    {
        Gate::authorize(TenantPermission::HivesManage->value);

        $tenant = app(TenantManager::class)->id();
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'stacks' => ['required', 'array', 'max:100'],
            'stacks.*.hive_id' => ['required', 'integer', 'distinct', Rule::exists('hives', 'id')->where('tenant_id', $tenant)],
            'stacks.*.boxes' => ['present', 'array', 'max:20'],
            'stacks.*.boxes.*.id' => ['required', 'integer', Rule::exists('boxes', 'id')->where('tenant_id', $tenant)->whereNull('retired_on')],
            'stacks.*.boxes.*.orientation' => ['nullable', 'in:warm,cold'],
            'stacks.*.boxes.*.frames' => ['nullable', 'integer', 'min:1', 'max:20'],
            'stacks.*.boxes.*.excluder' => ['nullable', 'boolean'],
            'stacks.*.boxes.*.note' => ['nullable', 'string', 'max:200'],
            'storage' => ['nullable', 'array', 'max:500'],
            'storage.*.id' => ['required', 'integer', Rule::exists('boxes', 'id')->where('tenant_id', $tenant)->whereNull('retired_on')],
            'storage.*.frames' => ['nullable', 'integer', 'min:1', 'max:20'],
            'storage.*.note' => ['nullable', 'string', 'max:200'],
        ]);

        $stacks = [];

        foreach ($request->array('stacks') as $stack) {
            $boxes = [];

            foreach ($stack['boxes'] as $box) {
                $boxes[] = [
                    'id' => (int) $box['id'],
                    'orientation' => isset($box['orientation']) ? (string) $box['orientation'] : null,
                    'frames' => isset($box['frames']) ? (int) $box['frames'] : null,
                    'excluder' => (bool) ($box['excluder'] ?? false),
                ];
            }

            $stacks[] = ['hive_id' => (int) $stack['hive_id'], 'boxes' => $boxes];
        }

        DB::transaction(function () use ($request, $action, $stacks) {
            $action->handle($stacks, $request->string('date')->value(), $request->user());
            $this->updateBoxes($request);
        });

        return back();
    }

    /** Popis patří nástavku; počet rámků se tu mění jen u nástavků ve skladu. */
    private function updateBoxes(Request $request): void
    {
        $entries = array_values($request->array('storage'));

        foreach ($request->array('stacks') as $stack) {
            foreach ($stack['boxes'] ?? [] as $entry) {
                $entries[] = $entry;
            }
        }

        $boxes = Box::with(['placements' => fn ($q) => $q->whereNull('to_date')])
            ->whereKey(array_column($entries, 'id'))->get()->keyBy('id');

        foreach ($entries as $entry) {
            $box = $boxes->get((int) $entry['id']);

            if (! $box) {
                continue;
            }

            if (array_key_exists('note', $entry)) {
                $box->note = $entry['note'];
            }

            if (isset($entry['frames']) && $box->placements->isEmpty()) {
                $box->frames = (int) $entry['frames'];
            }

            $box->save();
        }
    }

    /**
     * @param  array{dimensions: string, height: float}|null  $size
     * @return array{id: int, code: string, size: string, height: float, frames: int, orientation: string|null, excluder: bool, note: string|null}
     */
    private function box(Box $box, ?array $size, ?BoxPlacement $placement = null): array
    {
        return [
            'id' => $box->id,
            'code' => $box->code,
            'size' => $size['dimensions'] ?? $box->frame_size,
            'height' => $size['height'] ?? 24.0,
            'frames' => $placement->frames ?? $box->frames,
            'orientation' => $placement?->orientation,
            'excluder' => $placement->excluder_above ?? false,
            'note' => $box->note,
        ];
    }
}
