<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class UserRank extends Model
{
    use BelongsToUser;

    /**
     * Rank progression system from PDF
     */
    public const array RANKS = [
        1 => [
            'name' => 'INITIATE',
            'requirement' => 'Founding complete',
            'homie_quote' => "Let's see what you've got.",
        ],
        2 => [
            'name' => 'OPERATOR',
            'requirement' => '$1,000 earned',
            'earnings' => 1000,
            'homie_quote' => "Now we're in business.",
        ],
        3 => [
            'name' => 'ESTABLISHED',
            'requirement' => '$5,000 earned',
            'earnings' => 5000,
            'homie_quote' => "You're not a fluke anymore.",
        ],
        4 => [
            'name' => 'PROVEN',
            'requirement' => '$10,000 earned',
            'earnings' => 10000,
            'homie_quote' => 'Five figures. Real money.',
        ],
        5 => [
            'name' => 'PROFESSIONAL',
            'requirement' => '$25,000 + 50 jobs',
            'earnings' => 25000,
            'jobs' => 50,
            'homie_quote' => 'This is your career now.',
        ],
        6 => [
            'name' => 'EXPERT',
            'requirement' => '$50,000 + 100 jobs',
            'earnings' => 50000,
            'jobs' => 100,
            'homie_quote' => "You're top 10% in your area.",
        ],
        7 => [
            'name' => 'VETERAN',
            'requirement' => '$100,000 + 4.8 rating',
            'earnings' => 100000,
            'rating' => 4.8,
            'homie_quote' => 'Six figures from your skills.',
        ],
        8 => [
            'name' => 'ELITE',
            'requirement' => '$250,000 + 200 jobs',
            'earnings' => 250000,
            'jobs' => 200,
            'homie_quote' => "Most businesses don't make it this far.",
        ],
        9 => [
            'name' => 'MASTER',
            'requirement' => '$500,000 total',
            'earnings' => 500000,
            'homie_quote' => 'Half a million. You built an empire.',
        ],
        10 => [
            'name' => 'SOVEREIGN',
            'requirement' => '$1,000,000 total',
            'earnings' => 1000000,
            'homie_quote' => 'Millionaire. From a skill and me. We did it.',
        ],
    ];

    protected $fillable = [
        'user_id',
        'rank',
        'rank_level',
        'total_earnings',
        'jobs_completed',
        'average_rating',
        'rank_achieved_at',
        'homie_message',
    ];

    /**
     * Check if user qualifies for next rank
     */
    /** @return array<string, mixed>|null */
    public function checkForRankUp(): ?array
    {
        $nextLevel = $this->rank_level + 1;

        if ($nextLevel > 10) {
            // Already SOVEREIGN
            return null;
        }

        $nextRank = self::RANKS[$nextLevel] ?? null;
        if ($nextRank === null) {
            return null;
        }

        return $this->qualifiesFor($nextRank);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'total_earnings' => 'decimal:2',
            'average_rating' => 'decimal:2',
            'rank_achieved_at' => 'datetime',
        ];
    }

    /**
     * The next rank when every one of its bars is met.
     *
     * @param  array<string, mixed>  $nextRank
     * @return array<string, mixed>|null
     */
    private function qualifiesFor(array $nextRank): ?array
    {
        $qualified = true;

        if (isset($nextRank['earnings']) && $this->total_earnings < $nextRank['earnings']) {
            $qualified = false;
        }

        if (isset($nextRank['jobs']) && $this->jobs_completed < $nextRank['jobs']) {
            $qualified = false;
        }

        if (isset($nextRank['rating']) && ($this->average_rating === null || $this->average_rating < $nextRank['rating'])) {
            $qualified = false;
        }

        return $qualified ? $nextRank : null;
    }
}
