<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Appointment;
use App\Models\DeviceToken;
use App\Models\User;
use App\Notifications\PushNotifier;
use App\Support\Timezone;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A contractor's "Today: N jobs" push, sent when their day starts. Planned at
 * 07:00 UTC by {@see SendAppointmentReminders} and delayed to the moment their
 * window opens; the jobs are counted now, when it goes, not when it was planned.
 */
final class SendMorningAgenda implements ShouldQueue
{
    use Queueable;

    /** Statuses of an appointment that is not going to happen today. */
    public const array NOT_HAPPENING = ['cancelled', 'completed', 'work_complete', 'declined'];

    public int $tries = 2;

    public function __construct(
        public readonly int $ownerId,
        public readonly string $day,
    ) {}

    public function handle(): void
    {
        $push = resolve(PushNotifier::class);
        $owner = User::find($this->ownerId);
        if ($owner === null) {
            return;
        }

        $tz = Timezone::BUSINESS;
        $day = Date::parse($this->day, $tz);
        $appointments = Appointment::excludeQa()
            ->whereHas('company', fn (QueryBuilder $q): QueryBuilder => $q->where('owner_id', $owner->id))
            ->whereBetween('scheduled_at', [$day->copy()->startOfDay()->utc(), $day->copy()->endOfDay()->utc()])
            ->whereNotIn('status', self::NOT_HAPPENING)
            ->orderBy('scheduled_at')
            ->get();

        if ($appointments->isEmpty()) {
            return;
        }

        $tokens = array_values(array_filter(DeviceToken::where('user_id', $owner->id)->pluck('fcm_token')->all(), is_string(...)));
        if ($tokens === []) {
            return;
        }

        $first = $appointments->first();
        $count = $appointments->count();
        $firstLabel = ($first->display_service_title ?? 'Job').' at '
            .$first->scheduled_at?->setTimezone($tz)->format('g:i A');
        $title = $count === 1 ? 'Today: 1 job' : "Today: {$count} jobs";
        $body = $count === 1 ? $firstLabel : "First up: {$firstLabel}";

        try {
            $push->send($tokens, $title, $body, ['type' => 'agenda']);
        } catch (Throwable $throwable) {
            Log::warning('Morning agenda push failed for user '.$owner->id.': '.$throwable->getMessage());
        }
    }
}
