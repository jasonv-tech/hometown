<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Actions\Account\DeleteAccountAction;
use App\Enums\CancellationReason;
use App\Mail\AccountDeletionLinkMail;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Notifications\PushNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Override;
use RuntimeException;
use Tests\TestCase;

/**
 * The page the app stores list for deleting an account. It soft-deleted the user and left the name, email, phone and
 * Google and Apple ids in place; it asked people who sign in with Google or Apple for a password they never set; and it
 * said whether an email had an account.
 */
final class DeletingAnAccountFromTheWebTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->withoutVite();
    }

    public function test_the_answer_does_not_say_whether_the_email_has_an_account(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.test']);

        $known = $this->flashed($this->from('/account-deletion')->post('/account-deletion', ['email' => 'maria@example.test']), 'status');
        $unknown = $this->flashed($this->from('/account-deletion')->post('/account-deletion', ['email' => 'nobody@example.test']), 'status');

        $this->assertSame($known, $unknown);
        $this->assertNotNull($user->refresh()->deletion_token);
        // Queued, so the page answers as fast either way.
        Mail::assertQueued(AccountDeletionLinkMail::class, 1);
    }

    /**
     * The email is plain text, and {{ }} turned the signed link's "&" into
     * "&amp;", so the signature never matched and nobody could delete an
     * account from the web. The link is read from the email itself.
     */
    public function test_the_link_in_the_email_opens_the_confirmation(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.test']);
        $this->requestFor($user);

        $mail = null;
        Mail::assertQueued(AccountDeletionLinkMail::class, function (AccountDeletionLinkMail $sent) use (&$mail): true {
            $mail = $sent;

            return true;
        });
        preg_match('#https?://\S+#', (string) ($mail?->render()), $link);

        // A pro reads this page too: it said "the pro is told" to the pro whose customers are the ones told.
        $this->get($link[0] ?? '')->assertOk()->assertSee('Type DELETE to confirm')
            ->assertSee('Appointments still ahead are cancelled, and the other person on each one is told.')
            ->assertDontSee('the pro is told');
    }

    /** The account pages sent people here with their email in the link, where every log keeps it. */
    public function test_the_page_fills_in_the_signed_in_email_without_it_in_the_link(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.test']);

        $this->get('/account-deletion')->assertOk()->assertDontSee('maria@example.test');
        $this->actingAs($user)->get('/account-deletion')->assertOk()->assertSeeHtml('value="maria@example.test"');
        $this->get('/account-deletion?email=someone@example.test')->assertDontSee('someone@example.test');
    }

    public function test_someone_who_signs_in_with_google_confirms_by_typing_delete_and_is_erased(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.test', 'phone' => '+12285550147', 'google_id' => 'google-123']);
        $token = $this->requestFor($user);

        $this->get(URL::temporarySignedRoute('account.delete.verify', now()->addHour(), ['token' => $token]))
            ->assertOk()->assertSee('Type DELETE to confirm')->assertDontSee('Your password');

        $this->post('/account-deletion/confirm', ['token' => $token, 'confirmation' => 'delete'])
            ->assertRedirect(route('account.delete'));

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'deleted+'.$user->id.'@hometown.local', 'phone' => null, 'google_id' => null]);
    }

    /** A customer a pro added from an invoice never chose a password, and was stuck at "That password is not right." */
    public function test_someone_with_a_password_confirms_the_same_way(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.test', 'password' => Hash::make('a password nobody told her')]);
        $token = $this->requestFor($user);

        $this->get(URL::temporarySignedRoute('account.delete.verify', now()->addHour(), ['token' => $token]))
            ->assertOk()->assertSee('Type DELETE to confirm')->assertDontSee('Your password');

        $this->post('/account-deletion/confirm', ['token' => $token, 'confirmation' => 'yes']);
        $this->assertNotSoftDeleted('users', ['id' => $user->id]);

        $this->post('/account-deletion/confirm', ['token' => $token, 'confirmation' => 'DELETE']);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'deleted+'.$user->id.'@hometown.local']);
    }

    /** The pro drove out to a job whose customer had deleted the account the week before. */
    public function test_a_job_still_ahead_is_cancelled_and_only_the_pro_hears_it(): void
    {
        $pro = User::factory()->create(['email' => 'dana@whitfieldfence.test', 'email_notifications' => true, 'sms_notifications' => false]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test', 'email_notifications' => true, 'sms_notifications' => false]);
        $ahead = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled', 'scheduled_at' => now()->addDays(3), 'service_title' => 'Gate repair']);
        $done = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'completed', 'scheduled_at' => now()->subDays(9), 'service_title' => 'Fence stain']);
        $this->app->instance(PushNotifier::class, new class
        {
            public function send(): void {}
        });

        $token = $this->requestFor($customer);
        $this->post('/account-deletion/confirm', ['token' => $token, 'confirmation' => 'DELETE']);

        $this->assertSame('cancelled', $ahead->refresh()->status);
        $this->assertSame(CancellationReason::AccountDeleted, $ahead->refresh()->cancellation_reason);
        $this->assertSame('completed', $done->refresh()->status);
        Mail::assertQueued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail): bool => $mail->user->is($pro) && $mail->type === 'cancelled');
        Mail::assertNotQueued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail): bool => $mail->user->is($customer));

        // The queue sends it after the account is gone: it still names who left.
        $queued = Mail::queued(AppointmentNotificationMail::class, fn (AppointmentNotificationMail $mail): bool => $mail->user->is($pro))->first();
        $sent = unserialize(serialize($queued));
        $this->assertInstanceOf(AppointmentNotificationMail::class, $sent);
        $this->assertStringContainsString('Cancelled: Gate repair for Maria Lopez', Typed::string($sent->envelope()->subject));
        $this->assertStringContainsString('Maria Lopez deleted their account', Typed::string($sent->render()));
    }

    /**
     * A customer who left at 3 PM took with them the 11:00 job the pro hadn't closed yet, and
     * the one the pro was on: cancelled for the account, neither could be marked done again.
     */
    public function test_a_job_whose_hour_has_passed_stays_for_the_pro_to_close(): void
    {
        Date::setTestNow(Date::parse('2026-09-28 15:00', Timezone::BUSINESS));
        $pro = User::factory()->create(['email' => 'dana@whitfieldfence.test', 'email_notifications' => true, 'sms_notifications' => false]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = User::factory()->create(['first_name' => 'Maria', 'email' => 'maria@example.test', 'email_notifications' => true]);
        $at = fn (string $time): Carbon => Date::parse("2026-09-28 {$time}", Timezone::BUSINESS)->utc();
        $morning = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled', 'scheduled_at' => $at('11:00'), 'service_title' => 'Gate repair']);
        $onIt = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'in_progress', 'scheduled_at' => $at('13:00'), 'service_title' => 'Fence stain']);
        $later = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled', 'scheduled_at' => $at('17:00'), 'service_title' => 'Deck wash']);
        // A request with no time yet, which the pro could otherwise confirm for nobody.
        $request = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'pending', 'scheduled_at' => null, 'service_title' => 'Gutter cleaning']);
        $this->app->instance(PushNotifier::class, new class
        {
            public function send(): void {}
        });

        resolve(DeleteAccountAction::class)->execute($customer);

        $this->assertSame(['scheduled', 'in_progress', 'cancelled', 'cancelled'], [$morning->refresh()->status, $onIt->refresh()->status, $later->refresh()->status, $request->refresh()->status]);
        $this->assertTrue($morning->refresh()->isToClose());
        Mail::assertQueued(AppointmentNotificationMail::class, 2);
    }

    /** Jobs were cancelled and the pro told before the deletion ran: one that failed left both done anyway. */
    public function test_a_deletion_that_fails_cancels_nothing_and_tells_nobody(): void
    {
        $pro = User::factory()->create(['email' => 'dana@whitfieldfence.test', 'email_notifications' => true, 'sms_notifications' => false]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = User::factory()->create(['first_name' => 'Maria', 'email' => 'maria@example.test', 'email_notifications' => true]);
        $ahead = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled', 'scheduled_at' => now()->addDays(3), 'service_title' => 'Gate repair']);
        User::deleting(fn (User $leaving): null => $leaving->is($customer) ? throw new RuntimeException('the disk is full') : null);

        try {
            resolve(DeleteAccountAction::class)->execute($customer);
            $this->fail('the deletion was meant to fail');
        } catch (RuntimeException $runtimeException) {
            $this->assertSame('the disk is full', $runtimeException->getMessage());
        }

        $this->assertSame('scheduled', $ahead->refresh()->status);
        $this->assertNotSoftDeleted('users', ['id' => $customer->id]);
        Mail::assertNotQueued(AppointmentNotificationMail::class);
    }

    public function test_an_old_request_deletes_nothing(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.test', 'google_id' => 'google-123']);
        $token = $this->requestFor($user);
        $user->forceFill(['deletion_requested_at' => now()->subHours(3)])->save();

        $this->post('/account-deletion/confirm', ['token' => $token, 'confirmation' => 'DELETE'])
            ->assertRedirect(route('account.delete'));

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    private function requestFor(User $user): string
    {
        $this->post('/account-deletion', ['email' => $user->email])->assertRedirect();

        return (string) $user->refresh()->deletion_token;
    }
}
