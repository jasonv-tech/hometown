<?php

declare(strict_types=1);

namespace App\Actions\Entitlements;

use App\Enums\Entitlements\EntitlementSource;
use App\Models\Entitlement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The plan the team gives a pro from the panel, on top of whatever the pro pays for in the stores or with Stripe:
 * Free gives nothing more, Pro the productivity bundle, Workforce both. It has no end date; changing it replaces it.
 */
final readonly class AdminPlan
{
    /** The plans the panel offers, by the bundle each one grants. */
    public const array BUNDLES = ['free' => null, 'pro' => 'bundle.productivity', 'workforce' => 'bundle.workforce'];

    public function __construct(private EntitlementWriter $writer) {}

    public function set(User $pro, string $plan, User $admin): void
    {
        if (! array_key_exists($plan, self::BUNDLES)) {
            throw new InvalidArgumentException("There is no {$plan} plan.");
        }

        $ref = self::ref($pro);
        $bundle = self::BUNDLES[$plan];
        DB::transaction(function () use ($pro, $admin, $ref, $bundle): void {
            // Two quick clicks or two admins at once take turns on the account, so the last click is what stays.
            User::query()->whereKey($pro->id)->lockForUpdate()->first();
            $this->writer->revoke($pro, EntitlementSource::Admin, $ref);
            if ($bundle !== null) {
                $this->writer->grant($pro, $bundle, EntitlementSource::Admin, $ref, endsAt: null, grantedBy: $admin->id);
            }
        });
    }

    /** The plan the team gave, read back from its row: free when it gave none. */
    public static function of(User $pro): string
    {
        $bundle = Entitlement::query()->heldBy($pro)->current()
            ->where('source', EntitlementSource::Admin)->where('source_ref', self::ref($pro))->value('feature');

        $plan = array_search($bundle, self::BUNDLES, true);

        return is_string($plan) ? $plan : 'free';
    }

    private static function ref(User $pro): string
    {
        return 'admin:plan:'.$pro->id;
    }
}
