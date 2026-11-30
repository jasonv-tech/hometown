<?php

declare(strict_types=1);

namespace App\Actions\Portal;

use App\Models\Company;
use App\Models\Review;
use App\Models\User;

final readonly class ListRecentReviewsAction
{
    /** @return list<array{id: int, rating: int, comment: string|null, user: array{first_name: string|null, last_name: string|null}}> */
    public function execute(Company $company): array
    {
        $reviews = Review::query()->ofCompany($company->id)->latest()->limit(3)->get(['id', 'stars', 'comment', 'user_id']);
        $people = User::query()->whereIn('id', $reviews->pluck('user_id')->filter()->all())->get(['id', 'first_name', 'last_name'])->keyBy('id');
        $shown = [];
        foreach ($reviews as $review) {
            $person = $people->get(is_numeric($review->user_id) ? (int) $review->user_id : 0);
            $shown[] = [
                'id' => $review->id,
                'rating' => is_numeric($review->stars) ? (int) $review->stars : 0,
                'comment' => is_string($review->comment) ? $review->comment : null,
                'user' => $this->reviewer($person instanceof User ? $person : null),
            ];
        }

        return $shown;
    }

    /** @return array{first_name: string|null, last_name: string|null} first name and an initial, as on the public page */
    private function reviewer(?User $person): array
    {
        $first = $person?->first_name;
        $last = $person?->last_name;

        return [
            'first_name' => is_string($first) ? $first : null,
            'last_name' => is_string($last) && $last !== '' ? mb_substr($last, 0, 1) : null,
        ];
    }
}
