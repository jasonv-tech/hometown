<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\ActivityEntry;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\Customer;
use App\Models\QuestDefinition;
use App\Models\Review;
use App\Models\User;
use App\Models\UserQuest;
use App\Models\UserRank;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

/** The demo business's chats, reviews, quests, rank and activity feed. */
trait SeedsTheConversations
{
    private const array ACTIVITY_SUMMARIES = [
        'note.created' => 'Note added to customer record.',
        'quote.sent' => 'Quote sent via email.',
        'quote.viewed' => 'Customer viewed the quote.',
        'quote.approved' => 'Quote approved and signed.',
        'appointment.scheduled' => 'Appointment scheduled.',
        'appointment.completed' => 'Job completed successfully.',
        'payment.received' => 'Payment received.',
        'sms.sent' => 'SMS reminder sent.',
        'email.opened' => 'Customer opened follow-up email.',
        'ai.health_score.updated' => 'Health score recalculated by AI.',
        'deal.stage_changed' => 'Deal moved to next stage.',
        'task.completed' => 'Task marked as completed.',
        'customer.created' => 'New customer added to CRM.',
        'lead.captured' => 'New lead captured from website.',
        'lead.qualified' => 'Lead qualified by AI scoring.',
    ];

    private const array ACTIVITY_KINDS = [
        'note.created', 'quote.sent', 'quote.viewed', 'quote.approved',
        'appointment.scheduled', 'appointment.completed', 'payment.received',
        'sms.sent', 'email.opened', 'ai.health_score.updated',
        'deal.stage_changed', 'task.completed', 'customer.created',
        'lead.captured', 'lead.qualified',
    ];

    private const array REVIEW_COMMENTS = [
        'Excellent work! Very professional and thorough.',
        'Great service, arrived on time and cleaned up after.',
        'Good job overall, would hire again.',
        'Very knowledgeable and efficient. Highly recommend!',
        'Professional, courteous, and skilled. 5 stars!',
        'Decent work but took longer than expected.',
        "Outstanding quality. Best contractor I've used.",
        'Fast, reliable, and fairly priced.',
        'Went above and beyond expectations!',
        'Solid work, good communication throughout.',
        'Very impressed with the attention to detail.',
        'Would definitely recommend to friends and family.',
    ];

    private const array APPOINTMENT_CHAT = [
        ['role' => 'user', 'content' => "Hi, I'm on my way to your location now."],
        ['role' => 'user', 'content' => 'I should arrive in about 15 minutes.'],
        ['role' => 'user', 'content' => 'All done! The repair went smoothly. Please check everything and let me know if you have questions.'],
        ['role' => 'user', 'content' => "I've left the invoice on the counter. Thanks for choosing our service!"],
    ];

    private const array AI_CHAT = [
        ['role' => 'user', 'content' => 'What plumbing services do you offer?'],
        ['role' => 'assistant', 'content' => 'We offer a full range of plumbing services including pipe repair, fixture installation, water heater replacement, and emergency leak repairs. Our rates start at $95/hour.'],
        ['role' => 'user', 'content' => 'Great, can I schedule a visit for next Tuesday?'],
        ['role' => 'assistant', 'content' => "I'd be happy to help you schedule! We have availability next Tuesday between 9 AM and 3 PM. Would morning or afternoon work better for you?"],
        ['role' => 'user', 'content' => 'Morning works, around 10 AM please.'],
        ['role' => 'assistant', 'content' => "Perfect! I've noted your preference for Tuesday at 10 AM. To confirm the booking, I'll need your address and a brief description of the issue. What plumbing concern are you looking to address?"],
    ];

