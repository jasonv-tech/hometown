<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Http\Controllers\Api\Auth\AppleAuthController;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Signing UP with Google or Apple, which is not the same code as signing IN: the helper that creates the user reads the
 * timezone from the request it is handed. More in docs/internal/audit/SocialSignUpTest.md.
 */
final class SocialSignUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_google_account_is_created(): void
    {
        $user = $this->invoke(GoogleAuthController::class, 'createUserFromGoogle', [
            ['email' => 'NEW.person@example.com', 'given_name' => 'Ana', 'family_name' => 'García'],
            false,
            null,
            'America/Chicago',
        ]);

        $this->assertTrue($user->exists);
        $this->assertSame('new.person@example.com', $user->email);
        $this->assertSame('Ana', $user->first_name);
        $this->assertSame('America/Chicago', $user->timezone);
    }

    public function test_a_new_google_account_survives_a_missing_timezone(): void
    {
        // The app has always been allowed to omit it.
        $user = $this->invoke(GoogleAuthController::class, 'createUserFromGoogle', [
            ['email' => 'no.tz@example.com', 'given_name' => 'Ray'],
            false,
            null,
            null,
        ]);

        $this->assertSame(Timezone::DEFAULT, $user->timezone);
    }

    public function test_a_new_google_account_survives_a_junk_timezone(): void
    {
        $user = $this->invoke(GoogleAuthController::class, 'createUserFromGoogle', [
            ['email' => 'junk.tz@example.com', 'given_name' => 'Ray'],
            false,
            null,
            'Mars/Olympus_Mons',
        ]);

        $this->assertSame(Timezone::DEFAULT, $user->timezone);
    }

    public function test_a_new_apple_account_is_created(): void
    {
        $user = $this->invoke(AppleAuthController::class, 'createUserFromApple', [
            'apple.person@example.com',
            ['firstName' => 'Tara', 'lastName' => 'Whitfield'],
            false,
            null,
            'America/Chicago',
        ]);

        $this->assertTrue($user->exists);
        $this->assertSame('apple.person@example.com', $user->email);
        $this->assertSame('America/Chicago', $user->timezone);
    }

    public function test_a_new_apple_account_survives_a_missing_timezone(): void
    {
        $user = $this->invoke(AppleAuthController::class, 'createUserFromApple', [
            'apple.no.tz@example.com',
            [],
            false,
            null,
            null,
        ]);

        $this->assertSame(Timezone::DEFAULT, $user->timezone);
    }

    /**
     * @param  class-string  $class
     * @param  list<mixed>  $args
     */
    private function invoke(string $class, string $method, array $args): User
    {
        $ref = new ReflectionMethod($class, $method);
        $service = resolve($class);
        $this->assertIsObject($service);
        $user = $ref->invokeArgs($service, $args);
        $this->assertInstanceOf(User::class, $user);

        return $user;
    }
}
