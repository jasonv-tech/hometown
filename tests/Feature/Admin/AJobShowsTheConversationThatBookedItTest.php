<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Actions\Appointments\HandOverAppointmentAction;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * A job's page in the panel showed "the conversation that produced this booking" by looking for the customer's last
 * chat with Homie: on a job the pro booked, it was a chat about gutters. Homie marks the conversation it books from;
 * that is the one shown, without its system events.
 */
final class AJobShowsTheConversationThatBookedItTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_shows_the_conversation_that_booked_the_job_and_no_other(): void
    {
        $customer = User::factory()->create();
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $chat = function (string $said, ?int $appointmentId, string $at) use ($customer): ChatThread {
            $thread = ChatThread::create(['is_ai_chat' => true, 'appointment_id' => $appointmentId]);
            $thread->forceFill(['created_at' => $at])->save();
            ChatParticipant::create(['thread_id' => $thread->id, 'user_id' => $customer->id]);
            ChatMessage::create(['thread_id' => $thread->id, 'user_id' => $customer->id, 'role' => 'user', 'content' => $said]);

            return $thread;
        };

        $booked = Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled', 'created_by_ai' => true,
            'service_title' => 'Gate repair', 'scheduled_at' => now()->addDays(3),
        ]);
        $booked->forceFill(['created_at' => now()->subHour()])->save();
        $fromHomie = $chat('My side gate sticks.', $booked->id, now()->subHours(3)->toDateTimeString());
        ChatMessage::create(['thread_id' => $fromHomie->id, 'role' => 'system', 'content' => 'SYSTEM EVENT: Context sync']);
        // A later chat about something else, before the job was saved.
        $chat('My gutters need cleaning.', null, now()->subHours(2)->toDateTimeString());
        $byThePro = Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled',
            'service_title' => 'Fence repair', 'scheduled_at' => now()->addDays(5),
        ]);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$booked->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('ai_chat.thread_id', $fromHomie->id)
                ->where('ai_chat.linked', true)
                ->has('ai_chat.messages', 1)
                ->where('ai_chat.messages.0.content', 'My side gate sticks.'));
        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$byThePro->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('ai_chat', null));
    }

    /**
     * A booking Homie made before it stamped conversations falls back to the
     * customer's last one with it. #53, a fence repair, showed the conversation
     * that booked #26, their ceiling fans.
     */
    public function test_an_older_booking_never_shows_the_conversation_of_another_job(): void
    {
        $customer = User::factory()->create();
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $job = fn (string $title): Appointment => Appointment::create([
            'company_id' => $company->id, 'user_id' => $customer->id, 'status' => 'scheduled', 'created_by_ai' => true,
            'service_title' => $title, 'scheduled_at' => now()->addDays(3),
        ]);
        $fans = $job('Ceiling fan installation');
        $chat = ChatThread::create(['is_ai_chat' => true, 'appointment_id' => $fans->id]);
        $chat->forceFill(['created_at' => now()->subHour()])->save();
        ChatParticipant::create(['thread_id' => $chat->id, 'user_id' => $customer->id]);
        ChatMessage::create(['thread_id' => $chat->id, 'user_id' => $customer->id, 'role' => 'user', 'content' => 'Two ceiling fans, please.']);
        $fence = $job('Fence repair, 20 feet');

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get("/dashboard/v2/appointments/{$fence->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('ai_chat', null));

        // An older one, stamped with no job, still shows, and says it isn't linked: it may be about another.
        $older = ChatThread::create(['is_ai_chat' => true]);
        $older->forceFill(['created_at' => now()->subDays(2)])->save();
        ChatParticipant::create(['thread_id' => $older->id, 'user_id' => $customer->id]);
        ChatMessage::create(['thread_id' => $older->id, 'user_id' => $customer->id, 'role' => 'user', 'content' => 'My gutters need cleaning.']);
        $this->actingAs(User::factory()->create(['role' => 'super_admin']))->get("/dashboard/v2/appointments/{$fence->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('ai_chat.thread_id', $older->id)->where('ai_chat.linked', false));
    }

    /**
     * A hand-over lets the texts go (the old line's Homie can't touch the job),
     * and the page lost the conversation the job was booked in, or showed one
     * of the pro's own chats with Homie in its place.
     */
    public function test_a_job_passed_to_another_pro_still_shows_the_texts_it_was_booked_in(): void
    {
        $pro = User::factory()->create(['is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $taker = User::factory()->create(['is_contractor' => true]);
        $other = Company::create(['owner_id' => $taker->id, 'name' => 'Gulf Coast Gates', 'is_active' => true]);
        // The new pro's own chat with Homie, from before the job: a job booked by text is filed under its pro.
        $own = ChatThread::create(['is_ai_chat' => true]);
        $own->forceFill(['created_at' => now()->subDay()])->save();
        ChatParticipant::create(['thread_id' => $own->id, 'user_id' => $taker->id]);
        ChatMessage::create(['thread_id' => $own->id, 'user_id' => $taker->id, 'role' => 'user', 'content' => 'Write my fall specials text.']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        $job = Appointment::create([
            'company_id' => $company->id, 'user_id' => $pro->id, 'status' => 'scheduled', 'created_by_ai' => true,
            'service_title' => 'Gate repair', 'contact_phone' => '+16015550147', 'scheduled_at' => now()->addDays(3),
        ]);
        $texts = ChatThread::create(['origin_type' => 'sms', 'is_ai_chat' => true, 'is_guest' => true, 'appointment_id' => $job->id, 'session_id' => 'sms:+16015550147|+16015550100']);
        ChatMessage::create(['thread_id' => $texts->id, 'role' => 'user', 'content' => 'My gate sticks. I’m in 39531.']);

        resolve(HandOverAppointmentAction::class)->execute($job, $other);
        // The morning text went out, and its mark with it.
        $job->refresh()->deleteMeta(Appointment::META_HANDED_OVER_TEXTS);

        $this->assertNull($texts->refresh()->appointment_id);
        $this->assertSame('39531', $job->refresh()->knownZip());
        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$job->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('ai_chat.thread_id', $texts->id)
                ->where('ai_chat.messages.0.content', 'My gate sticks. I’m in 39531.'));

        // A job passed before the page kept the conversation shows none, never the pro's own.
        $job->refresh()->deleteMeta(Appointment::META_BOOKED_IN);
        $this->actingAs($admin)->get("/dashboard/v2/appointments/{$job->id}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('ai_chat', null));
    }
}
