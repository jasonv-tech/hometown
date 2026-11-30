<?php

declare(strict_types=1);

namespace App\Actions\Referrals;

use App\Models\JobReferral;
use App\Support\Typed;

final class PassJobAction
{
    /** @param  array<string, mixed>  $payload */
    public function execute(array $payload): JobReferral
    {

        return JobReferral::create([
            'appointment_id' => $payload['appointment_id'] ?? null,
            'from_user_id' => Typed::int($payload['from_user_id'] ?? null),
            'to_user_id' => $payload['to_user_id'] ?? null,
            'status' => JobReferral::STATUS_OPEN,
            'reason' => $payload['reason'] ?? null,
            'commission_bps' => Typed::int($payload['commission_bps'] ?? 0),
            'expires_at' => now()->addHours(Typed::int($payload['expires_in_hours'] ?? 72)),
        ]);
    }
}
