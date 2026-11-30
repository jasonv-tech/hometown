<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The response headers the contract declares are the ones the API sends, on answers and on errors. */
final class DeclaredHeadersAreSentTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_an_answer_carries_every_header_it_declares(): void
    {
        [, $secret] = $this->key($this->tenant());
        $response = $this->api('GET', 'me', $secret)->assertOk();

        foreach ($this->declared('paths./me.get.responses.200.headers') as $header) {
            $this->assertTrue($response->headers->has($header), "GET /me answers without {$header}");
        }
    }

    public function test_an_error_carries_every_header_the_problem_response_declares(): void
    {
        $response = $this->getJson('https://'.config('platform.host').'/v1/me')->assertStatus(401);

        foreach ($this->declared('components.responses.Problem.headers') as $header) {
            $this->assertTrue($response->headers->has($header), "a 401 answers without {$header}");
        }
    }

    /** @return list<string> the header names at a dotted path of public/openapi/v1.json */
    private function declared(string $path): array
    {
        $contract = json_decode((string) file_get_contents(public_path('openapi/v1.json')), true);
        $node = $contract;
        foreach (explode('.', $path) as $segment) {
            $node = is_array($node) ? ($node[$segment] ?? null) : null;
        }

        $this->assertIsArray($node, "{$path} is not in the contract");

        return array_values(array_filter(array_keys($node), is_string(...)));
    }
}
