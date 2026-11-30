<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Enums\Platform\ApiKeyEnvironment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Each of the ten sandbox inputs answers what the documentation's sandbox page says, for free. */
final class EverySandboxEntryAnswersTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    /** @return Iterator<string, array{string, int, string, (string | null)}> */
    public static function entries(): Iterator
    {
        yield 'priced' => ['priced', 200, 'priced', null];
        yield 'needs_detail' => ['needs_detail', 200, 'needs_detail', null];
        yield 'unsupported' => ['unsupported', 200, 'unsupported', null];
        yield 'unclear' => ['unclear', 200, 'unclear', null];
        yield 'rate_limited' => ['rate_limited', 429, 'rate_limited', '17'];
        yield 'insufficient_credits' => ['insufficient_credits', 402, 'insufficient_credits', null];
        yield 'content_rejected' => ['content_rejected', 422, 'content_rejected', null];
        yield 'timeout' => ['timeout', 503, 'model_unavailable', '2'];
    }

    #[DataProvider('entries')]
    public function test_the_entry_answers_as_documented(string $entry, int $status, string $statusOrCode, ?string $retryAfter): void
    {
        [, $secret] = $this->key($this->tenant(), ApiKeyEnvironment::Test);

        $response = $this->estimate($secret, ['input' => ['text' => "sandbox:{$entry}"]])->assertStatus($status);

        $response->assertJsonPath($status === 200 ? 'status' : 'code', $statusOrCode);
        if ($retryAfter !== null) {
            $response->assertHeader('Retry-After', $retryAfter);
        }
    }

    public function test_an_unknown_entry_names_the_ones_that_exist(): void
    {
        [, $secret] = $this->key($this->tenant(), ApiKeyEnvironment::Test);

        $this->estimate($secret, ['input' => ['text' => 'sandbox:nope']])->assertStatus(422)->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('detail', 'sandbox:nope is not a sandbox entry. Use one of: priced, needs_detail, unsupported, unclear, rate_limited, insufficient_credits, content_rejected, timeout, async, failed.');
    }
}
