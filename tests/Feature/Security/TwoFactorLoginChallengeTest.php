<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use App\Support\LaravelClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use OTPHP\TOTP;
use Tests\TestCase;

/** With an authenticator app, the password alone signs nobody in: the code at /login/two-factor does. */
final class TwoFactorLoginChallengeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_password_leads_to_the_code_and_the_code_signs_in(): void
    {
        [$user, $totp] = $this->withApp();

        $this->postJson('/login', ['email' => $user->email, 'password' => 'a long pass phrase'])
            ->assertOk()->assertJson(['two_factor' => true, 'redirect' => route('login.two-factor')]);
        $this->assertGuest();
        $this->get('/login/two-factor')->assertOk()->assertSeeHtml('data-page="two-factor"');

        $this->postJson('/login/two-factor', ['code' => '000000'])->assertStatus(422);
        $this->assertGuest();
        $this->postJson('/login/two-factor', ['code' => $totp->now()])->assertOk()->assertJsonPath('success', true);
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_recovery_code_signs_in_too(): void
    {
        $user = User::factory()->create(['password' => Hash::make('a long pass phrase')]);
        $this->freezeSecond();
        $setup = resolve(TwoFactorService::class)->begin($user);
        $codes = resolve(TwoFactorService::class)->confirm($user->refresh(), TOTP::createFromSecret($setup['secret'], new LaravelClock)->now());

        $this->postJson('/login', ['email' => $user->email, 'password' => 'a long pass phrase'])->assertJsonPath('two_factor', true);
        $this->assertNotNull($codes);
        $this->postJson('/login/two-factor', ['code' => $codes[0] ?? ''])->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_second_step_times_out_after_five_minutes(): void
    {
        [$user, $totp] = $this->withApp();

        $this->postJson('/login', ['email' => $user->email, 'password' => 'a long pass phrase']);
        $this->travel(6)->minutes();

        $this->postJson('/login/two-factor', ['code' => $totp->now()])->assertStatus(419)->assertJsonPath('redirect', route('web.login'));
        $this->assertGuest();
        $this->get('/login/two-factor')->assertRedirect(route('web.login'));
    }

    public function test_the_admin_sign_in_asks_for_the_code_too(): void
    {
        [$user] = $this->withApp('super_admin');

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'a long pass phrase'])->assertRedirect(route('login.two-factor'));
        $this->assertGuest();
    }

    public function test_without_an_app_the_password_signs_in_as_before(): void
    {
        $user = User::factory()->create(['password' => Hash::make('a long pass phrase')]);

        $this->postJson('/login', ['email' => $user->email, 'password' => 'a long pass phrase'])->assertOk()->assertJsonMissing(['two_factor' => true]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_five_wrong_codes_end_the_attempt_for_that_account(): void
    {
        [$user, $totp] = $this->withApp();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'a long pass phrase']);

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->postJson('/login/two-factor', ['code' => '000000'])->assertStatus(422);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->postJson('/login/two-factor', ['code' => $totp->now()])
            ->assertStatus(429)->assertJsonPath('redirect', route('web.login'));
        $this->assertGuest();
    }

    public function test_someone_already_signed_in_is_left_signed_in(): void
    {
        [$user] = $this->withApp();

        $this->actingAs($user)->postJson('/login', ['email' => $user->email, 'password' => 'wrong'])->assertJsonMissing(['two_factor' => true]);
        $this->assertAuthenticatedAs($user);
    }

    /** @return array{User, TOTP} */
    private function withApp(string $role = 'user'): array
    {
        $this->freezeSecond();
        $user = User::factory()->create(['password' => Hash::make('a long pass phrase'), 'role' => $role]);
        $setup = resolve(TwoFactorService::class)->begin($user);
        $totp = TOTP::createFromSecret($setup['secret'], new LaravelClock);
        resolve(TwoFactorService::class)->confirm($user->refresh(), $totp->now());
        // The code that confirmed the app cannot sign in; the next step's can.
        $this->travel(30)->seconds();

        return [$user, $totp];
    }
}
