<?php

declare(strict_types=1);

namespace App\Enums;

enum CustomerLifecycleStage: string
{
    case Lead = 'lead';
    case Active = 'active';
    case Customer = 'customer';
    case Dormant = 'dormant';
    case Churned = 'churned';

    public function label(): string
    {
        return match ($this) {
            // A customer record is not a lead from the Leads page: this one simply has not booked yet.
            self::Lead => 'Not booked yet',
            self::Active => 'Job booked',
            self::Customer => 'Past customer',
            self::Dormant => 'Gone quiet',
            self::Churned => 'Lost',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Lead => 'blue',
            self::Active => 'green',
            self::Customer => 'emerald',
            self::Dormant => 'amber',
            self::Churned => 'red',
        };
    }
}
