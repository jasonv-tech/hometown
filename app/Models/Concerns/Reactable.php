<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Social\Reaction;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Reactable
{
    /** @return MorphMany<Reaction, $this> */
    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    /** @return array<int> by kind */
    public function reactionCounts(): array
    {
        return $this->reactions()->toBase()
            ->selectRaw('kind, COUNT(*) as n')
            ->groupBy('kind')
            ->pluck('n', 'kind')
            ->map(Typed::int(...))
            ->all();
    }

    public function react(User $user, string $kind): Reaction
    {
        $reaction = Reaction::query()->firstOrCreate([
            'user_id' => $user->id,
            'reactable_type' => $this->getMorphClass(),
            'reactable_id' => $this->getKey(),
            'kind' => $kind,
        ]);

        if ($reaction->wasRecentlyCreated) {
            $this->increment('reactions_count');
        }

        return $reaction;
    }

    public function unreact(User $user, string $kind): bool
    {
        $deleted = Reaction::query()
            ->where('user_id', $user->id)
            ->where('reactable_type', $this->getMorphClass())
            ->where('reactable_id', $this->getKey())
            ->where('kind', $kind)
            ->delete();

        if ($deleted > 0 && Typed::int($this->reactions_count) > 0) {
            $this->decrement('reactions_count');
        }

        return $deleted > 0;
    }

    public function userReaction(User $user): ?string
    {
        return Typed::stringOrNull(Reaction::query()
            ->where('user_id', $user->id)
            ->where('reactable_type', $this->getMorphClass())
            ->where('reactable_id', $this->getKey())
            ->value('kind'));
    }
}
