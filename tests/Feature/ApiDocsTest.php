<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    use RefreshDatabase;

    public function test_docs_are_public(): void
    {
        $this->get('/docs/api')->assertOk();
        $this->getJson('/docs/api.json')->assertOk()->assertJsonPath('info.title', 'Beemon API');
    }

    public function test_docs_describe_only_device_endpoints(): void
    {
        $spec = $this->getJson('/docs/api.json')->json();

        $this->assertEqualsCanonicalizing(['/v1/ingest/weight', '/v1/ingest/weights'], array_keys($spec['paths']));
        $this->assertSame('X-Api-Key', $spec['components']['securitySchemes']['apiKey']['name']);
    }

    // Scramble drží analýzu kódu ve statické cache a při dalším generování v tomtéž
    // procesu ztrácí popisy polí, proto vlastní proces.
    #[RunInSeparateProcess]
    public function test_committed_spec_matches_the_code(): void
    {
        $committed = json_decode((string) file_get_contents(base_path('docs/openapi.json')), true);

        $this->assertEquals(
            $committed,
            $this->getJson('/docs/api.json')->json(),
            'docs/openapi.json neodpovídá kódu, vygeneruj ho znovu: make openapi',
        );
    }
}
