<?php

declare(strict_types=1);

namespace App\Actions\Promotions;

use App\Actions\Credits\GrantContractorCreditsAction;
use App\Actions\Entitlements\EntitlementWriter;
use App\Enums\Entitlements\EntitlementSource;
use App\Models\PromoCode;
use App\Models\PromoCodeRedemption;
use App\Models\User;
use App\Support\Typed;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class RedeemPromoCodeAction
{
    public function __construct(private EntitlementWriter $rights) {}

    /**
     * @return array{granted_days: int, free_until: CarbonInterface}
     */
    public function execute(User $user, string $rawCode): array
    {
        $code = $this->findRedeemable($rawCode);

        return DB::transaction(function () use ($user, $code): array {
            $alreadyRedeemed = PromoCodeRedemption::where('promo_code_id', $code->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->exists();
            if ($alreadyRedeemed) {
                throw ValidationException::withMessages([
                    'code' => 'You have already redeemed this code.',
                ]);
            }

            // Stack the days onto whatever is later: now, or an existing future
            // grant (e.g. the seed free month). Never shorten an active grant.
            $base = (($user->app_tier2_free_until !== null) && $user->app_tier2_free_until->isFuture())
                ? $user->app_tier2_free_until->copy()
                : now();
            $starts = $base->copy();
            $freeUntil = $base->addDays($code->free_days);

            $referredBy = self::referredBy($code, $user);
            $user->forceFill(['app_tier2_free_until' => $freeUntil, ...($referredBy !== null ? ['referred_by' => $referredBy] : [])])->save();

            $redemption = PromoCodeRedemption::create([
                'promo_code_id' => $code->id,
                'user_id' => $user->id,
                'free_days' => $code->free_days,
                'granted_until' => $freeUntil,
            ]);
            if ($code->benefit_kind === 'credits' && $code->benefit_credits > 0) {
                resolve(GrantContractorCreditsAction::class)->execute($user, (int) $code->benefit_credits, 'promotional', 'promo', 'promo:'.$redemption->id, now()->addYear());
            } else {
                $this->rights->grant($user, 'bundle.workforce', EntitlementSource::Promo, 'promo:'.$redemption->id, $freeUntil, $starts);
            }

            return ['granted_days' => Typed::int($code->free_days), 'free_until' => $freeUntil];
        });
    }

    private function findRedeemable(string $rawCode): PromoCode
    {
        $normalized = strtoupper(trim($rawCode));
        $code = PromoCode::whereRaw('UPPER(code) = ?', [$normalized])->first();

        if ($code === null || ! $code->isRedeemable()) {
            throw ValidationException::withMessages([
                'code' => 'That promo code is not valid.',
            ]);
        }

        return $code;
    }

    /** A referral code also records who referred this user, unless they were referred already or it is their own. */
    private static function referredBy(PromoCode $code, User $user): ?int
    {
        $owner = Typed::id($code->owner_user_id);

        return $code->is_referral && $owner !== null && $user->referred_by === null && $owner !== $user->id ? $owner : null;
    }
}
