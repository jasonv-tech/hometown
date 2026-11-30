<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\SmsConsent;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Texts about a job go only to someone who turned them on, and nobody could. 280 of 282 accounts had texts off: the web
 * never asked, and the app's "SMS notifications" page saved the consent to a table nothing reads and said "You're
 * signed up for SMS updates". Every email's "Update your preferences" opened an account page with no preferences on it.
 */
final class NotificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_texts_turned_on_from_the_web_are_consent_for_that_number(): void
    {
        $user = User::factory()->create(['sms_notifications' => false]);

        $this->actingAs($user)->putJson('/portal/account/notifications', $this->settings())
            ->assertOk()->assertJsonPath('settings.sms_notifications', true);

        $this->assertTrue($user->refresh()->sms_notifications);
        $this->assertSame('+16015550147', $user->refresh()->phone);
        $consent = SmsConsent::where('user_id', $user->id)->sole();
        $this->assertSame(['+16015550147', 'web_account'], [$consent->phone_e164, $consent->source]);
    }

    public function test_texts_are_not_turned_on_without_the_box_checked(): void
    {
        $user = User::factory()->create(['sms_notifications' => false]);

        $this->actingAs($user)->putJson('/portal/account/notifications', $this->settings(['sms_consent' => false]))
            ->assertStatus(422)->assertJsonValidationErrors('sms_consent');

        $this->assertFalse($user->refresh()->sms_notifications);
        $this->assertSame(0, SmsConsent::count());
    }

    /** Consent is for a number: sending the texts to another one asks again, and the old one stops getting them. */
    public function test_moving_the_texts_to_another_number_asks_for_consent_again(): void
    {
        $user = User::factory()->create(['sms_notifications' => true, 'phone' => '+16015550147']);
        SmsConsent::create(['user_id' => $user->id, 'phone_e164' => '+16015550147', 'consented_at' => now(), 'source' => 'web_account']);
        $save = fn (array $fields): TestResponse => $this->actingAs($user)->putJson('/portal/account/notifications', $this->settings($fields));

        // Saving other settings on the same number does not ask again.
        $save(['sms_consent' => false, 'quiet_hours_enabled' => false])->assertOk();

        $save(['phone' => '(601) 555-0199', 'sms_consent' => false])->assertStatus(422)->assertJsonValidationErrors('sms_consent');
        $this->assertSame('+16015550147', $user->refresh()->phone);

        $save(['phone' => '(601) 555-0199'])->assertOk()->assertJsonPath('settings.sms_notifications', true);
        $this->assertSame('+16015550199', $user->refresh()->phone);
        // The texts keep going, now to the number that agreed.
        $this->assertTrue($user->refresh()->sms_notifications);
        $this->assertSame(
            ['+16015550147' => true, '+16015550199' => false],
            SmsConsent::orderBy('phone_e164')->pluck('revoked_at', 'phone_e164')->map(fn (mixed $at): bool => $at !== null)->all(),
        );
    }

    public function test_turning_texts_off_withdraws_the_consent_and_quiet_hours_are_kept(): void
    {
        $user = User::factory()->create(['sms_notifications' => true, 'phone' => '+16015550147']);
        SmsConsent::create(['user_id' => $user->id, 'phone_e164' => '+16015550147', 'consented_at' => now(), 'source' => 'web_account']);

        $this->actingAs($user)->putJson('/portal/account/notifications', $this->settings([
            'sms_notifications' => false, 'email_notifications' => false, 'quiet_start' => 22 * 60, 'quiet_end' => 7 * 60 + 30,
        ]))->assertOk();

        $fresh = $user->fresh();
        $this->assertFalse($fresh?->sms_notifications);
        $this->assertFalse($fresh->email_notifications);
        $this->assertSame([1320, 450], [(int) $fresh->quiet_start, (int) $fresh->quiet_end]);
        $this->assertNotNull(SmsConsent::sole()->revoked_at);
    }

    public function test_the_apps_opt_in_turns_the_texts_on(): void
    {
        $user = User::factory()->create(['sms_notifications' => false, 'phone' => null]);
        Sanctum::actingAs($user);

        $this->postJson('/api/sms/opt-in', ['phone' => '(601) 555-0147', 'consent' => true])->assertOk();

        $this->assertTrue($user->refresh()->sms_notifications);
        $this->assertSame('+16015550147', $user->refresh()->phone);
    }

    public function test_the_email_footer_opens_the_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/portal/account?focus=notifications')->assertRedirect(route('portal.client.account', ['focus' => 'notifications']));
        $this->actingAs($user)->get('/portal/client/account?focus=notifications')->assertOk()->assertSeeHtml('data-notification-settings=')->assertSeeHtml('data-focus="notifications"');
        $this->assertStringContainsString('/portal/account?focus=notifications', (string) file_get_contents(resource_path('views/emails/layouts/master.blade.php')));
    }

    /**
     * @param  array<array-key, mixed>  $fields
     * @return array<array-key, mixed>
     */
    private function settings(array $fields = []): array
    {
        return [
            'email_notifications' => true, 'sms_notifications' => true, 'phone' => '(601) 555-0147', 'sms_consent' => true,
            'quiet_hours_enabled' => true, 'quiet_start' => 21 * 60, 'quiet_end' => 8 * 60, ...Typed::keyed($fields),
        ];
    }
}
