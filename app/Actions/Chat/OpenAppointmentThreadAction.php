<?php

declare(strict_types=1);

namespace App\Actions\Chat;

use App\Models\Appointment;
use App\Models\ChatParticipant;
use App\Models\ChatThread;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The conversation about one appointment: tied to it, with exactly the customer and the pro who owns the job now.
 * Anyone else (a pro the job was moved away from, an account that was never part of it) is taken out; the team's
 * back-office accounts stay, since they write in it from the panel.
 */
final class OpenAppointmentThreadAction
{
    public function execute(Appointment $appointment): ChatThread
    {

        return DB::transaction(function () use ($appointment): ChatThread {
            // One thread per appointment, even when the page and a message arrive together.
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $thread = $locked->thread()->first()
                ?? $locked->thread()->create(['is_ai_chat' => false, 'appointment_id' => $locked->id]);
            if ($thread->appointment_id === null) {
                // The inboxes list threads by their appointment.
                $thread->forceFill(['appointment_id' => $locked->id])->save();
            }

            $people = array_values(array_unique(array_filter([$locked->user_id, $locked->company?->owner_id], static fn (?int $id): bool => ($id ?? 0) > 0)));
            ChatParticipant::where('thread_id', $thread->id)
                ->whereNotIn('user_id', $people)
                ->whereNotIn('user_id', User::query()->backOffice()->select('id'))
                ->delete();
            foreach ($people as $userId) {
                ChatParticipant::firstOrCreate(['thread_id' => $thread->id, 'user_id' => $userId], ['joined_at' => now()]);
            }

            return $thread;
        });
    }
}
