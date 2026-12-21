<?php

namespace Tests\Feature\Weight;

use App\Actions\Monitoring\DetectWeightDrops;
use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\TenantRole;
use App\Models\Device;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WeightReading;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DeviceMoveTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private Hive $from;

    private Hive $to;

    private Device $device;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tenant = app(CreateTenant::class)->handle('Včelín', 'vlastnik@example.com');
        $this->owner = User::where('email', 'vlastnik@example.com')->firstOrFail();

        app(TenantManager::class)->set($this->tenant);
        $location = Location::create(['name' => 'Zahrada']);
        $this->from = Hive::create(['name' => 'Úl 1', 'location_id' => $location->id]);
        $this->to = Hive::create(['name' => 'Úl 2', 'location_id' => $location->id]);
        $this->device = new Device(['name' => 'Váha 1', 'hive_id' => $this->from->id, 'active' => true]);
        $this->key = $this->device->issueKey();
        $this->device->save();
        app(TenantManager::class)->set(null);
    }

    public function test_moved_scale_keeps_key_and_history(): void
    {
        $old = ['weight_g' => 40000, 'measured_at' => now()->subHour()->toIso8601String()];
        $this->ingest($old)->assertCreated();

        $this->move($this->to->id)->assertRedirect()->assertSessionHasNoErrors();

        $this->ingest(['weight_g' => 30000])->assertCreated();
        // Opakované odeslání starého měření po přesunu.
        $this->ingest($old)->assertOk();

        $this->assertSame(
            [$this->from->id, $this->to->id],
            WeightReading::withoutGlobalScope(TenantScope::class)->orderBy('measured_at')->pluck('hive_id')->all(),
        );
    }

    public function test_scale_cannot_be_moved_to_foreign_hive(): void
    {
        $other = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        app(TenantManager::class)->set($other);
        $location = Location::create(['name' => 'Les']);
        $foreign = Hive::create(['name' => 'Cizí úl', 'location_id' => $location->id]);
        app(TenantManager::class)->set(null);

        $this->move($foreign->id)->assertSessionHasErrors('hive_id');
        $this->assertSame($this->from->id, $this->device->fresh()?->hive_id);
    }

    public function test_beekeeper_cannot_move_scale(): void
    {
        $member = app(InviteMember::class)->handle($this->tenant, 'clen@example.com', TenantRole::Beekeeper);

        $this->actingAs(User::findOrFail($member->id))
            ->withSession(['tenant_id' => $this->tenant->id])
            ->post(route('devices.move', $this->device->id), ['hive_id' => $this->to->id])
            ->assertForbidden();
    }

    public function test_replacing_a_scale_is_not_reported_as_weight_drop(): void
    {
        app(TenantManager::class)->set($this->tenant);
        $lighter = new Device(['name' => 'Váha 2', 'hive_id' => $this->from->id, 'active' => true]);
        $lighter->issueKey();
        $lighter->save();

        foreach ([[120, $this->device, 45000], [90, $this->device, 45000], [5, $lighter, 30000]] as [$ago, $device, $grams]) {
            WeightReading::create([
                'hive_id' => $this->from->id, 'device_id' => $device->id,
                'measured_at' => now()->subMinutes($ago), 'weight_g' => $grams,
            ]);
        }

        $this->assertCount(0, app(DetectWeightDrops::class)->handle());
    }

    /** @param array<string, mixed> $data */
    private function ingest(array $data): TestResponse
    {
        return $this->postJson('/api/v1/ingest/weight', $data, ['X-Api-Key' => $this->key]);
    }

    private function move(int $hiveId): TestResponse
    {
        app(TenantManager::class)->set(null);

        return $this->actingAs($this->owner)
            ->withSession(['tenant_id' => $this->tenant->id])
            ->post(route('devices.move', $this->device->id), ['hive_id' => $hiveId]);
    }
}
