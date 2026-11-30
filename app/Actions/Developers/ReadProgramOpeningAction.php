<?php

declare(strict_types=1);

namespace App\Actions\Developers;

use Illuminate\Support\Facades\DB;

/**
 * Whether anyone may open a developer account, or only the people Hometown invited (ADR-E2-10): three API
 * accounts paying in the last 90 days and 200 active pros, or the owner's written decision (DEVELOPERS_OPEN).
 */
final readonly class ReadProgramOpeningAction
{
    public function execute(): bool
    {
        if ((bool) config('platform.developers.open', false)) {
            return true;
        }

        $paying = DB::table('billing_customers as bc')->join('credit_lots as cl', 'cl.billing_customer_id', '=', 'bc.id')
            ->where('bc.owner_type', 'api_tenant')->where('cl.environment', 'live')->where('cl.kind', 'paid')->where('cl.source', 'stripe')
            ->where('cl.created_at', '>=', now()->subDays(90))->distinct()->count('bc.owner_id');
        $active = DB::table('users as u')->join('device_tokens as d', 'd.user_id', '=', 'u.id')
            ->where('u.is_contractor', true)->where('u.is_active', true)->where('u.contractor_account_status', 'active')
            ->where('d.last_seen_at', '>=', now()->subDays(30))->distinct()->count('u.id');

        return $paying >= config()->integer('platform.developers.open_after.paying_tenants') && $active >= config()->integer('platform.developers.open_after.active_contractors');
    }
}
