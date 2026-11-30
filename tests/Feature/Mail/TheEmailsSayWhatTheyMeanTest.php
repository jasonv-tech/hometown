<?php

declare(strict_types=1);

namespace Tests\Feature\Mail;

use App\Enums\CancellationReason;
use App\Mail\AppointmentAutoCancelledMail;
use App\Mail\AppointmentNotificationMail;
use App\Mail\AppointmentStaleWarningMail;
use App\Mail\BookingRecoveryMail;
use App\Mail\Crm\QuoteSentMail;
use App\Mail\Crm\TaskReminderMail;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\CrmTask;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Two preheaders, the line an inbox shows under the subject, printed "Your {{ $serviceTitle }} appointment": Blade does
 * not read braces inside a @section string. And the founder's sign-off on the booking apology never appeared, because
 * the layout had no place for it.
 */
final class TheEmailsSayWhatTheyMeanTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_preheaders_name_the_service(): void
    {
        $appointment = $this->appointment();

        $warning = new AppointmentStaleWarningMail($appointment, $this->present($appointment->company?->owner), 1, 30, 2)->render();
        $cancelled = new AppointmentAutoCancelledMail($appointment, $this->present($appointment->user), 'client')->render();

        $this->assertStringContainsString('Your Gate repair job is still open.', $warning);
        $this->assertStringContainsString('Your Gate repair appointment was cancelled', $cancelled);
        $this->assertStringNotContainsString('$serviceTitle', $warning.$cancelled);
    }

    /** "Just a heads-up that you have an upcoming task that needs your attention", with the date only in a table. */
    public function test_a_task_reminder_says_what_and_when(): void
    {
        $this->travelTo(Date::parse('2026-09-29 09:00', Timezone::BUSINESS));
        $pro = User::factory()->create(['first_name' => 'Dana']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $task = CrmTask::create([
            'company_id' => $company->id, 'title' => 'Call Maria back', 'assignee_user_id' => $pro->id,
            'due_at' => Date::parse('2026-09-30 14:00', Timezone::BUSINESS)->utc(),
        ]);

        $html = $this->asRead(new TaskReminderMail($task)->render());

        $this->assertStringContainsString('It’s due <strong style="color:#0f172a;">Wed, Sep 30, 2026 at 2:00 PM CT</strong>.', $html);
        $this->assertStringNotContainsString('heads-up', $html);
        // The title is the heading and nowhere else in what is read: it read three times.
        $shown = strip_tags((string) preg_replace(['/<head>.*<\/head>/s', '/<div class="preheader">.*?<\/div>/s'], '', $html));
        $this->assertSame(1, substr_count($shown, 'Call Maria back'));
        // The date once too: the sentence said it and a "Due" row said it again.
        $this->assertSame(1, substr_count($shown, 'Wed, Sep 30, 2026'));
    }

    /** A customer's reply to a quote went to the platform's sending address, where nobody reads it. */
    public function test_a_reply_to_a_quote_reaches_the_pro(): void
    {
        $owner = User::factory()->create(['email' => 'dana@whitfieldfence.test']);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = Customer::create(['company_id' => $company->id, 'first_name' => 'Maria', 'email' => 'maria@example.test']);
        $quote = Quote::create(['company_id' => $company->id, 'customer_id' => $customer->id, 'status' => 'sent', 'total_cents' => 180000]);

        $this->assertTrue(new QuoteSentMail($quote)->hasReplyTo('dana@whitfieldfence.test'));

        $company->forceFill(['business_email' => 'office@whitfieldfence.test'])->save();
        $this->assertTrue(new QuoteSentMail($this->reloaded($quote))->hasReplyTo('office@whitfieldfence.test'));
    }

    public function test_the_apology_is_signed(): void
    {
        $html = new BookingRecoveryMail(User::factory()->create(['first_name' => 'Maria']))->render();

        $this->assertStringContainsString('Founder, Hometown Workforce', $html);
    }

    /** With no title, "Your Your appointment appointment is confirmed", "Maria cancelled the the job job." and "Your appointment visit". */
    public function test_a_job_with_no_title_reads_as_a_sentence(): void
    {
        $pro = User::factory()->create(['first_name' => 'Dana']);
        $customer = User::factory()->create(['first_name' => 'Maria', 'last_name' => 'Lopez']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = Appointment::create(['company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'cancelled', 'scheduled_at' => now()->subDay(), 'cancellation_reason' => CancellationReason::CustomerCancelled]);

        $subject = fn (string $type, User $to): ?string => new AppointmentNotificationMail($type, $job, $to)->envelope()->subject;
        $this->assertSame('Your appointment is confirmed', $subject('accepted', $customer));
        $this->assertSame('How did your appointment go?', $subject('review_reminder', $customer));
        $this->assertStringContainsString('Maria Lopez cancelled the job. It is off your schedule.', new AppointmentNotificationMail('cancelled', $job, $pro)->render());

        $job->forceFill(['cancellation_reason' => CancellationReason::ProSaysItDidNotHappen])->save();
        $text = new ReflectionMethod(AppointmentNotifier::class, 'writeCustomerText')->invoke(resolve(AppointmentNotifier::class), 'cancelled', $job->fresh(), 'en');
        $this->assertStringContainsString('Whitfield Fence & Deck: Your visit on ', Typed::string($text));
    }

    private function appointment(): Appointment
    {
        $pro = User::factory()->create(['first_name' => 'Dana']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);

        return Appointment::create([
            'company_id' => $company->id, 'user_id' => User::factory()->create()->id, 'status' => 'scheduled',
            'scheduled_at' => now()->subDays(2), 'service_title' => 'Gate repair',
        ]);
    }
}
