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
                    ->map(fn (BoxPlacement $p) => $this->box($p->box, $p->orientation, $sizes->get($p->box->frame_size)))->values(),
            ])->values(),
            'storage' => Box::whereNull('retired_on')->whereNotIn('id', $placements->pluck('box_id'))->orderBy('code')->get()
                ->map(fn (Box $b) => $this->box($b, null, $sizes->get($b->frame_size))),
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
        ]);

        $stacks = [];

        foreach ($request->array('stacks') as $stack) {
            $boxes = [];

            foreach ($stack['boxes'] as $box) {
                $boxes[] = [
                    'id' => (int) $box['id'],
                    'orientation' => isset($box['orientation']) ? (string) $box['orientation'] : null,
                ];
            }

            $stacks[] = ['hive_id' => (int) $stack['hive_id'], 'boxes' => $boxes];
        }

        $action->handle($stacks, $request->string('date')->value(), $request->user());

        return back();
    }

    /**
     * @param  array{dimensions: string, height: float}|null  $size
     * @return array{id: int, code: string, size: string, height: float, frames: int, orientation: string|null}
     */
    private function box(Box $box, ?string $orientation, ?array $size): array
    {
        return [
            'id' => $box->id,
            'code' => $box->code,
            'size' => $size['dimensions'] ?? $box->frame_size,
            'height' => $size['height'] ?? 24.0,
            'frames' => $box->frames,
            'orientation' => $orientation,
        ];
    }
}
