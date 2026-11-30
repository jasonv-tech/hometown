<?php

declare(strict_types=1);

namespace App\Enums\Store;

/**
 * What a plugin costs: nothing, a monthly subscription, a one-time purchase (with its AI as an optional monthly charge
 * on top), or nothing more than the plan that already includes it.
 */
enum PluginPricingModel: string
{
    case Free = 'free';
    case Monthly = 'monthly';
    case OneTime = 'one_time';
    case Included = 'included';

    /** Turning it on needs a right bought first. */
    public function isSold(): bool
    {
        return $this === self::Monthly || $this === self::OneTime;
    }
}
