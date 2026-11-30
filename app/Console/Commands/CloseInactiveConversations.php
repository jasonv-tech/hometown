<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Messaging\RelayOutboundTextAction;
use App\Enums\CancellationReason;
use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Notifications\PushNotifier;
use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Closes a request made by text that never got a day, once its conversation has gone quiet on both sides for the window
 * (two weeks unless set): the request is cancelled, Homie stops answering the thread, and both are told. More in
 * docs/internal/audit/CloseInactiveConversations.md.
 */
class CloseInactiveConversations extends Command
{
    protected $signature = 'conversations:close-inactive {--hours=336 : Inactivity window in hours} {--dry : Report only, change nothing}';

    protected $description = 'Close SMS conversations + their appointment after N hours with no activity from either party';

    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $dry = (bool) $this->option('dry');
        $cutoff = Date::now()->subHours($hours);

        $threads = ChatThread::query()
            ->where('origin_type', 'sms')
            ->whereNotNull('appointment_id')
            ->whereNull('deleted_at')
            ->get();

        $closed = 0;
        $checked = 0;

        foreach ($threads as $thread) {
            $appt = $this->openRequest($thread);
            if (! $appt instanceof Appointment) {
                continue;
            }

            $checked++;
            // Last activity on this conversation, any party.
            $lastActivity = Date::parse(Typed::filled(ChatMessage::where('thread_id', $thread->id)->max('created_at')) ?? $thread->updated_at);
            if ($lastActivity->greaterThan($cutoff)) {
                continue;
            }

            if ($dry) {
                $this->line("would close thread {$thread->id} (appt {$appt->id}), last activity {$lastActivity->diffForHumans()}");
                $closed++;

                continue;
            }

            $this->close($appt, $thread, $hours, $lastActivity);
            $closed++;
        }

        $this->info(($dry ? '[dry] ' : '')."Checked {$checked} open SMS conversations, closed {$closed} inactive (> {$hours}h).");

        return self::SUCCESS;
    }

    /** The thread's request still waiting for a time: booked, with none set. */
    private function openRequest(ChatThread $thread): ?Appointment
    {
        $appt = $thread->appointment()->first();

        return $appt !== null && in_array((string) $appt->status, Appointment::BOOKED, true) && $appt->scheduled_at === null ? $appt : null;
    }

    /** Closes the job and the thread, tells both sides, and logs it. */
    private function close(Appointment $appt, ChatThread $thread, int $hours, Carbon $lastActivity): void
    {
        $appt->update([
            'status' => 'cancelled',
            'cancellation_reason' => CancellationReason::ConversationWentQuiet,
        ]);
        $thread->forceFill(['is_ai_active' => false])->save();

        $this->notifyCustomer($thread, $appt);
        $this->notifyContractor($thread, $appt, $hours);

        Log::info('[CloseInactive] closed conversation', [
            'thread_id' => $thread->id,
            'appointment_id' => $appt->id,
            'last_activity' => $lastActivity->toIso8601String(),
            'inactive_hours' => $hours,
        ]);
    }

    /** From the pro's line, in the conversation the pro reads, and never to a number that texted STOP. */
    private function notifyCustomer(ChatThread $thread, Appointment $appt): void
    {
        if ($thread->textPair()[0] === '') {
            return;
        }

        // From the business, in the customer's language, as every text on the pro's line is.
        $company = $appt->businessName();
        $title = $appt->display_service_title;
        $text = str_starts_with((Typed::filled($thread->getMeta('sms_language')) ?? 'en'), 'es')
            ? "{$company}: No supimos de ti sobre tu solicitud".(($title ?? '') !== '' ? " de {$title}" : '').', así que la cerramos. Escríbenos cuando quieras para agendar.'
            : "{$company}: We haven’t heard back about your ".(($title ?? '') !== '' ? "{$title} request" : 'request').', so we’ve closed it. Text us any time to book again.';
        try {
            if (resolve(RelayOutboundTextAction::class)->execute($thread, $text) !== null) {
                $thread->messages()->create(['role' => 'assistant', 'content' => $text, 'metadata' => ['channel' => 'sms', 'outbound' => true]]);
            }
        } catch (Throwable $throwable) {
            Log::warning('[CloseInactive] customer SMS failed: '.$throwable->getMessage(), [
                'thread_id' => $thread->id,
            ]);
        }
    }

    private function notifyContractor(ChatThread $thread, Appointment $appt, int $hours): void
    {
        $contractorId = Typed::id($thread->getMeta('sms_contractor_user_id'));
        if ($contractorId === null) {
            return;
        }

        try {
            resolve(PushNotifier::class)->sendToUser(
                Typed::int($contractorId),
                'Request closed',
                // Nobody wrote for that long, either side: said so, not as the customer's silence.
                'The '.(Typed::filled($appt->display_service_title) ?? 'service').' request from '.(Typed::filled($appt->customerLabel()) ?? 'your customer').' had no messages for '.max(1, intdiv($hours, 24)).' days, so Homie closed it.',
                ['type' => 'sms', 'thread_id' => (string) $thread->id],
            );
        } catch (Throwable $throwable) {
            Log::warning('[CloseInactive] contractor push failed: '.$throwable->getMessage(), [
                'thread_id' => $thread->id,
            ]);
        }
    }
}
