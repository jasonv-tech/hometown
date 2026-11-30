<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Platform\WebhookSigner;
use PHPUnit\Framework\TestCase;
use Tests\Support\SignatureCheck;

/** The signature is HMAC-SHA256 over "t.body", one v1 per secret; verifying needs one match and a t within the tolerance. */
final class WebhookSignerTest extends TestCase
{
    private const string SECRET = 'hwsec_000102030405060708090a0b0c0d0e0f1011121314151617';

    private const string BODY = '{"id":"evt_1","object":"event","type":"webhook.test"}';

    public function test_a_known_vector(): void
    {
        $signer = new WebhookSigner;

        $this->assertSame(hash_hmac('sha256', '1760000000.'.self::BODY, self::SECRET), $signer->sign(self::SECRET, 1760000000, self::BODY));
        $this->assertSame('t=1760000000,v1='.$signer->sign(self::SECRET, 1760000000, self::BODY), $signer->header(self::BODY, [self::SECRET], 1760000000));
        $this->assertSame('t=1760000000', $signer->header(self::BODY, [], 1760000000));
    }

    public function test_one_v1_per_secret_in_order(): void
    {
        $signer = new WebhookSigner;
        $header = $signer->header(self::BODY, [self::SECRET, 'hwsec_old'], 1760000000);

        $this->assertSame('t=1760000000,v1='.$signer->sign(self::SECRET, 1760000000, self::BODY).',v1='.$signer->sign('hwsec_old', 1760000000, self::BODY), $header);
        $this->assertTrue(SignatureCheck::verify(self::BODY, $header, 'hwsec_old', 1760000000));
    }

    public function test_the_tolerance_is_inclusive_on_both_sides(): void
    {
        $signer = new WebhookSigner;
        $header = $signer->header(self::BODY, [self::SECRET], 1760000000);

        $this->assertTrue(SignatureCheck::verify(self::BODY, $header, self::SECRET, 1760000300));
        $this->assertTrue(SignatureCheck::verify(self::BODY, $header, self::SECRET, 1759999700));
        $this->assertFalse(SignatureCheck::verify(self::BODY, $header, self::SECRET, 1760000301));
        $this->assertFalse(SignatureCheck::verify(self::BODY, $header, self::SECRET, 1759999699));
        $this->assertTrue(SignatureCheck::verify(self::BODY, $header, self::SECRET, 1760000010, tolerance: 10));
        $this->assertFalse(SignatureCheck::verify(self::BODY, $header, self::SECRET, 1760000011, tolerance: 10));
    }

    public function test_malformed_headers_fail(): void
    {
        $signer = new WebhookSigner;
        $v1 = $signer->sign(self::SECRET, 1760000000, self::BODY);

        foreach (["v1={$v1}", "t=,v1={$v1}", "t=abc,v1={$v1}", 't=1760000000', 't=1760000000,v1=', "t=1760000000,v0={$v1}", ''] as $header) {
            $this->assertFalse(SignatureCheck::verify(self::BODY, $header, self::SECRET, 1760000000), $header);
        }

        $this->assertTrue(SignatureCheck::verify(self::BODY, " t=1760000000 , v1={$v1} ", self::SECRET, 1760000000), 'spaces around parts are allowed');
        $this->assertTrue(SignatureCheck::verify(self::BODY, "t=1760000000,v1=nope,v1={$v1}", self::SECRET, 1760000000), 'any one v1 may match');
    }

    public function test_a_new_secret_is_hwsec_and_192_random_bits(): void
    {
        $signer = new WebhookSigner;
        $a = $signer->newSecret();

        $this->assertMatchesRegularExpression('/^hwsec_[0-9a-f]{48}$/', $a);
        $this->assertNotSame($a, $signer->newSecret());
    }
}
