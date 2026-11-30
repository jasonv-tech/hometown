<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** A sensitive write answers 423 until the password is confirmed, and the confirmation lasts ten minutes. */
final class PasswordConfirmationWindowTest extends TestCase
{
    use PlatformHelpers;
    use RefreshDatabase;

    public function test_a_write_waits_for_the_password_and_the_window_lasts_ten_minutes(): void
    {
        $owner = User::factory()->create(['password' => Hash::make('a long pass phrase')]);
        $this->tenant(['owner_user_id' => $owner->id]);
        $make = fn (): TestResponse => $this->actingAs($owner)->postJson('/portal/developer/keys', ['name' => 'Server', 'environment' => 'test']);

        $make()->assertStatus(423)->assertExactJson([
            'code' => 'password_confirmation_required',
            'message' => 'Confirm your password to continue.',
            'confirm_url' => route('portal.security.confirm-password'),
            'set_password_url' => null,
        ]);
        $this->postJson('/portal/account/security/confirm-password', ['password' => 'a long pass phrase'])->assertOk()->assertJsonStructure(['confirmed_until']);

        $this->travel(9)->minutes();
        $make()->assertCreated();
        $this->travel(2)->minutes();
        $make()->assertStatus(423);
    }

    public function test_an_account_with_no_password_is_sent_to_set_one(): void
    {
        $social = User::factory()->create();
        $social->forceFill(['password' => ''])->saveQuietly();
        $this->tenant(['owner_user_id' => $social->id]);

        $this->actingAs($social)->postJson('/portal/developer/keys', ['name' => 'Server', 'environment' => 'test'])
            ->assertStatus(423)->assertJsonPath('set_password_url', route('password.request'));
        $this->postJson('/portal/account/security/confirm-password', ['password' => 'anything'])
            ->assertStatus(409)->assertJsonPath('code', 'password_not_set')->assertJsonPath('set_password_url', route('password.request'));
    }

    public function test_the_ten_minutes_come_from_the_config(): void
    {
        $this->assertSame(600, (int) config('auth.password_timeout'));
    }

    public function test_an_account_made_with_google_is_offered_a_way_to_set_its_password(): void
    {
        $google = User::factory()->create(['password' => Hash::make('random nobody knows'), 'google_id' => 'g-123']);
        $this->tenant(['owner_user_id' => $google->id]);

        $this->actingAs($google)->postJson('/portal/developer/keys', ['name' => 'Server', 'environment' => 'test'])
            ->assertStatus(423)->assertJsonPath('set_password_url', route('password.request'));
        $this->postJson('/portal/account/security/confirm-password', ['password' => 'a guess'])
            ->assertStatus(422)->assertJsonPath('errors.password.0', 'That password is not right. If you signed up with Google or Apple and never set one, set it with the link below.');
        $this->postJson('/portal/account/security/confirm-password', ['password' => 'random nobody knows'])->assertOk();
    }
}
