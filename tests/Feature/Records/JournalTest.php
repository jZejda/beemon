<?php

namespace Tests\Feature\Records;

use App\Actions\Records\RecordIntervention;
use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\InterventionType;
use App\Enums\TenantRole;
use App\Models\Hive;
use App\Models\Intervention;
use App\Models\Location;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\Treatment;
use App\Models\User;
use App\Support\Journal;
use App\Support\ResolutionException;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private Location $garden;

    private Location $forest;

    private Hive $first;

    private Hive $second;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tenant = app(CreateTenant::class)->handle('Včelín', 'vlastnik@example.com');
        $this->owner = User::where('email', 'vlastnik@example.com')->firstOrFail();

        app(TenantManager::class)->set($this->tenant);
        $this->garden = Location::create(['name' => 'Zahrada']);
        $this->forest = Location::create(['name' => 'Les']);
        $this->first = Hive::create(['name' => 'Úl 1', 'location_id' => $this->garden->id]);
        $this->second = Hive::create(['name' => 'Úl 2', 'location_id' => $this->garden->id]);
        app(TenantManager::class)->set(null);
    }

    public function test_one_form_records_feeding_for_several_hives(): void
    {
        $this->record(['type' => 'feeding', 'hives' => [$this->first->id, $this->second->id], 'data' => ['feed' => 'Invert', 'amount' => 2, 'unit' => 'l', 'cizi' => 'x']])
            ->assertSessionHasNoErrors();

        $rows = Intervention::withoutGlobalScope(TenantScope::class)->get();
        $this->assertCount(2, $rows);
        $this->assertArrayNotHasKey('cizi', $rows[0]->data ?? []);
        $this->assertSame($this->garden->id, $rows[0]->location_id);
    }

    public function test_required_fields_and_related_hive_are_checked(): void
    {
        $this->record(['type' => 'feeding', 'hives' => [$this->first->id]])->assertSessionHasErrors(['data.feed', 'data.amount']);
        $this->record(['type' => 'merge', 'hives' => [$this->first->id]])->assertSessionHasErrors('related_hive');
        $this->record(['type' => 'merge', 'hives' => [$this->first->id], 'related_hive' => $this->first->id])->assertSessionHasErrors('hives');
    }

    public function test_treatment_from_journal_lands_in_treatment_records(): void
    {
        $this->record(['type' => 'treatment', 'hives' => [$this->first->id], 'data' => ['product' => 'Varidol', 'batch' => 'A1', 'withdrawal_days' => 0]])
            ->assertSessionHasNoErrors();

        $treatment = Treatment::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $this->assertSame(['Varidol', 'A1', 0], [$treatment->product, $treatment->batch, $treatment->withdrawal_days]);
        $this->assertSame(0, Intervention::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_moves_keep_history_and_whole_location_records_follow_it(): void
    {
        app(TenantManager::class)->set($this->tenant);
        $this->actingAs($this->owner);
        Treatment::create(['location_id' => $this->garden->id, 'treated_on' => today()->subDays(10), 'product' => 'Před přesunem']);
        Treatment::create(['location_id' => $this->garden->id, 'treated_on' => today()->subDay(), 'product' => 'Po přesunu']);

        app(RecordIntervention::class)->handle(['type' => 'move', 'hives' => [$this->first->id], 'to_location' => 'Les', 'occurred_on' => today()->subDays(5)->toDateString()], $this->owner);

        $hive = $this->first->fresh() ?? $this->fail();
        $this->assertSame($this->forest->id, $hive->location_id);
        $this->assertSame($this->garden->id, $hive->locationOn(today()->subDays(6)->toDateString()));
        $this->assertSame($this->forest->id, $hive->locationOn(today()->toDateString()));
        $this->assertSame(1, $hive->interventions()->count());

        $summaries = Journal::entries(['hive' => $hive])->pluck('summary');
        $this->assertContains('Před přesunem', $summaries);
        $this->assertNotContains('Po přesunu', $summaries);
        $this->assertContains('Zahrada → Les', $summaries);

        $this->expectException(ResolutionException::class);
        app(RecordIntervention::class)->handle(['type' => 'move', 'hives' => [$this->first->id], 'to_location' => 'Les'], $this->owner);
    }

    public function test_backdated_older_move_does_not_change_current_location(): void
    {
        app(TenantManager::class)->set($this->tenant);
        $action = app(RecordIntervention::class);
        $action->handle(['type' => 'move', 'hives' => [$this->first->id], 'to_location' => 'Les'], $this->owner);
        $action->handle(['type' => 'move', 'hives' => [$this->first->id], 'to_location' => 'Les', 'occurred_on' => today()->subDays(30)->toDateString()], $this->owner);

        $hive = $this->first->fresh() ?? $this->fail();
        $this->assertSame($this->forest->id, $hive->location_id);
        $this->assertSame(2, $hive->interventions()->count());
    }

    public function test_editing_hive_location_is_logged_as_move(): void
    {
        $this->asMember()->patch(route('hives.update', $this->first->id), ['name' => 'Úl 1', 'location_id' => $this->forest->id])
            ->assertSessionHasNoErrors();

        $move = Intervention::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $this->assertSame(InterventionType::Move, $move->type);
        $this->assertSame([$this->garden->id, $this->forest->id], [$move->from_location_id, $move->location_id]);
    }

    public function test_pages_render_and_permissions_and_tenants_are_enforced(): void
    {
        $this->record(['type' => 'inspection', 'hives' => [$this->first->id], 'data' => ['queen_seen' => '1', 'strength_frames' => 9]]);
        $this->asMember()->get(route('journal.index'))->assertOk()->assertInertia(fn ($page) => $page->has('entries', 1));
        $this->asMember()->get(route('hives.show', $this->first->id))->assertOk()->assertInertia(fn ($page) => $page->has('journal', 1));
        $id = Intervention::withoutGlobalScope(TenantScope::class)->firstOrFail()->id;

        $viewer = app(InviteMember::class)->handle($this->tenant, 'clen@example.com', TenantRole::Viewer);
        $this->app['auth']->forgetGuards();
        app(TenantManager::class)->set(null);
        $this->actingAs(User::findOrFail($viewer->id))->withSession(['tenant_id' => $this->tenant->id]);
        $this->get(route('journal.index'))->assertOk();
        $this->post(route('journal.store'), ['type' => 'other', 'note' => 'x', 'hives' => [$this->first->id]])->assertForbidden();

        $this->app['auth']->forgetGuards();
        app(TenantManager::class)->set(null);
        $other = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        $this->actingAs(User::where('email', 'cizi@example.com')->firstOrFail())->withSession(['tenant_id' => $other->id]);
        $this->delete(route('journal.destroy', $id))->assertNotFound();
        $this->post(route('journal.store'), ['type' => 'other', 'note' => 'x', 'hives' => [$this->first->id]])->assertSessionHasErrors('hives');
    }

    /** @param array<string, mixed> $data */
    private function record(array $data): TestResponse
    {
        return $this->asMember()->post(route('journal.store'), $data);
    }

    private function asMember(): static
    {
        app(TenantManager::class)->set(null);

        return $this->actingAs($this->owner)->withSession(['tenant_id' => $this->tenant->id]);
    }
}
