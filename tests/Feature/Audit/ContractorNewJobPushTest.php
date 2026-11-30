<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\AppointmentNotifier;
use App\Notifications\PushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Override;
use Tests\Support\Fakes\RecordingPush;
use Tests\TestCase;

/**
 * A push when a new service is booked: the line owner is pushed, not only the client, and self-booking never pushes
 * them their own job. More in docs/internal/audit/ContractorNewJobPushTest.md.
 */
final class ContractorNewJobPushTest extends TestCase
{
    use RefreshDatabase;

    private RecordingPush $push;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->push = new RecordingPush;
        $this->app->instance(PushNotifier::class, $this->push);
    }

    public function test_new_service_pushes_the_contractor(): void
    {
        $appt = $this->makeAppt(selfBook: false);

        resolve(AppointmentNotifier::class)->notifyNewService($this->reloaded($appt));

        $this->assertTrue(
            $this->push->pushedTo('tok-owner', 'New job'),
            'Contractor should get a "New job booked" push'
        );
    }

    public function test_self_booking_does_not_push_the_contractor_their_own_job(): void
    {
        $appt = $this->makeAppt(selfBook: true);

        resolve(AppointmentNotifier::class)->notifyNewService($this->reloaded($appt));

        $this->assertFalse(
            $this->push->pushedTo('tok-owner', 'New job'),
            'Self-booking must not push the contractor their own job'
        );
    }

    private function makeAppt(bool $selfBook): Appointment
    {
        $owner = User::create([
            'first_name' => 'Jason', 'last_name' => 'V',
            'email' => uniqid('o').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true, 'role' => 'contractor',
        ]);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);
        DeviceToken::create([
            'user_id' => $owner->id, 'fcm_token' => 'tok-owner', 'platform' => 'android',
        ]);

        $client = $selfBook ? $owner : User::create([
            'first_name' => 'Diana', 'email' => uniqid('c').'@example.test',
            'password' => bcrypt('x'), 'is_active' => true,
        ]);

        return Appointment::create([
            'company_id' => $company->id,
            'user_id' => $client->id,
            'service_title' => 'Gate repair',
            'scheduled_at' => Date::now()->addDays(2),
            'status' => 'scheduled',
        ]);
    }
}
