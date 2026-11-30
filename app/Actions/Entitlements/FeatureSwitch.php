<?php

declare(strict_types=1);

namespace App\Actions\Entitlements;

use App\Enums\Entitlements\EntitlementSource;
use App\Models\Entitlement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The team's switch on one feature or panel of a pro's account: on whatever the plan says, off whatever the plan
 * says, or back to what the plan says. An account has one row of each kind per feature at most, so flipping it twice
 * is the same as once.
 */
final readonly class FeatureSwitch
{
    public const string ON = 'on';

    public const string OFF = 'off';

    public const string PLAN = 'plan';

    private const string REF = 'admin:feature:';

    public function __construct(private EntitlementWriter $writer) {}

    /** Whether a row is one of these switches rather than something the plan grants. */
    public static function isSwitch(Entitlement $row): bool
    {
        return str_starts_with($row->source_ref, self::REF);
    }

    public function set(User $pro, string $feature, string $state, User $admin): void
    {
        if (! in_array($state, [self::ON, self::OFF, self::PLAN], true)) {
            throw new InvalidArgumentException("A feature is switched on, off or back to the plan, not {$state}.");
        }

        // The ref names the account: the row's key (source, ref, feature) is unique across every account.
        $ref = self::REF.$pro->id;
        DB::transaction(function () use ($pro, $feature, $state, $admin, $ref): void {
            // Two quick clicks or two admins at once take turns on the account, so the last click is what stays.
            User::query()->whereKey($pro->id)->lockForUpdate()->first();
            $this->writer->revoke($pro, $state === self::ON ? EntitlementSource::AdminOff : EntitlementSource::Admin, $ref, $feature);
            if ($state === self::PLAN) {
                $this->writer->revoke($pro, EntitlementSource::AdminOff, $ref, $feature);

                return;
            }

            $source = $state === self::ON ? EntitlementSource::Admin : EntitlementSource::AdminOff;
            $this->writer->grant($pro, $feature, $source, $ref, endsAt: null, grantedBy: $admin->id);
        });
    }
}
