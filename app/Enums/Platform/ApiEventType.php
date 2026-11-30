<?php

declare(strict_types=1);

namespace App\Enums\Platform;

/** What an event reports. Each one is sent to the endpoints subscribed to it, signed. */
enum ApiEventType: string
{
    case EstimateCompleted = 'estimate.completed';
    case EstimateFailed = 'estimate.failed';
    case CreditsLow = 'credits.low';
    case CreditsExhausted = 'credits.exhausted';
    case InvoicePaid = 'invoice.paid';
    case InvoicePaymentFailed = 'invoice.payment_failed';
    case ApiKeyRotated = 'api_key.rotated';
    case ApiKeyExpiring = 'api_key.expiring';
    case ApiKeySuspiciousActivity = 'api_key.suspicious_activity';
    case WebhookTest = 'webhook.test';
    case AppUninstalled = 'app.uninstalled';

    /**
     * The types an endpoint can subscribe to today. The invoice events stay out until billing sends them.
     *
     * @return list<string>
     */
    public static function subscribable(): array
    {
        $later = [self::InvoicePaid, self::InvoicePaymentFailed, self::WebhookTest];

        return array_values(array_map(static fn (self $type): string => $type->value, array_filter(self::cases(), static fn (self $type): bool => ! in_array($type, $later, true))));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
