<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Webhooks;

use App\Services\Platform\WebhookSigner;
use PHPUnit\Framework\TestCase;

/** The three SDKs verify sdks/fixtures/webhook-signature.json; this keeps it what the server signs. */
final class WebhookSignatureVectorTest extends TestCase
{
    public function test_the_server_still_signs_the_vector_the_sdks_verify(): void
    {
        $file = file_get_contents(dirname(__DIR__, 4).'/sdks/fixtures/webhook-signature.json');
        $vector = json_decode($file === false ? '' : $file, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($vector);
        $this->assertIsString($payload = $vector['payload'] ?? null);
        $this->assertIsInt($timestamp = $vector['timestamp'] ?? null);
        $this->assertIsString($secret = $vector['secret'] ?? null);
        $this->assertIsString($previous = $vector['previous_secret'] ?? null);

        $this->assertSame($vector['header'] ?? null, new WebhookSigner()->header($payload, [$secret, $previous], $timestamp));
    }
}
