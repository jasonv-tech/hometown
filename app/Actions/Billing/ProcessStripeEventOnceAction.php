<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Models\StripeEvent;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Acts on a recorded Stripe event once, under a lock on its row, and marks it processed. A handler that throws
 * leaves the event unprocessed with its error, and counts the attempt.
 */
final readonly class ProcessStripeEventOnceAction
{
    /**
     * False when the event is unknown or was already processed.
     *
     * @param  callable(StripeEvent): void  $handle
     */
    public function execute(string $id, string $source, callable $handle): bool
    {
        try {
            return DB::transaction(static function () use ($id, $source, $handle): bool {
                $event = StripeEvent::of($source, $id)->lockForUpdate()->first();
                if ($event === null || $event->processed_at !== null) {
                    return false;
                }

                $handle($event);
                StripeEvent::of($source, $id)->update(['processed_at' => now(), 'error' => null]);

                return true;
            });
        } catch (Throwable $throwable) {
            StripeEvent::of($source, $id)->increment('attempts', 1, ['error' => mb_substr($throwable->getMessage(), 0, 1000)]);

            throw $throwable;
        }
    }
}
