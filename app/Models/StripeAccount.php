<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Override;

class StripeAccount extends AbstractModel
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'account_id', 'connect_type',
        'charges_enabled', 'payouts_enabled', 'details_submitted',
        'requirements',
        'onboarding_completed_at', 'last_synced_at', 'disconnected_at',
        'platform_fee_bps_override',
    ];

    public function isConnected(): bool
    {
        return $this->charges_enabled && is_null($this->disconnected_at);
    }

    public function effectiveFeeBps(): int
    {
        return $this->platform_fee_bps_override ?? (int) config('stripe.connect.platform_fee_bps', 0);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'charges_enabled' => 'boolean',
            'payouts_enabled' => 'boolean',
            'details_submitted' => 'boolean',
            'requirements' => 'array',
            'onboarding_completed_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'disconnected_at' => 'datetime',
            'platform_fee_bps_override' => 'integer',
        ];
    }
}
