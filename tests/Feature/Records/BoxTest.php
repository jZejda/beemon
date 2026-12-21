<?php

namespace Tests\Feature\Records;

use App\Actions\Tenants\CreateTenant;
use App\Models\Box;
use App\Models\BoxPlacement;
use App\Models\CustomFrameSize;
use App\Models\Hive;
use App\Models\Intervention;
use App\Models\Location;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BoxTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private Hive $first;

    private Hive $second;

    /** @var list<int> */
    private array $boxes;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tenant = app(CreateTenant::class)->handle('Včelín', 'vlastnik@example.com');
        $this->owner = User::where('email', 'vlastnik@example.com')->firstOrFail();

        app(TenantManager::class)->set($this->tenant);
        $location = Location::create(['name' => 'Zahrada']);
        $this->first = Hive::create(['name' => 'Úl 1', 'location_id' => $location->id]);
        $this->second = Hive::create(['name' => 'Úl 2', 'location_id' => $location->id]);
        app(TenantManager::class)->set(null);

        $this->asOwner()->post(route('boxes.store'), ['frame_size' => '39x24', 'count' => 2])->assertSessionHasNoErrors();
        $this->asOwner()->post(route('boxes.store'), ['frame_size' => '39x12', 'count' => 1]);
        $this->boxes = array_values(Box::withoutGlobalScope(TenantScope::class)->orderBy('id')->pluck('id')->all());
    }

    public function test_boxes_get_sequential_codes(): void
    {
        $this->assertSame([11, 11, 11], Box::withoutGlobalScope(TenantScope::class)->pluck('frames')->all());
        $this->assertSame(['N-1', 'N-2', 'N-3'], Box::withoutGlobalScope(TenantScope::class)->orderBy('id')->pluck('code')->all());
    }

    public function test_arranging_keeps_history_and_writes_journal(): void
    {
        [$a, $b, $c] = $this->boxes;
        $spring = today()->subDays(60)->toDateString();
        $summer = today()->subDays(10)->toDateString();

        $this->arrange($spring, [$this->first->id => [[$a, 'warm'], [$b, 'warm']]])->assertSessionHasNoErrors();
        // Prohození, otočení a přesun polovičního nástavku ze skladu.
        $this->arrange($summer, [$this->first->id => [[$b, 'cold'], [$c, null]], $this->second->id => [[$a, 'warm']]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$a, $b], $this->stack($this->first->id, today()->subDays(30)->toDateString()));
        $this->assertSame([$b, $c], $this->stack($this->first->id, today()->toDateString()));
        $this->assertSame([$a], $this->stack($this->second->id, today()->toDateString()));

        $changes = Intervention::withoutGlobalScope(TenantScope::class)
            ->where('hive_id', $this->first->id)->whereDate('occurred_on', $summer)->firstOrFail()->data['changes'] ?? '';
        $this->assertStringContainsString('odebrán N-1', $changes);
        $this->assertStringContainsString('N-2 (39×24) otočen: studená stavba', $changes);
        $this->assertStringContainsString('přidán N-3 (39×12)', $changes);

        $this->asOwner()->get(route('boxes.index', ['date' => today()->subDays(30)->toDateString()]))->assertOk()
            ->assertInertia(fn ($page) => $page->has('stacks.0.boxes', 2)->has('storage', 1)->where('isToday', false));
    }

    public function test_change_cannot_precede_last_change_and_used_box_is_only_retired(): void
    {
        [$a, $b] = $this->boxes;
        $this->arrange(today()->toDateString(), [$this->first->id => [[$a, null]]]);
        $this->arrange(today()->subDay()->toDateString(), [$this->first->id => []])->assertSessionHasErrors('boxes');

        $this->asOwner()->delete(route('boxes.destroy', $a))->assertSessionHasErrors('boxes');
        $this->arrange(today()->toDateString(), [$this->first->id => [[$b, null]]]);
        $this->assertSame([$b], $this->stack($this->first->id, today()->toDateString()));
        // Založeno a zrušeno týž den: historie nevzniká.
        $this->assertSame(1, BoxPlacement::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_foreign_tenant_cannot_use_boxes(): void
    {
        $this->app['auth']->forgetGuards();
        app(TenantManager::class)->set(null);
        $other = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        $this->actingAs(User::where('email', 'cizi@example.com')->firstOrFail())->withSession(['tenant_id' => $other->id]);

        $this->post(route('boxes.arrange'), ['date' => today()->toDateString(), 'stacks' => [['hive_id' => $this->first->id, 'boxes' => [['id' => $this->boxes[0]]]]]])
            ->assertSessionHasErrors(['stacks.0.hive_id', 'stacks.0.boxes.0.id']);
        $this->delete(route('boxes.destroy', $this->boxes[0]))->assertNotFound();
    }

    public function test_custom_and_favorite_sizes_come_first_and_footprint_is_checked(): void
    {
        $this->asOwner()->post(route('frame-sizes.store'), ['name' => 'Tátova', 'width' => 42, 'height' => 20])->assertSessionHasNoErrors();
        $this->asOwner()->post(route('frame-sizes.favorite'), ['code' => '37x30', 'favorite' => true])->assertSessionHasNoErrors();
        $custom = CustomFrameSize::withoutGlobalScope(TenantScope::class)->whereNull('preset')->firstOrFail();

        $this->asOwner()->get(route('frame-sizes.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('sizes.0.code', '37x30')->where('sizes.0.label', '37×30 Čechoslovák')
            ->where('sizes.1.label', '42×20 Tátova')->where('sizes.2.favorite', false));

        $this->asOwner()->post(route('boxes.store'), ['frame_size' => "c{$custom->id}", 'count' => 1])->assertSessionHasNoErrors();
        $own = Box::withoutGlobalScope(TenantScope::class)->latest('id')->firstOrFail()->id;

        $this->arrange(today()->toDateString(), [$this->first->id => [[$this->boxes[0], null], [$own, null]]])->assertSessionHasErrors('boxes');
        $this->asOwner()->delete(route('frame-sizes.destroy', $custom->id))->assertSessionHasErrors('frame_size');
        $this->asOwner()->post(route('boxes.store'), ['frame_size' => 'c999999', 'count' => 1])->assertSessionHasErrors('frame_size');
    }

    public function test_frames_excluder_and_note_are_saved_with_history(): void
    {
        [$a, $b, $c] = $this->boxes;
        $spring = today()->subDays(60)->toDateString();
        $save = fn (string $date, int $frames, bool $excluder, ?string $note) => $this->asOwner()->post(route('boxes.arrange'), [
            'date' => $date,
            'stacks' => [['hive_id' => $this->first->id, 'boxes' => [
                ['id' => $a, 'frames' => $frames, 'excluder' => $excluder, 'note' => $note],
                ['id' => $b],
            ]]],
            'storage' => [['id' => $c, 'frames' => 7, 'note' => 'ke slepení']],
        ])->assertSessionHasNoErrors();

        $save($spring, 5, false, 'oddělek');
        $save(today()->toDateString(), 11, true, 'plodiště');

        $rows = BoxPlacement::withoutGlobalScope(TenantScope::class)->where('box_id', $a)->orderBy('from_date')->get();
        $this->assertSame([5, 11], $rows->pluck('frames')->all());
        $this->assertSame([false, true], $rows->pluck('excluder_above')->all());

        $boxes = Box::withoutGlobalScope(TenantScope::class)->get()->keyBy('id');
        $this->assertSame([11, 'plodiště'], [$boxes[$a]->frames, $boxes[$a]->note]);
        $this->assertSame([7, 'ke slepení'], [$boxes[$c]->frames, $boxes[$c]->note]);

        $changes = Intervention::withoutGlobalScope(TenantScope::class)->whereDate('occurred_on', today())->firstOrFail()->data['changes'] ?? '';
        $this->assertStringContainsString('rámků 5 → 11', $changes);
        $this->assertStringContainsString('mřížka nad N-1 vložena', $changes);

        $this->asOwner()->get(route('boxes.index', ['date' => today()->subDays(30)->toDateString()]))
            ->assertInertia(fn ($page) => $page->where('stacks.0.boxes.0.frames', 5)->where('stacks.0.boxes.0.excluder', false));
    }

    /** @param array<int, list<array{int, string|null}>> $stacks */
    private function arrange(string $date, array $stacks): TestResponse
    {
        return $this->asOwner()->post(route('boxes.arrange'), [
            'date' => $date,
            'stacks' => collect($stacks)->map(fn (array $boxes, int $hive) => [
                'hive_id' => $hive,
                'boxes' => array_map(fn (array $b) => ['id' => $b[0], 'orientation' => $b[1]], $boxes),
            ])->values()->all(),
        ]);
    }

    /** @return array<int, int> */
    private function stack(int $hiveId, string $date): array
    {
        return BoxPlacement::withoutGlobalScope(TenantScope::class)->where('hive_id', $hiveId)->on($date)->orderBy('position')->pluck('box_id')->all();
    }

    private function asOwner(): static
    {
        app(TenantManager::class)->set(null);

        return $this->actingAs($this->owner)->withSession(['tenant_id' => $this->tenant->id]);
    }
}
