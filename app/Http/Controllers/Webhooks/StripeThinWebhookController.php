<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\Billing\ProcessStripeEventOnceAction;
use App\Actions\Billing\RecordStripeEventAction;
use App\Actions\Ops\AlertOpsAction;
use App\Http\Controllers\Controller;
use App\Mail\Ops\StripeMeterAlertMail;
use App\Models\StripeEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException as StripeUnexpectedValue;
use Stripe\StripeClient;
use UnexpectedValueException;

/**
 * The thin-event destination: Stripe's reports about the meters. A meter Stripe could not count
 * reaches the team by mail and in the ops log; every other type is only recorded.
 */
final class StripeThinWebhookController extends Controller
{
    private const array ALERTS = ['v1.billing.meter.error_report_triggered', 'v1.billing.meter.no_meter_found'];

    public function __construct(
        private readonly RecordStripeEventAction $recordEvent,
        private readonly ProcessStripeEventOnceAction $processOnce,
        private readonly AlertOpsAction $alert,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('stripe.billing.thin_webhook_secret', '');
        if ($secret === '') {
            return response()->json(['error' => 'Thin webhook is not configured'], 503);
        }

        try {
            $notification = new StripeClient()
                ->parseEventNotification($request->getContent(), (string) $request->header('Stripe-Signature', ''), $secret);
        } catch (SignatureVerificationException|StripeUnexpectedValue|UnexpectedValueException) {
            Log::channel('webhooks')->warning('Stripe thin webhook refused: bad signature or payload');

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $id = (string) $notification->id;
        $type = (string) $notification->type;
        if (! $this->recordEvent->execute($id, $type, 'thin')) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        $this->processOnce->execute($id, 'thin', function (StripeEvent $event) use ($type): void {
            if (in_array($type, self::ALERTS, true)) {
                $this->alert->execute('[billing] Stripe could not count a meter event', ['event_id' => $event->id, 'type' => $type], new StripeMeterAlertMail($event->id, $type));
            }
        });

        return response()->json(['received' => true]);
    }
}
