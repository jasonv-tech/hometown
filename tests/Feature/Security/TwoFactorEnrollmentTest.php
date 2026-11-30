<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Http\Middleware\RequireConfirmedPassword;
use App\Models\Auth\UserTwoFactor;
use App\Models\User;
use App\Services\Auth\TwoFactorService;
use App\Support\LaravelClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OTPHP\TOTP;
use Tests\TestCase;

/** Setting up an authenticator app: the secret is stored encrypted, recovery codes as hashes and each works once. */
final class TwoFactorEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_setting_up_an_app_stores_the_secret_encrypted_and_hands_out_recovery_codes_once(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $this->actingAs($user)->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);

        $setup = $this->postJson('/account/two-factor')->assertCreated()->assertJsonStructure(['secret', 'uri', 'qr_svg']);
        $secret = $setup->json('secret');
        $this->assertIsString($secret);
        $this->assertNotSame('', $secret);
        $setup->assertJsonPath('uri', fn (string $uri): bool => str_starts_with($uri, 'otpauth://totp/'));
        $setup->assertJsonPath('qr_svg', fn (string $svg): bool => str_contains($svg, '<svg'));

        $stored = DB::table('user_two_factor')->where('user_id', $user->id)->value('secret_encrypted');
        $this->assertIsString($stored);
        $this->assertStringNotContainsString($secret, $stored);
        $this->getJson('/account/two-factor/status')->assertJsonPath('enabled', false);

        $this->postJson('/account/two-factor/confirm', ['code' => '000000'])->assertStatus(422)->assertJsonValidationErrors('code');
        $codes = $this->postJson('/account/two-factor/confirm', ['code' => TOTP::createFromSecret($secret, new LaravelClock)->now()])
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json('recovery_codes');
        $this->assertIsArray($codes);
        $this->assertIsString($codes[0] ?? null);

        $this->assertCount(8, $codes);
        $hashes = UserTwoFactor::query()->where('user_id', $user->id)->sole()->recovery_codes_hashed;
        $this->assertNotContains(str_replace('-', '', $codes[0]), $hashes);
        $this->getJson('/account/two-factor/status')->assertJsonPath('enabled', true)->assertJsonPath('recovery_codes_left', 8);
    }

    public function test_a_recovery_code_works_once(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $service = resolve(TwoFactorService::class);
        $setup = $service->begin($user);
        $codes = $service->confirm($user->refresh(), TOTP::createFromSecret($setup['secret'], new LaravelClock)->now());

        $this->assertNotNull($codes);
        $code = $codes[3] ?? '';
        $this->assertTrue($service->verify($user->refresh(), strtoupper($code)));
        $this->assertFalse($service->verify($user->refresh(), $code));
        $this->assertCount(7, $user->refresh()->twoFactor->recovery_codes_hashed ?? []);
    }

    public function test_changing_it_asks_for_the_password_and_a_role_that_needs_it_cannot_turn_it_off(): void
    {
        config(['auth.two_factor.enforce' => true]);
        $user = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($user)->postJson('/account/two-factor')->assertStatus(423);
        $this->actingAs($user)->deleteJson('/account/two-factor')->assertStatus(423);
        $this->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()])
            ->deleteJson('/account/two-factor')->assertStatus(422)->assertJsonValidationErrors('two_factor');
    }

    public function test_the_old_user_columns_are_gone(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'two_factor_secret'));
        $this->assertFalse(Schema::hasColumn('users', 'two_factor_recovery_codes'));
    }

    public function test_an_account_with_an_app_cannot_start_over_without_turning_it_off(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $setup = resolve(TwoFactorService::class)->begin($user);
        resolve(TwoFactorService::class)->confirm($user->refresh(), TOTP::createFromSecret($setup['secret'], new LaravelClock)->now());

        $this->actingAs($user->refresh())->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()])
            ->postJson('/account/two-factor')->assertStatus(422)->assertJsonValidationErrors('two_factor');
        $this->assertTrue($user->refresh()->hasTwoFactor());
    }
}
