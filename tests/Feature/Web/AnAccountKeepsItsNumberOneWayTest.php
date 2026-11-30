<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\SmsConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The account pages saved the number as typed, "2284361000" beside
 * "+16015550143", while texts and lookups read +1 and ten digits. However it
 * is typed, a US number is kept the one way; the inputs show it readable.
 */
final class AnAccountKeepsItsNumberOneWayTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_account_page_keeps_a_typed_number_as_texts_need_it(): void
    {
        $user = User::factory()->create(['phone' => null]);

        $this->actingAs($user)->postJson('/portal/account/update', ['phone' => '(601) 555-0147'])->assertOk();
        $this->assertSame('+16015550147', $user->refresh()->phone);

        $this->actingAs($user)->postJson('/portal/account/update', ['phone' => ''])->assertOk();
        $this->assertNull($user->refresh()->phone);
    }

    public function test_the_panel_profile_keeps_it_the_same_way(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'first_name' => 'Ana', 'last_name' => 'Team', 'phone' => '+16015550100']);

        $this->actingAs($admin)->patch('/dashboard/v2/profile', ['first_name' => 'Ana', 'last_name' => 'Team', 'phone' => '601.555.0199'])->assertRedirect();
        $this->assertSame('+16015550199', $admin->refresh()->phone);

        // A save without the field leaves the number alone.
        $this->actingAs($admin)->patch('/dashboard/v2/profile', ['first_name' => 'Ana', 'last_name' => 'Team'])->assertRedirect();
        $this->assertSame('+16015550199', $admin->refresh()->phone);
    }

    /**
     * Texts go to the account's number, and the consent was the old number's: a
     * number changed on the account page or in the app kept the texts on for a
     * number that never agreed, and the app's consent left the old one's standing.
     */
    public function test_a_new_number_stops_the_texts_until_it_agrees(): void
    {
        $user = User::factory()->create(['phone' => '+16015550143', 'sms_notifications' => true]);

        $this->actingAs($user)->postJson('/portal/account/update', ['phone' => '(228) 555-0101'])
            ->assertOk()->assertJsonPath('message', 'Saved. Texts are off until you agree to texts on the new number in Notifications.');
        $this->assertSame(['+12285550101', false], [$user->refresh()->phone, (bool) $user->refresh()->sms_notifications]);

        // The same number again changes nothing.
        $user->forceFill(['sms_notifications' => true])->save();
        $this->actingAs($user)->postJson('/portal/account/update', ['phone' => '228-555-0101'])->assertOk()->assertJsonPath('message', null);
        $this->assertTrue((bool) $user->refresh()->sms_notifications);
    }

    public function test_agreeing_on_a_new_number_in_the_app_withdraws_the_old_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')->postJson('/api/sms/opt-in', ['phone' => '(601) 555-0143', 'consent' => true])->assertOk();
        $this->actingAs($user, 'sanctum')->postJson('/api/sms/opt-in', ['phone' => '(228) 555-0101', 'consent' => true])->assertOk();

        $this->assertSame(['+12285550101'], SmsConsent::where('user_id', $user->id)->whereNull('revoked_at')->pluck('phone_e164')->all());
        // The texts stay on, and go to the number that agreed.
        $this->assertSame(['+12285550101', true], [$user->refresh()->phone, $user->refresh()->sms_notifications]);
    }
}
