<?php

declare(strict_types=1);

namespace App\Actions\Entitlements;

use App\Enums\Entitlements\EntitlementSource;
use App\Jobs\Store\NotifyCapabilitiesChangedJob;
use App\Models\Entitlement;
use App\Models\User;
use App\Support\Typed;
use DateTimeInterface;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of entitlements. A row is keyed by its source, the source's reference and the feature, so a
 * repeated event rewrites the same row; a source revokes only its own rows. Every write moves the subject's
 * capabilities version and the columns 1.4.x apps still read.
 */
final readonly class EntitlementWriter
{
    public function __construct(private LegacyMirror $mirror) {}

    /** @param array<string, mixed>|null $metadata */
    public function grant(Model $subject, string $feature, EntitlementSource $source, string $sourceRef, ?DateTimeInterface $endsAt, ?DateTimeInterface $startsAt = null, ?int $grantedBy = null, ?array $metadata = null): Entitlement
    {
        $row = DB::transaction(static fn (): Entitlement => Entitlement::query()->updateOrCreate(
            ['source' => $source, 'source_ref' => $sourceRef, 'feature' => $feature],
            [
                'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(),
                'starts_at' => $startsAt ?? now(), 'ends_at' => $endsAt, 'revoked_at' => null,
                'granted_by_user_id' => $grantedBy, 'metadata' => $metadata,
            ],
        ));
        $this->changed($subject);

        return $row;
    }

    /** A row written once and never renewed, such as the trial: false when it already exists, current or not. */
    public function grantOnce(Model $subject, string $feature, EntitlementSource $source, string $sourceRef, ?DateTimeInterface $endsAt): bool
    {
        $made = DB::table('entitlements')->insertOrIgnore([
            'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(), 'feature' => $feature,
            'source' => $source->value, 'source_ref' => $sourceRef, 'starts_at' => now(), 'ends_at' => $endsAt,
            'created_at' => now(), 'updated_at' => now(),
        ]) === 1;
        if ($made) {
            $this->changed($subject);
        }

        return $made;
    }

    /** Ends the source's current rows under the reference, all of them or one feature's; how many it ended. */
    public function revoke(Model $subject, EntitlementSource $source, string $sourceRef, ?string $feature = null): int
    {
        $ended = Entitlement::query()->heldBy($subject)->where('source', $source)->where('source_ref', $sourceRef)
            ->when($feature !== null, static fn (QueryBuilder $q): QueryBuilder => $q->where('feature', $feature))
            ->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
        if ($ended > 0) {
            $this->changed($subject);
        }

        return $ended;
    }

    private function changed(Model $subject): void
    {
        if ($subject instanceof User) {
            User::query()->whereKey($subject->getKey())->increment('capabilities_version');
            $this->mirror->sync($subject);
            dispatch(new NotifyCapabilitiesChangedJob(Typed::int($subject->getKey())))->afterCommit();
        }
    }
}
