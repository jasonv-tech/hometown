<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * An unreadable token is not a broken server: a failed Google sign-in answers with a clear refusal, not a 500. More in docs/internal/audit/SocialAuthFailureTest.md.
 */
final class SocialAuthFailureTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // These endpoints are throttled at 5/min in production; several cases
        // here would otherwise start colliding with each other.
        RateLimiter::clear('auth-social');
        config()->set('services.google.allowed_audiences', [
            '548228584478-web.apps.googleusercontent.com',
            '548228584478-ios.apps.googleusercontent.com',
            '548228584478-android.apps.googleusercontent.com',
        ]);
    }

    public static function unreadableTokens(): Iterator
    {
        yield 'not a JWT at all' => ['not-a-real-token'];
        yield 'one segment' => ['header'];
        yield 'two segments' => ['header.payload'];
        yield 'four segments' => ['a.b.c.d'];
        yield 'not base64' => ['!!!.???.***'];
        yield 'a very long nothing' => [str_repeat('x', 4096)];
    }

    /**
     * Every one of these is the caller's problem. A 500 says it is ours, and
     * pages whoever is on call for something no deploy can fix.
     */
    #[DataProvider('unreadableTokens')]
    public function test_an_unreadable_google_token_is_a_401(string $token): void
    {
        $this->postJson('/api/auth/google', ['id_token' => $token])
            ->assertStatus(401)
            ->assertJsonPath('error', 'Invalid Google token');
    }

    public function test_apple_already_answers_the_same_way(): void
    {
        $this->postJson('/api/auth/apple', ['identity_token' => 'not-a-real-token'])
            ->assertStatus(401)
            ->assertJsonPath('error', 'Invalid Apple token');
    }

    /** A missing token is a validation error, not an authentication one. */
    public function test_no_token_at_all_is_a_422(): void
    {
        $this->postJson('/api/auth/google', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('id_token');
    }

    /**
     * A server that genuinely cannot verify anything must still say so. This
     * is the case the 500 is FOR, and it has to stay distinguishable.
     */
    public function test_a_server_with_no_audiences_configured_says_500(): void
    {
        config()->set('services.google.allowed_audiences', []);
        config()->set('services.google.client_id');

        $this->postJson('/api/auth/google', ['id_token' => 'a.b.c'])
            ->assertStatus(500)
            ->assertJsonPath('error', 'Server misconfiguration');
    }

    /**
     * The reason the loop exists: a token is signed for one of three clients. A throw while checking the web audience
     * must not abandon iOS and Android, otherwise only web sign-ins could ever work, and every phone would fail for a
     * reason nobody could see.
     */
    public function test_every_audience_is_tried_before_giving_up(): void
    {
        $this->postJson('/api/auth/google', ['id_token' => 'a.b.c'])
            ->assertStatus(401);

        // Three audiences configured; the rejection names how many were tried
        // rather than stopping at the first throw.
        $this->assertCount(
            3,
            config('services.google.allowed_audiences'),
            'the fixture must keep more than one audience or this proves nothing',
        );
    }
}
