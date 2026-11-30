<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Jobs\DeliverHeldPush;
use App\Jobs\SendAppointmentReminders;
use App\Jobs\SendMorningAgenda;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Notifications\PushNotifier;
use App\Support\Phone;
use App\Support\QuietHours;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\TestCase;

/**
 * No 2am "Today: 1 job" push for a 9am job: notifications stop an hour after a pro's working hours and start an hour
 * before them.
 */
final class NothingWakesAProAtNightTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->pro = User::factory()->create(['timezone' => 'America/Chicago', 'quiet_hours_enabled' => true]);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Hometown Workforce', 'is_active' => true, 'is_admin' => false]);
        ProviderAvailability::create([
            'company_id' => $this->company->id,
            'slots' => array_map(fn (int $d): array => ['start' => '09:00', 'end' => '16:00', 'days' => [$d]], [1, 2, 3, 4, 5]),
            'work_days' => [1, 2, 3, 4, 5],
            'is_active' => true,
            'is_generated' => true,
        ]);
    }

    #[Override]
    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    public function test_the_window_is_their_hours_with_an_hour_either_side(): void
    {
        $this->assertSame([17 * 60, 8 * 60], $this->pro->quietWindow());
    }

    public function test_someone_with_no_hours_keeps_the_default(): void
    {
        $customer = User::factory()->create(['timezone' => 'America/Chicago']);

        $this->assertSame([QuietHours::DEFAULT_START, QuietHours::DEFAULT_END], $customer->quietWindow());
    }

    public function test_times_they_picked_themselves_win(): void
    {
        $this->pro->update(['quiet_follows_hours' => false, 'quiet_start' => 22 * 60, 'quiet_end' => 6 * 60]);

        $this->assertSame([22 * 60, 6 * 60], ($this->reloaded($this->pro))->quietWindow());
    }

    public function test_the_app_is_shown_the_window_in_effect(): void
    {
        $this->actingAs($this->pro, 'sanctum')->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.quiet_start', 17 * 60)
            ->assertJsonPath('user.quiet_end', 8 * 60)
            ->assertJsonPath('user.quiet_follows_hours', true);
    }

    /** An app from before this sends the window back on every switch flip. */
    public function test_sending_back_the_same_times_keeps_following_their_hours(): void
    {
        $this->actingAs($this->pro, 'sanctum')->putJson('/api/user/settings', [
            'quiet_hours_enabled' => true, 'quiet_start' => 17 * 60, 'quiet_end' => 8 * 60,
        ])->assertOk();

        $this->assertTrue($this->pro->refresh()->quiet_follows_hours);
    }

    public function test_picking_other_times_stops_following_their_hours(): void
    {
        $this->actingAs($this->pro, 'sanctum')->putJson('/api/user/settings', [
            'quiet_start' => 20 * 60, 'quiet_end' => 7 * 60,
        ])->assertOk()->assertJsonPath('user.quiet_start', 20 * 60);

        $this->assertFalse($this->pro->refresh()->quiet_follows_hours);
    }

    public function test_a_push_at_11pm_waits_for_8am(): void
    {
        Queue::fake();
        Date::setTestNow(Date::parse('2026-09-27 23:00', 'America/Chicago'));

        resolve(PushNotifier::class)->sendToUser($this->pro, 'Assistant replied', 'Hi Johnson');

        Queue::assertPushed(DeliverHeldPush::class, function (DeliverHeldPush $job): bool {
            $at = Date::now()->addSeconds(is_int($job->delay) ? $job->delay : 0);

            return $at->setTimezone('America/Chicago')->format('H:i') === '08:00';
        });
    }

    public function test_a_push_in_working_hours_is_not_held(): void
    {
        Queue::fake();
        Date::setTestNow(Date::parse('2026-09-28 11:00', 'America/Chicago'));

        resolve(PushNotifier::class)->sendToUser($this->pro, 'Assistant replied', 'Hi Johnson');

        Queue::assertNotPushed(DeliverHeldPush::class);
    }

    /** Planned at 07:00 UTC, 2am in Mississippi; sent at 8am, when their day starts. */
    public function test_the_agenda_goes_when_their_day_starts(): void
    {
        Queue::fake();
        Date::setTestNow(Date::parse('2026-09-25 07:00', 'UTC'));
        Appointment::create([
            'user_id' => User::factory()->create()->id,
            'company_id' => $this->company->id,
            'scheduled_at' => Date::parse('2026-09-25 09:00', 'America/Chicago'),
            'status' => 'scheduled',
        ]);

        new SendAppointmentReminders('morning_agenda')->handle(resolve(AppointmentNotifier::class));

        Queue::assertPushed(SendMorningAgenda::class, fn (SendMorningAgenda $job): bool => $job->ownerId === $this->pro->id
            && $job->delay instanceof DateTimeInterface && Date::instance($job->delay)->setTimezone('America/Chicago')->format('Y-m-d H:i') === '2026-09-25 08:00');
    }

    /** On the night the clocks fall back, midnight plus 480 minutes is 7:00. */
    public function test_the_window_still_opens_at_8_the_day_the_clocks_change(): void
    {
        $opens = $this->pro->quietOpensAt(Date::parse('2026-11-01 03:00', 'America/Chicago'));
        $this->assertInstanceOf(CarbonImmutable::class, $opens);

        $this->assertSame('2026-11-01 08:00', $opens->setTimezone('America/Chicago')->format('Y-m-d H:i'));
    }

    public function test_the_profile_no_longer_grows_a_one_on_every_save(): void
    {
        $this->assertSame('+16625550174', Phone::withoutRepeatedCountryCode('+11116625550174'));
        $this->assertSame('+12285550100', Phone::withoutRepeatedCountryCode('+112285550100'));
        $this->assertSame('+12285550100', Phone::withoutRepeatedCountryCode('+12285550100'));
        $this->assertSame('+5215512345678', Phone::withoutRepeatedCountryCode('+5215512345678'));
    }
}
