<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\Billing\RecordStripeEventAction;
use App\Http\Controllers\Controller;
use App\Jobs\Billing\ProcessStripeBillingEventJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * The Billing account's own webhook (snapshot events), apart from Connect's and with its own
 * secret. It records the event and queues it; the work happens on the billing queue.
 */
final class StripeBillingWebhookController extends Controller
{
    public function __construct(private readonly RecordStripeEventAction $recordEvent) {}

    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('stripe.billing.webhook_secret', '');
        if ($secret === '') {
            return response()->json(['error' => 'Billing webhook is not configured'], 503);
        }

        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature', ''), $secret);
        } catch (SignatureVerificationException|UnexpectedValueException) {
            Log::channel('webhooks')->warning('Stripe Billing webhook refused: bad signature or payload');

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        if (! $this->recordEvent->execute($event->id, (string) $event->type, 'billing')) {
            return response()->json(['received' => true, 'duplicate' => true]);
        }

        dispatch(new ProcessStripeBillingEventJob($event->id));

        return response()->json(['received' => true]);
    }
}
