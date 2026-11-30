<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Contracts\Services\EmailProviderContract;
use App\Http\Controllers\Controller;
use App\Support\ResendSignature;
use App\Support\Typed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Resend's delivery events. A complaint unsubscribes the customer, so the sender is checked: the Svix signature, with
 * the endpoint's secret, and nothing is accepted until that secret is configured. More in
 * docs/internal/audit/EmailWebhookController.md.
 */
class EmailWebhookController extends Controller
{
    public function __construct(
        private readonly EmailProviderContract $email,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $secret = (string) config('services.resend.webhook_secret', '');
        if ($secret === '') {
            Log::error('[EmailWebhook] RESEND_WEBHOOK_SECRET not configured; rejecting.');

            return response()->json(['error' => 'webhook not configured'], 503);
        }

        $verified = ResendSignature::verify(
            (string) $request->header('svix-id'),
            (string) $request->header('svix-timestamp'),
            (string) $request->header('svix-signature'),
            $request->getContent(),
            $secret,
        );
        if (! $verified) {
            Log::warning('[EmailWebhook] Invalid or stale signature, rejected.');

            return response()->json(['error' => 'invalid signature'], 401);
        }

        $this->email->handleWebhook(Typed::keyed($request->all()));

        return response()->json(['received' => true]);
    }
}
