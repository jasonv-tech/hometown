<?php

declare(strict_types=1);

namespace App\Actions\Credits;

use App\Models\Platform\BillingCustomer;
use App\Models\Platform\CreditLot;
use App\Models\User;
use App\Support\Typed;
use DateTimeInterface;

/** A pro's credits as the app shows them: the balance and each lot still holding some. */
final readonly class ReadContractorCreditsAction
{
    /** @return array{balance: int, next_expiry: string|null, lots: list<array{kind: string, remaining: int, expires_at: string|null}>} */
    public function execute(User $user): array
    {
        $lots = BillingCustomer::forUser($user)->lots()->usable('live')->get();
        $next = $lots->whereNotNull('expires_at')->min('expires_at');

        return [
            'balance' => Typed::int($lots->sum('credits_remaining')),
            'next_expiry' => $next instanceof DateTimeInterface ? $next->format(DATE_ATOM) : null,
            'lots' => array_values($lots->map(static fn (CreditLot $lot): array => ['kind' => $lot->source === 'iap' ? 'iap' : $lot->kind, 'remaining' => $lot->credits_remaining, 'expires_at' => $lot->expires_at?->toIso8601String()])->all()),
        ];
    }
}
