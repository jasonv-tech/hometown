<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** The playground calls the API as an integration would: GET or POST to /v1 with the pasted test key and nothing of the session. */
final class PlaygroundProxyTest extends TestCase
{
    use PlatformHelpers;
    use PortalHelpers;
    use RefreshDatabase;

    private const string KEY = 'hw_test_abcdefghijklmnopqrstuvwxyzABCDEFGHIJKL';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['platform.portal.playground_base' => 'https://api.example.test']);
        Http::fake(['https://api.example.test/*' => Http::response(['id' => 'est_1', 'steps' => [['text' => 'Scope']]], 200, ['X-Request-Id' => 'req_1', 'X-Credits-Used' => '0', 'Set-Cookie' => 'nope'])]);
    }

    public function test_it_forwards_the_key_and_body_and_nothing_of_the_session(): void
    {
        $this->asOwner($this->tenant(), confirmed: false)->withCookie('laravel_session', 'secret-session');

        $this->portal('POST', '/portal/api/developer/playground', ['method' => 'POST', 'path' => 'v1/estimates', 'key' => self::KEY, 'body' => ['input' => ['text' => 'sandbox:priced']]])
            ->assertOk()->assertJsonPath('status', 200)->assertJsonPath('body.id', 'est_1')
            ->assertJsonPath('headers.X-Request-Id', 'req_1')->assertJsonPath('headers.X-Credits-Used', '0')->assertJsonMissingPath('headers.Set-Cookie');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.example.test/v1/estimates'
            && $request->header('Authorization') === ['Bearer '.self::KEY]
            && $request->hasHeader('Idempotency-Key')
            && ! $request->hasHeader('Cookie') && ! $request->hasHeader('X-CSRF-TOKEN')
            && data_get($request->data(), 'input.text') === 'sandbox:priced');
    }

    public function test_it_refuses_other_methods_paths_and_live_keys(): void
    {
        $this->asOwner($this->tenant(), confirmed: false);
        $live = str_replace('hw_test_', 'hw_live_', self::KEY);

        $this->portal('POST', '/portal/api/developer/playground', ['method' => 'DELETE', 'path' => 'v1/estimates/est_1', 'key' => self::KEY])->assertStatus(422)->assertJsonValidationErrors('method');
        $this->portal('POST', '/portal/api/developer/playground', ['method' => 'GET', 'path' => 'portal/api/developer/records/export', 'key' => self::KEY])->assertStatus(422)->assertJsonValidationErrors('path');
        $this->portal('POST', '/portal/api/developer/playground', ['method' => 'GET', 'path' => 'v1/../portal', 'key' => self::KEY])->assertStatus(422);
        $this->portal('POST', '/portal/api/developer/playground', ['method' => 'GET', 'path' => 'v1/me', 'key' => $live])->assertStatus(422)->assertJsonValidationErrors('key');
        Http::assertNothingSent();
    }

    public function test_someone_without_an_account_cannot_use_it(): void
    {
        $this->actingAs(User::factory()->create());

        $this->portal('POST', '/portal/api/developer/playground', ['method' => 'GET', 'path' => 'v1/me', 'key' => self::KEY])->assertNotFound();
        Http::assertNothingSent();
    }
}
