<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\TestCase;

/**
 * The assistant emits "2026-07-17T09:00:00-05:00" and the contractor saw
 * 4:00 AM: Eloquent's datetime cast writes a Carbon's wall clock, so the
 * offset was dropped and 9 AM Central was stored as 9 AM UTC.
 */
final class AppointmentUtcCastTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $pro;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->pro = User::create([
            'first_name' => 'Jason', 'last_name' => 'V',
            'email' => uniqid('p').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $this->company = Company::create([
            'owner_id' => $this->pro->id, 'name' => 'Delta Home Services', 'is_active' => true,
        ]);
    }

    public function test_a_time_the_assistant_offered_keeps_its_hour(): void
    {
        $appointment = $this->book(Date::parse('2026-07-17T09:00:00-05:00'));

        $this->assertSame('2026-07-17 14:00:00', $this->rawStored($appointment));
        $this->assertSame(
            '9:00 AM',
            $appointment->refresh()->scheduled_at?->setTimezone(Timezone::BUSINESS)->format('g:i A'),
            'The contractor booked 9 AM and must see 9 AM.',
        );
    }

    public function test_an_iso_string_with_an_offset_is_converted_too(): void
    {
        $appointment = $this->book('2026-07-17T09:00:00-05:00');

        $this->assertSame('2026-07-17 14:00:00', $this->rawStored($appointment));
    }

    public function test_a_time_already_in_utc_is_left_exactly_as_it_is(): void
    {
        $appointment = $this->book(Date::parse('2026-07-17T14:00:00Z'));

        $this->assertSame('2026-07-17 14:00:00', $this->rawStored($appointment));
    }

    /** The app pushes ISO-8601 with a Z; nothing about that path may shift. */
    public function test_the_apps_own_bookings_are_untouched(): void
    {
        $appointment = $this->book('2026-07-17T14:00:00.000Z');

        $this->assertSame('2026-07-17 14:00:00', $this->rawStored($appointment));
        $this->assertTrue($appointment->refresh()->scheduled_at?->equalTo(Date::parse('2026-07-17T14:00:00Z')));
    }

    public function test_winter_uses_its_own_offset_not_a_fixed_five_hours(): void
    {
        // Central is UTC-6 in January: a hardcoded -5 would land an hour off.
        $appointment = $this->book(Date::parse('2027-01-15 09:00', Timezone::BUSINESS));

        $this->assertSame('2027-01-15 15:00:00', $this->rawStored($appointment));
    }

    /** How the assistant's reschedule writes it: assign, then save. */
    public function test_moving_an_appointment_keeps_the_hour_too(): void
    {
        $appointment = $this->book(Date::parse('2026-07-17T09:00:00-05:00'));

        $appointment->scheduled_at = Date::parse('2026-07-31T14:00:00-05:00');
        $appointment->save();

        $this->assertSame('2026-07-31 19:00:00', $this->rawStored($appointment));
        $this->assertSame(
            '2:00 PM',
            $appointment->refresh()->scheduled_at?->setTimezone(Timezone::BUSINESS)->format('g:i A'),
        );
    }

    public function test_clearing_a_time_still_clears_it(): void
    {
        $appointment = $this->book(Date::parse('2026-07-17T09:00:00-05:00'));

        $appointment->update(['scheduled_at' => null]);

        $this->assertNull($appointment->refresh()->scheduled_at);
    }

    private function book(mixed $scheduledAt): Appointment
    {
        return Appointment::create([
            'user_id' => $this->pro->id,
            'company_id' => $this->company->id,
            'status' => 'scheduled',
            'service_title' => 'Blinds installation',
            'scheduled_at' => $scheduledAt,
        ]);
    }

    private function rawStored(Appointment $a): string
    {
        return Typed::string(DB::table('appointments')->where('id', $a->id)->value('scheduled_at'));
    }
}
