<?php

declare(strict_types=1);

namespace App\Actions\Entitlements;

use App\Models\Entitlement;
use App\Models\User;
use App\Support\Offer;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;

/**
 * What each pro keeps the day the giveaway ends: the rows that still run then, paid or given. A pro with
 * none keeps only the free features.
 *
 * @phpstan-type Fate array{id: int, name: string, email: string, keeps: 'workforce'|'pro'|'free', source: string|null, until: string|null}
 */
final readonly class ListWhoLosesAccessAction
{
    /** @return list<Fate> every pro, the ones who lose the most first */
    public function execute(): array
    {
        $cutover = Offer::freeUntil() ?? now();
        $fates = [];
        User::query()->where('is_contractor', true)->where('offer_exempt', false)->orderBy('id')
            ->each(function (User $user) use ($cutover, &$fates): void {
                $fates[] = $this->fateOf($user, $cutover);
            });

        $rank = ['free' => 0, 'pro' => 1, 'workforce' => 2];
        usort($fates, static fn (array $a, array $b): int => [$rank[$a['keeps']], $a['id']] <=> [$rank[$b['keeps']], $b['id']]);

        return $fates;
    }

    /** @return Fate */
    private function fateOf(User $user, CarbonInterface $cutover): array
    {
        $rows = Entitlement::query()->heldBy($user)->whereNull('revoked_at')->whereIn('feature', ['bundle.workforce', 'bundle.productivity'])
            ->where(static fn (QueryBuilder $q): QueryBuilder => $q->whereNull('ends_at')->orWhere('ends_at', '>', $cutover))->get(['feature', 'source', 'ends_at']);
        $best = $rows->firstWhere('feature', 'bundle.workforce') ?? $rows->firstWhere('feature', 'bundle.productivity');
        $keeps = match ($best?->feature) {
            'bundle.workforce' => 'workforce',
            'bundle.productivity' => 'pro',
            default => 'free',
        };

        return [
            'id' => $user->id,
            'name' => trim($user->first_name.' '.$user->last_name),
            'email' => (string) $user->email,
            'keeps' => $keeps,
            'source' => $best?->source->value,
            'until' => $best?->ends_at?->toDateString(),
        ];
    }
}
