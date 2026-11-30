<?php

declare(strict_types=1);

namespace App\Actions\Gamification;

use App\Models\Appointment;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Company;
use App\Models\ProviderAvailability;
use App\Models\QuestDefinition;
use App\Models\User;
use App\Models\UserQuest;
use App\Models\UserXpEntry;
use App\Support\Typed;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;

/**
 * Moves the user's open quests forward from what they have done, and completes the ones they reached with their XP.
 * Runs on every portal page, so it reads the open quests once and measures only those.
 *
 * @phpstan-type Progress array{done: bool, progress: float}
 */
final readonly class AdvanceQuestsAction
{
    /** Jobs done that complete each count quest. */
    private const array JOBS_DONE = ['first_appointment' => 1, 'appointments_5' => 5, 'appointments_10' => 10, 'appointments_25' => 25, 'appointments_50' => 50];

    /** Dollars earned that complete each revenue quest. */
    private const array EARNED = ['revenue_1000' => 1000, 'revenue_5000' => 5000];

    public function execute(User $user): void
    {
        $open = UserQuest::query()->where('user_id', $user->id)->where('status', '!=', 'completed')->with('questDefinition')->get();
        $company = $user->is_contractor === true ? $user->companies()->first() : null;
        foreach ($open as $quest) {
            $definition = $quest->questDefinition;
            $measure = $definition instanceof QuestDefinition ? $this->measure($definition->code, $user, $company) : null;
            if ($definition instanceof QuestDefinition && $measure !== null) {
                $this->advance($quest, $definition, $measure);
            }
        }
    }

    /**
     * How far the user is on a quest, from 0 to 100, and whether it is done; null for a quest nobody measures.
     *
     * @return Progress|null
     */
    private function measure(string $code, User $user, ?Company $company): ?array
    {
        return match (true) {
            $code === 'complete_profile' => $this->profile($user),
            $code === 'select_specialties' => $this->doneWhen($company instanceof Company && $company->specialtySubtypes()->exists(), false),
            $code === 'first_chat' => $this->doneWhen(ChatThread::query()->whereHas('participants', static fn (QueryBuilder $participant): QueryBuilder => $participant->where('user_id', $user->id))->exists(), false),
            $code === 'chat_expert' => $this->towards(ChatMessage::query()->where('user_id', $user->id)->count(), 50),
            $code === 'fast_responder' => $this->towards(ChatMessage::query()->where('user_id', $user->id)->count(), 10),
            ! $company instanceof Company => null,
            default => $this->measureJobs($code, $company),
        };
    }

    /** @return Progress|null */
    private function measureJobs(string $code, Company $company): ?array
    {
        $done = Appointment::query()->where('company_id', $company->id)->where('status', 'completed');

        return match (true) {
            isset(self::JOBS_DONE[$code]) => $this->towards($done->count(), self::JOBS_DONE[$code]),
            isset(self::EARNED[$code]) => $this->towards(Typed::float($done->sum('price')), self::EARNED[$code]),
            $code === 'set_availability' => $this->doneWhen(ProviderAvailability::query()->where('company_id', $company->id)->exists(), true),
            $code === 'first_5_star' => $this->doneWhen(Appointment::query()->where('company_id', $company->id)->where('rating', 5)->exists(), true),
            $code === 'maintain_4_8_rating' => $this->rating($done),
            $code === 'perfect_streak' => $this->streak($done),
            $code === 'early_bird' => $this->towards($this->atHours($done, 0, 9), 5),
            $code === 'night_owl' => $this->towards($this->atHours($done, 20, 24), 5),
            $code === 'weekend_warrior' => $this->towards($done->whereNotNull('scheduled_at')->get(['scheduled_at'])->filter(static fn (Appointment $job): bool => $job->scheduled_at?->isWeekend() === true)->count(), 10),
            default => null,
        };
    }

    /** @return Progress */
    private function profile(User $user): array
    {
        $completion = $user->getProfileCompletion();

        return ['done' => ($completion['missing'] ?? []) === [], 'progress' => Typed::float($completion['percentage'] ?? 0)];
    }

    /**
     * Ten rated jobs averaging 4.8 or more.
     *
     * @param  Builder<Appointment>  $done  the pro's finished jobs, averaged over the rated ones
     * @return Progress
     */
    private function rating(Builder $done): array
    {
        $rated = (clone $done)->whereNotNull('rating');
        $count = $rated->count();

        return ['done' => $count >= 10 && Typed::float($rated->avg('rating')) >= 4.8, 'progress' => min(100.0, $count * 10.0)];
    }

    /**
     * The last ten rated jobs all at five stars.
     *
     * @param  Builder<Appointment>  $done  the pro's finished jobs, read newest first
     * @return Progress
     */
    private function streak(Builder $done): array
    {
        $ratings = (clone $done)->whereNotNull('rating')->latest('updated_at')->limit(10)->pluck('rating')->map(Typed::int(...));
        if ($ratings->count() < 10) {
            return ['done' => false, 'progress' => 0.0];
        }

        $fives = $ratings->filter(static fn (int $rating): bool => $rating === 5)->count();

        return ['done' => $fives === 10, 'progress' => $fives * 10.0];
    }

    /**
     * Jobs done that started between those hours, on the stored clock.
     *
     * @param  Builder<Appointment>  $done  the pro's finished jobs
     */
    private function atHours(Builder $done, int $from, int $to): int
    {
        return (clone $done)->whereNotNull('scheduled_at')->get(['scheduled_at'])
            ->filter(static fn (Appointment $job): bool => $job->scheduled_at !== null && $job->scheduled_at->hour >= $from && $job->scheduled_at->hour < $to)
            ->count();
    }

    /** @param  array{done: bool, progress: float}  $measure */
    private function advance(UserQuest $quest, QuestDefinition $definition, array $measure): void
    {
        if ($measure['done']) {
            $quest->forceFill(['status' => 'completed', 'progress' => 100, 'completed_at' => Date::now()])->save();
            UserXpEntry::query()->create([
                'user_id' => $quest->user_id,
                'xp_change' => $definition->xp_value ?? 10,
                'source' => 'quest',
                'source_id' => (string) $quest->id,
                'description' => 'Quest completed: '.$definition->title,
            ]);
            Log::info('Quest completed', ['user_id' => $quest->user_id, 'quest' => $definition->code, 'xp_awarded' => $definition->xp_value]);

            return;
        }

        if ($measure['progress'] > 0) {
            $quest->forceFill(['status' => 'in_progress', 'progress' => (int) round($measure['progress'])])->save();
        }
    }

    /** @return Progress */
    private function towards(float|int $reached, int $needed): array
    {
        return ['done' => $reached >= $needed, 'progress' => min(100.0, $reached / $needed * 100)];
    }

    /** @return Progress */
    private function doneWhen(bool $done, bool $showsProgress): array
    {
        return ['done' => $done, 'progress' => $done && $showsProgress ? 100.0 : 0.0];
    }
}
