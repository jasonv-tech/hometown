<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Async;

use App\Enums\Platform\ApiKeyEnvironment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\Feature\Platform\Webhooks\WebhookHelpers;
use Tests\TestCase;

/** sandbox:async and sandbox:failed answer 202 and finish in the job, with their event, so a client can rehearse mode async for free. */
final class AsyncSandboxEntriesTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;
    use WebhookHelpers;

    public function test_async_answers_processing_then_priced_and_sends_estimate_completed(): void
    {
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant, ApiKeyEnvironment::Test);
        $this->endpoint($tenant, 'test');

        $id = $this->str($this->estimate($secret, ['input' => ['text' => 'sandbox:async']])->assertStatus(202)->assertHeader('X-Credits-Held', '0')
            ->assertJsonPath('status', 'processing')->assertJsonPath('environment', 'test')->json('id'));

        $priced = $this->arr(json_decode((string) file_get_contents(resource_path('sandbox/estimates/2026-10-05/priced.json')), true));
        $this->api('GET', "estimates/{$id}", $secret)->assertOk()->assertJsonPath('status', 'priced')->assertJsonPath('steps', $priced['steps'] ?? null);
        $this->assertSame('estimate.completed', $this->deliveredAt('type'));
        $this->assertSame($id, $this->deliveredAt('data.object.id'));
        $this->assertSame('priced', $this->deliveredAt('data.object.status'));
    }

    public function test_failed_answers_processing_then_failed_and_sends_estimate_failed(): void
    {
        $this->fakeDns();
        $this->receiver();
        $tenant = $this->tenant();
        [, $secret] = $this->key($tenant, ApiKeyEnvironment::Test);
        $this->endpoint($tenant, 'test');

        $id = $this->str($this->estimate($secret, ['input' => ['text' => 'sandbox:failed']])->assertStatus(202)->json('id'));

        $this->api('GET', "estimates/{$id}", $secret)->assertOk()->assertJsonPath('status', 'failed')->assertJsonPath('error.code', 'model_unavailable');
        $this->assertSame('estimate.failed', $this->deliveredAt('type'));
        $this->assertSame('failed', $this->deliveredAt('data.object.status'));
    }

    public function test_a_live_key_cannot_use_them(): void
    {
        [, $secret] = $this->key($this->tenant());

        $this->estimate($secret, ['input' => ['text' => 'sandbox:async']])->assertStatus(422)->assertJsonPath('code', 'sandbox_input_on_live');
    }
}
