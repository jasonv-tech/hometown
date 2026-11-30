<?php

declare(strict_types=1);

namespace App\Services\Platform;

/**
 * Hometown-Signature: t=<unix seconds>,v1=<hex HMAC-SHA256 of "t.body"> with one v1 per secret in force.
 * The receiver's four-step check is in the webhooks guide, whose samples WebhookGuideSnippetsVerifyTest
 * runs against these signatures.
 */
final class WebhookSigner
{
    public const string HEADER = 'Hometown-Signature';

    /** @param list<string> $secrets the current secret first */
    public function header(string $body, array $secrets, int $timestamp): string
    {
        $parts = ['t='.$timestamp];
        foreach ($secrets as $secret) {
            $parts[] = 'v1='.$this->sign($secret, $timestamp, $body);
        }

        return implode(',', $parts);
    }

    public function sign(string $secret, int $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    /** A new endpoint secret: hwsec_ and 48 hex characters (192 bits). */
    public function newSecret(): string
    {
        return 'hwsec_'.bin2hex(random_bytes(24));
    }
}
