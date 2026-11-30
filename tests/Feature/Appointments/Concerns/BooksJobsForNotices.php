<?php

declare(strict_types=1);

namespace Tests\Feature\Appointments\Concerns;

use App\Enums\CancellationReason;
use App\Mail\AppointmentNotificationMail;
use App\Models\Appointment;
use App\Models\AppPhoneSetting;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Override;

/** Jobs booked by text and online, and the notices and emails they send. */
trait BooksJobsForNotices
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // A Monday morning where the business is: nobody's quiet hours.
        Date::setTestNow(Date::parse('2026-09-28 10:00', Timezone::BUSINESS));
        // A send writes an sms_messages row whether or not Telnyx takes it.
        config(['services.telnyx.api_key' => 'test-key', 'services.telnyx.default_from' => '+16015550999']);
        Mail::fake();

        $this->pro = User::factory()->create(['first_name' => 'Dana', 'last_name' => 'Whitfield', 'is_contractor' => true, 'phone' => '+16015553004']);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        AppPhoneSetting::create(['user_id' => $this->pro->id, 'telnyx_number' => self::LINE, 'status' => 'active']);
        ProviderAvailability::create([
            'company_id' => $this->company->id, 'date' => null,
            'slots' => [['start' => '08:00', 'end' => '18:00']], 'work_days' => [1, 2, 3, 4, 5],
            'vacation_days' => [], 'busy_slots' => [], 'is_active' => true, 'is_generated' => true,
        ]);
    }

    /** Booked by Homie in a text conversation with the pro's line.
     * @param array<string, bool|string> $customer */
    private function bookedByText(array $customer = []): Appointment
    {
        $crm = tap(new Customer, fn (Customer $model): bool => $model->forceFill([
            'company_id' => $this->company->id, 'first_name' => 'Jane', 'last_name' => 'Porter',
            'phone_e164' => self::CUSTOMER_PHONE, 'source' => 'sms', 'sms_opt_in' => true, ...$customer,
        ])->save());
        $job = Appointment::create([
            'company_id' => $this->company->id, 'user_id' => $this->pro->id, 'customer_id' => $crm->id,
            'contact_phone' => self::CUSTOMER_PHONE, 'status' => 'scheduled', 'created_by_ai' => true,
            'service_title' => 'Gate repair', 'service_address' => '12 Pine St, Biloxi, MS',
            'scheduled_at' => Date::parse('2026-09-29 14:00', Timezone::BUSINESS)->utc(), 'price' => 180,
        ]);
        $thread = ChatThread::create([
            'origin_type' => 'sms', 'session_id' => 'sms:'.self::CUSTOMER_PHONE.'|'.self::LINE,
            'is_ai_chat' => true, 'is_guest' => true, 'appointment_id' => $job->id,
        ]);
        $thread->setMeta('sms_customer_phone', self::CUSTOMER_PHONE);
        $thread->setMeta('sms_business_number', self::LINE);
        $thread->setMeta('sms_customer_id', (string) $crm->id);
        $thread->setMeta('sms_language', 'en');

        return $job;
    }

    /**
     * @param  array<string, Carbon|CancellationReason|string|null>  $fields
     */
    private function bookedOnline(array $fields = []): Appointment
    {
        $customer = User::factory()->create(['first_name' => 'Jane', 'last_name' => 'Porter']);

        return tap(new Appointment, fn (Appointment $model): bool => $model->forceFill([
            'company_id' => $this->company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'service_title' => 'Gate repair', 'price' => 180, 'price_min' => 180, 'price_max' => 260,
            'scheduled_at' => Date::parse('2026-10-06 14:00', Timezone::BUSINESS)->utc(), ...Typed::keyed($fields),
        ])->save());
    }

    private function notices(): AppointmentNotifier
    {
        return resolve(AppointmentNotifier::class);
    }

    /** @return list<string> the types of the appointment emails sent to $user */
    private function emailsTo(User $user): array
    {
        return array_values($this->queuedMail(AppointmentNotificationMail::class)
            ->filter(fn (AppointmentNotificationMail $mail): bool => $mail->hasTo($user->email))
            ->map(fn (AppointmentNotificationMail $mail): string => $mail->type)
            ->all());
    }
}
