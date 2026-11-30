<?php

declare(strict_types=1);

namespace App\Actions\Onboarding;

use App\Models\Company;
use App\Models\OnboardingProgress;
use App\Models\ProviderAvailability;
use App\Models\User;
use App\Support\IncomeProjection;
use App\Support\Typed;
use App\Support\WeeklyHoursMatrix;
use Illuminate\Support\Facades\DB;

/**
 * Keeps what the pro answered on one onboarding screen. Who they are goes on their account, where they work on their
 * business, the weekly grid on their hours; the rest waits on the onboarding row until the last screen.
 */
final readonly class SaveOnboardingScreenAction
{
    /** The answers each screen keeps on the onboarding row. */
    private const array ANSWERS = [
        5 => ['monthly_income_goal'],
        6 => ['selected_skills'],
        7 => ['schedule_access_granted'],
        8 => ['availability_matrix'],
        9 => ['skill_experience_levels'],
        10 => ['vehicles', 'tools'],
        11 => ['skill_pricing'],
        13 => ['mission_statement'],
    ];

    private const int LAST_SCREEN = 13;

    public function __construct(private CompleteFoundingOnboardingAction $complete) {}

    /** @param  array<array-key, mixed>  $input */
    public function execute(User $user, OnboardingProgress $progress, int $screen, array $input, bool $finish): void
    {
        DB::transaction(function () use ($user, $progress, $screen, $input, $finish): void {
            $this->saveOnTheAccount($user, $screen, $input);
            $progress->fill(array_intersect_key($input, array_flip(self::ANSWERS[$screen] ?? [])));
            if ($screen === 8 && array_key_exists('availability_matrix', $input)) {
                $this->keepTheWeek($user, is_array($input['availability_matrix']) ? $input['availability_matrix'] : []);
            }

            if ($screen === 12) {
                $progress->income_projection = IncomeProjection::for(Typed::float($progress->monthly_income_goal, 4000.0), $progress->skill_pricing ?? []);
            }

            if ($screen === self::LAST_SCREEN && $finish) {
                $this->complete->execute($user, $progress);
                $progress->is_completed = true;
            }

            $progress->current_screen = $screen;
            $progress->founding_progress = OnboardingProgress::foundingProgressAt($screen);
            $progress->save();
        });
    }

    /** @param  array<array-key, mixed>  $input */
    private function saveOnTheAccount(User $user, int $screen, array $input): void
    {
        if ($screen === 3 && array_key_exists('first_name', $input)) {
            $user->update(['first_name' => $input['first_name'], 'last_name' => $input['last_name'] ?? null, 'phone' => $input['phone'] ?? null, 'email' => $input['email'] ?? null]);
        }

        $company = $screen === 4 && array_key_exists('address', $input) ? $user->companies()->first() : null;
        if ($company instanceof Company) {
            // A blank zip or a point at zero keeps what the business had.
            $company->update([
                'service_area' => $input['address'],
                'service_radius_km' => $input['service_radius_km'] ?? null,
                'zipcode' => Typed::filled($input['zipcode'] ?? null) ?? $company->zipcode,
                'latitude' => Typed::float($input['latitude'] ?? null) !== 0.0 ? ($input['latitude'] ?? null) : $company->latitude,
                'longitude' => Typed::float($input['longitude'] ?? null) !== 0.0 ? ($input['longitude'] ?? null) : $company->longitude,
            ]);
        }
    }

    /** @param  array<array-key, mixed>  $matrix */
    private function keepTheWeek(User $user, array $matrix): void
    {
        $company = $user->companies()->first();
        if (! $company instanceof Company) {
            return;
        }

        $week = WeeklyHoursMatrix::read($matrix);
        ProviderAvailability::query()->updateOrCreate(
            ['company_id' => $company->id, 'listing_id' => null, 'date' => null, 'is_generated' => true],
            ['work_days' => $week['work_days'], 'slots' => $week['slots'], 'is_active' => $week['slots'] !== [], 'vacation_days' => [], 'busy_slots' => []],
        );
    }
}
