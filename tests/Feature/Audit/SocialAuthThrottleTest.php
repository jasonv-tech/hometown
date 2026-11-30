<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SocialAuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_auth_is_throttled_after_thirty_attempts(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/auth/google', [])->assertStatus(422);
        }

        $this->postJson('/api/auth/google', [])->assertStatus(429);
    }

    public function test_apple_auth_is_throttled_after_thirty_attempts(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/auth/apple', [])->assertStatus(422);
        }

        $this->postJson('/api/auth/apple', [])->assertStatus(429);
    }

    public function test_google_auth_stays_available_under_the_limit(): void
    {
        for ($i = 0; $i < 29; $i++) {
            $this->postJson('/api/auth/google', []);
        }

        $this->postJson('/api/auth/google', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['id_token']);
    }

    public function test_apple_auth_stays_available_under_the_limit(): void
    {
        for ($i = 0; $i < 29; $i++) {
            $this->postJson('/api/auth/apple', []);
        }

        $this->postJson('/api/auth/apple', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['identity_token']);
    }
}
