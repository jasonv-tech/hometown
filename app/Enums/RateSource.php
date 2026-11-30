<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where the hourly rate of a quote came from (`Quote::$rateSource`), in the order the engine looks: the pro's rate for
 * this skill, the pro's shop rate, the trade's typical rate, or the band's floor when a guard moved the rate. More in
 * docs/internal/audit/RateSource.md.
 */
enum RateSource: string
{
    case Skill = 'skill';
    case Company = 'company';
    case Typical = 'typical';
    case Band = 'band';
    case General = 'general';
    case Tenant = 'tenant';
    case Override = 'override';

    /** A rate somebody set on purpose: kept as it is, with only the typo guards around it. */
    public function isOwnRate(): bool
    {
        return in_array($this, [self::Skill, self::Company, self::Tenant, self::Override], true);
    }
}
