<?php

namespace Tests\Feature\Records;

use App\Actions\Tenants\CreateTenant;
use App\Models\Gateway;
use App\Models\Hive;
use App\Models\IngestError;
use App\Models\Location;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class IngestLogTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private Gateway $gateway;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tenant = app(CreateTenant::class)->handle('Včelín', 'vlastnik@example.com');
        $this->owner = User::where('email', 'vlastnik@example.com')->firstOrFail();

        app(TenantManager::class)->set($this->tenant);
        $location = Location::create(['name' => 'Zahrada']);
        $hive = Hive::create(['name' => 'Úl 1', 'location_id' => $location->id]);
        $this->gateway = new Gateway(['name' => 'Brána', 'location_id' => $location->id, 'active' => true]);
        $this->key = $this->gateway->issueKey();
        $this->gateway->save();
        $this->gateway->devices()->forceCreate(['hive_id' => $hive->id, 'name' => 'Váha', 'channel' => '1', 'tenant_id' => $this->tenant->id]);
        app(TenantManager::class)->set(null);
    }

    public function test_rejected_and_partial_requests_are_logged(): void
    {
        $this->send(['readings' => [['channel' => '1', 'weight_g' => 40000]]])->assertCreated();
        $this->assertSame(0, IngestError::count());

        $this->send(['readings' => [['channel' => '9', 'weight_g' => 1]]])->assertOk();
        $this->send(['readings' => 'nesmysl'])->assertUnprocessable();
        $this->send(['readings' => []], 'bmg_neznamy-klic')->assertUnauthorized();
        $this->gateway->forceFill(['active' => false])->save();
        $this->send(['readings' => []])->assertUnauthorized();

        $errors = IngestError::orderBy('id')->get();
        $this->assertSame([200, 422, 401, 401], $errors->pluck('status')->all());
        $this->assertSame('Nepřiřazené kanály: 9', $errors[0]->reason);
        $this->assertStringContainsString('readings', $errors[1]->reason);
        $this->assertNull($errors[2]->tenant_id);
        $this->assertSame([$this->tenant->id, 'Brána je vypnutá.'], [$errors[3]->tenant_id, $errors[3]->reason]);
        $this->assertStringNotContainsString($this->key, (string) $errors->toJson());

        // Neznámý klíč nevidí běžný uživatel, jen správce aplikace.
        $this->log(['tab' => 'errors'])->assertInertia(fn ($page) => $page->has('rows', 3));
        $this->owner->forceFill(['is_super_admin' => true])->save();
        $this->log(['tab' => 'errors'])->assertInertia(fn ($page) => $page->has('rows', 4));
    }

    public function test_readings_show_change_and_can_be_filtered(): void
    {
        $this->send(['measured_at' => now()->subHour()->toIso8601String(), 'readings' => [['channel' => '1', 'weight_g' => 40000]], 'environment' => ['temperature_c' => 5]]);
        $this->send(['readings' => [['channel' => '1', 'weight_g' => 39500]]]);

        $this->log([])->assertOk()->assertInertia(fn ($page) => $page->has('rows', 2)
            ->where('rows.0.weight_g', 39500)->where('rows.0.delta_g', -500)->where('rows.0.source', 'Brána, kanál 1')
            ->where('rows.1.delta_g', null));
        $this->log(['tab' => 'environment'])->assertInertia(fn ($page) => $page->has('rows', 1));
        $this->log(['gateway' => 999999])->assertInertia(fn ($page) => $page->has('rows', 0));
        $this->log(['to' => now()->subDays(2)->toDateString()])->assertInertia(fn ($page) => $page->has('rows', 0));
    }

    public function test_flood_of_errors_is_capped(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->send(['readings' => 'x']);
        }

        $this->assertSame(10, IngestError::count());
    }

    /** @param array<string, mixed> $data */
    private function send(array $data, ?string $key = null): TestResponse
    {
        app(TenantManager::class)->set(null);

        return $this->postJson(route('api.ingest.weights'), $data, ['X-Api-Key' => $key ?? $this->key]);
    }

    /** @param array<string, mixed> $query */
    private function log(array $query): TestResponse
    {
        app(TenantManager::class)->set(null);

        return $this->actingAs($this->owner)->withSession(['tenant_id' => $this->tenant->id])->get(route('ingest-log.index', $query));
    }
}
