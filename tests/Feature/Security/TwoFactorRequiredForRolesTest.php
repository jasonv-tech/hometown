<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Auth\TwoFactorService;
use App\Support\LaravelClock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OTPHP\TOTP;
use Override;
use Tests\TestCase;

/** An account that manages the platform does not open the panel without an authenticator app. */
final class TwoFactorRequiredForRolesTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.two_factor.enforce' => true]);
    }

    public function test_a_platform_manager_without_an_app_is_sent_to_set_one_up(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get('/dashboard/v2/platform')->assertRedirect(route('account.two-factor'));
        $this->actingAs($admin)->get('/dashboard/v2/platform', ['X-Inertia' => 'true'])
            ->assertStatus(409)->assertHeader('X-Inertia-Location', route('account.two-factor'));
        $this->get(route('account.two-factor'))->assertOk()->assertSeeHtml('data-page="two-factor-setup"')->assertSeeHtml('/dashboard/v2/platform');
    }

    public function test_with_an_app_the_panel_opens(): void
    {
        $this->freezeSecond();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $setup = resolve(TwoFactorService::class)->begin($admin);
        resolve(TwoFactorService::class)->confirm($admin->refresh(), TOTP::createFromSecret($setup['secret'], new LaravelClock)->now());

        $this->actingAs($admin->refresh())->get('/dashboard/v2/platform')->assertOk();
    }

    public function test_a_role_without_the_permission_is_not_asked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/account/two-factor/status')->assertJsonPath('required', false);
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->getJson('/account/two-factor/status')->assertJsonPath('required', true);
    }
}
