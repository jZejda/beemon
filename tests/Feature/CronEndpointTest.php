<?php

namespace Tests\Feature;

use Tests\TestCase;

class CronEndpointTest extends TestCase
{
    public function test_endpoint_is_disabled_without_configured_key(): void
    {
        config(['beemon.cron_key' => '']);

        $this->get('/api/cron/')->assertNotFound();
        $this->get('/api/cron/anything')->assertNotFound();
    }

    public function test_wrong_key_is_rejected(): void
    {
        config(['beemon.cron_key' => 'tajny-klic']);

        $this->get('/api/cron/spatny')->assertNotFound();
    }

    public function test_correct_key_runs_the_scheduler_without_creating_a_session(): void
    {
        config(['beemon.cron_key' => 'tajny-klic']);

        $this->get('/api/cron/tajny-klic')->assertOk()->assertHeaderMissing('Set-Cookie');
    }
}
