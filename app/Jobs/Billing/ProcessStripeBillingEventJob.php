<?php

declare(strict_types=1);

namespace App\Jobs\Billing;

use App\Actions\Billing\HandleStripeBillingEventAction;
use App\Actions\Billing\ProcessStripeEventOnceAction;
use App\Actions\Ops\AlertOpsAction;
use App\Mail\Ops\OpsAlertMail;
use App\Models\StripeEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** Acts on one Billing event, once: its row in stripe_events is the record that it happened. */
final class ProcessStripeBillingEventJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** After this many failed attempts billing:retry-events stops queueing the event and the team is told. */
    public const int GIVE_UP_AFTER = 10;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public int $uniqueFor = 3600;

    public function __construct(public readonly string $eventId)
    {
        $this->onQueue('billing');
    }

    public function uniqueId(): string
    {
        return $this->eventId;
    }

    public function handle(ProcessStripeEventOnceAction $processOnce, HandleStripeBillingEventAction $handleEvent): void
    {
        $processOnce->execute($this->eventId, 'billing', $handleEvent->execute(...));
    }

    public function failed(Throwable $throwable): void
    {
        $event = StripeEvent::of('billing', $this->eventId)->first();
        if ($event === null || $event->attempts < self::GIVE_UP_AFTER) {
            return;
        }

        resolve(AlertOpsAction::class)->execute('[billing] a Stripe event could not be processed', ['event_id' => $this->eventId, 'error' => $throwable->getMessage()], new OpsAlertMail(
            "Stripe event {$this->eventId} was not processed",
            ["The {$event->type} event failed ".self::GIVE_UP_AFTER.' times and is no longer retried: '.$throwable->getMessage(), 'Fix the cause, then run billing:retry-events --event='.$this->eventId.'.'],
        ));
    }
}