    /** @param  Collection<int, Appointment>  $appointments */
    private function seedChatThreads(Collection $appointments): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->assistantThread($i);
        }

        foreach ($appointments->where('status', 'completed')->values()->take(2) as $appt) {
            $this->jobThread($appt);
        }
    }

    /** A conversation with the assistant, a little older for each $i. */
    private function assistantThread(int $i): void
    {
        $thread = ChatThread::create([
            'origin_type' => User::class,
            'origin_id' => $this->user()->id,
            'is_ai_chat' => true,
            'ai_budget' => mt_rand(50, 300),
            'is_ai_generating' => false,
            'is_guest' => false,
        ]);

        ChatParticipant::create([
            'thread_id' => $thread->id,
            'user_id' => $this->user()->id,
            'joined_at' => now(),
        ]);

        $offset = $i * 2;
        foreach (self::AI_CHAT as $idx => $msg) {
            ChatMessage::forceCreate([
                'thread_id' => $thread->id,
                'user_id' => $msg['role'] === 'user' ? $this->user()->id : null,
                'role' => $msg['role'],
                'content' => $msg['content'],
                'created_at' => Date::now()->subHours(48 - $offset)->addMinutes($idx * 3),
            ]);
        }
    }

    /** The pro's messages on a finished job's thread. */
    private function jobThread(Appointment $appt): void
    {
        $thread = ChatThread::create([
            'origin_type' => $appt->getMorphClass(),
            'origin_id' => $appt->id,
            'appointment_id' => $appt->id,
            'is_ai_chat' => false,
            'is_ai_generating' => false,
            'is_guest' => false,
        ]);

        ChatParticipant::create([
            'thread_id' => $thread->id,
            'user_id' => $this->user()->id,
            'joined_at' => now(),
        ]);

        foreach (self::APPOINTMENT_CHAT as $idx => $msg) {
            ChatMessage::forceCreate([
                'thread_id' => $thread->id,
                'user_id' => $this->user()->id,
                'role' => $msg['role'],
                'content' => $msg['content'],
                'created_at' => Date::now()->subDays(mt_rand(1, 14))->addMinutes($idx * 20),
            ]);
        }
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     */
    private function seedReviews(Collection $appointments, int $count): void
    {
        $completedAppts = $appointments->where('status', 'completed')->values();

        for ($i = 0; $i < min($count, $completedAppts->count()); $i++) {
            $appt = $completedAppts[$i] ?? null;
            if ($appt === null) {
                break;
            }

            $stars = mt_rand(3, 5);

            // A pro cannot rate their own business, and a customer rates it once: one demo customer per review.
            $reviewer = User::firstOrCreate(
                ['email' => "demo_customer_{$i}@demo.wf"],
                [
                    'first_name' => $this->pick($this->firstNames),
                    'last_name' => $this->pick($this->lastNames),
                    'password' => bcrypt('demo1234'),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ],
            );

            // forceCreate: the date the review was left is not a fillable column, and outside
            // production a discarded attribute is an error rather than a silent loss.
            Review::forceCreate([
                'reviewable_type' => $this->company()->getMorphClass(),
                'reviewable_id' => $this->company()->id,
                'user_id' => $reviewer->id,
                'stars' => $stars,
                'title' => $stars >= 4 ? 'Great Experience' : 'Decent Service',
                'comment' => self::REVIEW_COMMENTS[$i % count(self::REVIEW_COMMENTS)],
                'communication' => mt_rand(3, 5),
                'timeliness' => mt_rand(3, 5),
                'manners' => mt_rand(4, 5),
                'expertise' => mt_rand(3, 5),
                'cleanup' => mt_rand(3, 5),
                'created_at' => $appt->scheduled_at,
            ]);
        }
    }

    private function seedQuests(int $count): void
    {
        $definitions = QuestDefinition::limit($count)->get();

        if ($definitions->isEmpty()) {
            $this->command->warn('No quest definitions found. Run QuestDefinitionSeeder first.');

            return;
        }

        $statuses = ['completed', 'completed', 'in_progress', 'in_progress', 'in_progress', 'in_progress', 'locked', 'locked'];

        foreach ($definitions->take($count) as $idx => $def) {
            $status = $statuses[$idx] ?? 'locked';
            UserQuest::firstOrCreate(
                ['user_id' => $this->user()->id, 'quest_definition_id' => $def->id],
                [
                    'quest_id' => $def->code,
                    'title' => $def->title,
                    'status' => $status,
                    'progress' => match ($status) {
                        'completed' => 100,
                        'in_progress' => mt_rand(20, 80),
                        default => 0,
                    },
                    'completed_at' => $status === 'completed' ? Date::now()->subDays(mt_rand(1, 30)) : null,
                ],
            );
        }
    }

    private function seedUserRank(): void
    {
        UserRank::firstOrCreate(
            ['user_id' => $this->user()->id],
            [
                'rank' => 'ESTABLISHED',
                'rank_level' => 3,
                'total_earnings' => 38500.00,
                'jobs_completed' => 35,
                'average_rating' => 4.72,
                'rank_achieved_at' => Date::now()->subDays(45),
                'homie_message' => "You're building a solid reputation! Keep delivering quality work.",
            ],
        );
    }

    /**
     * @param  Collection<int, Customer>  $customers
     */
    private function seedActivityEntries(Collection $customers, int $count): void
    {

        $actorTypes = ['user', 'system', 'ai'];

        for ($i = 0; $i < $count; $i++) {
            $customer = $customers->random();
            $kind = self::ACTIVITY_KINDS[array_rand(self::ACTIVITY_KINDS)];
            $actorType = str_starts_with($kind, 'ai.') ? 'ai' : $actorTypes[array_rand($actorTypes)];

            ActivityEntry::create([
                'company_id' => $this->company()->id,
                'subject_type' => Customer::class,
                'subject_id' => $customer->id,
                'actor_user_id' => $actorType === 'user' ? $this->user()->id : null,
                'actor_type' => $actorType,
                'kind' => $kind,
                'summary' => self::ACTIVITY_SUMMARIES[$kind],
                'payload' => $actorType === 'ai'
                    ? ['prompt_version' => 'v1.0', 'confidence' => round(mt_rand(70, 99) / 100, 2), 'explanation' => 'AI-driven decision.']
                    : null,
                'occurred_at' => Date::now()->subHours(mt_rand(1, 720)),
            ]);
        }
    }
}
