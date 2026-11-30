<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\User;
use App\Models\UserRank;
use App\Support\Typed;
use Illuminate\Console\Command;

class UpdateContractorRanks extends Command
{
    /** Level, then the earnings, completed jobs and rating it takes: SOVEREIGN down to OPERATOR. */
    private const array LEVELS = [
        [10, 1_000_000, 0, 0.0], [9, 500_000, 0, 0.0], [8, 250_000, 200, 0.0], [7, 100_000, 0, 4.8], [6, 50_000, 100, 0.0],
        [5, 25_000, 50, 0.0], [4, 10_000, 0, 0.0], [3, 5_000, 0, 0.0], [2, 1_000, 0, 0.0],
    ];

    protected $signature = 'ranks:update {--user_id=}';

    protected $description = 'Update contractor ranks based on earnings, jobs completed, and ratings';

    public function handle(): int
    {
        $this->info('Starting contractor rank update...');

        $query = User::where('is_contractor', true);

        $only = Typed::id($this->option('user_id'));
        if ($only !== null) {
            $query->where('id', $only);
        }

        $contractors = $query->with('companies')->get();
        $updated = 0;

        foreach ($contractors as $contractor) {
            $company = $contractor->companies()->first();

            if (($company === null)) {
                continue;
            }

            [$rankLevel, $rankName] = $this->rank($company, $contractor);

            $updated++;
            $this->info("Updated {$contractor->first_name} {$contractor->last_name}: {$rankName} (Level {$rankLevel})");
        }

        $this->info("Successfully updated {$updated} contractor ranks.");

        return 0;
    }

    /**
     * The business's earnings, jobs and rating, and the rank they reach.
     *
     * @return array{1|2|3|4|5|6|7|8|9|10, string}
     */
    private function rank(Company $company, User $contractor): array
    {
        // Calculate stats
        $totalEarnings = Typed::float(Appointment::query()->where('company_id', $company->id)
            ->where('status', 'completed')
            ->sum('price'));

        $jobsCompleted = Appointment::where('company_id', $company->id)
            ->where('status', 'completed')
            ->count();

        $averageRating = Typed::float(Appointment::query()->where('company_id', $company->id)
            ->where('status', 'completed')
            ->whereNotNull('rating')
            ->avg('rating'));

        // Determine rank level based on earnings primarily
        $rankLevel = $this->calculateRankLevel($totalEarnings, $jobsCompleted, $averageRating);
        $rankName = UserRank::RANKS[$rankLevel]['name'];

        UserRank::query()->updateOrCreate(
            ['user_id' => $contractor->id],
            [
                'rank' => $rankName,
                'rank_level' => $rankLevel,
                'total_earnings' => $totalEarnings,
                'jobs_completed' => $jobsCompleted,
                'average_rating' => round($averageRating, 2),
                'homie_message' => UserRank::RANKS[$rankLevel]['homie_quote'],
            ]
        );

        return [$rankLevel, $rankName];
    }

    /**
     * The highest level whose earnings, completed jobs and rating the pro reaches; INITIATE (1) once founded.
     *
     * @return 1|2|3|4|5|6|7|8|9|10
     */
    private function calculateRankLevel(float $earnings, int $jobs, float $rating): int
    {
        foreach (self::LEVELS as [$level, $earned, $done, $rated]) {
            if ($earnings >= $earned && $jobs >= $done && $rating >= $rated) {
                return $level;
            }
        }

        return 1;
    }
}
