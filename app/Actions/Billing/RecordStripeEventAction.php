<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\StripeEvent;
use Illuminate\Support\Facades\DB;

/**
 * Every Stripe event, by the webhook that received it and the id Stripe gave it, is written before anything acts
 * on it: a delivery Stripe repeats is acted on once, and an event never handled is never lost.
 */
final readonly class RecordStripeEventAction
{
    /** True while the event is not processed, whether new, failed or never queued. */
    public function execute(string $id, string $type, string $source): bool
    {
        DB::table('stripe_events')->insertOrIgnore([
            'id' => $id,
            'type' => mb_substr($type, 0, 80),
            'source' => $source,
            'received_at' => now(),
        ]);

        return StripeEvent::of($source, $id)->whereNull('processed_at')->exists();
    }
}
