<?php

declare(strict_types=1);

namespace App\Enums\Entitlements;

/** Where a right came from; each source writes and revokes only its own rows. */
enum EntitlementSource: string
{
    case Iap = 'iap';
    case Stripe = 'stripe';
    case Admin = 'admin';
    case Promo = 'promo';
    case Referral = 'referral';
    case Giveaway = 'giveaway';
    case Trial = 'trial';
    case Bundle = 'bundle';
    /** The team switched the feature off for this account: the resolver takes it out whatever else grants it. */
    case AdminOff = 'admin_off';
}
