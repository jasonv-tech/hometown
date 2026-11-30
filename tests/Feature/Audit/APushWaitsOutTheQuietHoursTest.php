<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Jobs\DeliverNotificationJob;
use App\Models\Notification;
use App\Models\User;
use App\Notifications\PushNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A push that lands in the receiver's quiet hours waits for them to end. It dispatched itself again with a delay the
 * sync queue ignores, so every notification created at night, in local runs and in this suite, called itself until the
 * stack ran out. No test created one at night.
 */
final class APushWaitsOutTheQuietHoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_notification_created_at_night_does_not_call_itself_forever(): void
    {
        $notification = $this->atNight();

        $this->assertNull($notification->refresh()->sent_at);
    }

    public function test_on_a_real_queue_the_same_push_waits_for_the_morning(): void
    {
        $notification = $this->atNight();

        $job = new DeliverNotificationJob($notification->id)->withFakeQueueInteractions();
        $job->handle(resolve(PushNotifier::class));

        $job->assertReleased();
    }

    private function atNight(): Notification
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-24 23:30', 'America/Chicago'));
        $receiver = User::factory()->create(['timezone' => 'America/Chicago']);

        return Notification::create(['receiver_id' => $receiver->id, 'type' => 'test', 'message' => 'Your quote was approved.']);
    }
}
