<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Override;
use Tests\Concerns\KeepsTelnyxOffline;
use Tests\Concerns\ReadsLikeTheModel;
use Tests\Support\TypedValues;

abstract class TestCase extends BaseTestCase
{
    use KeepsTelnyxOffline;
    use ReadsLikeTheModel;
    use TypedValues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // A fake whose pattern misses would otherwise reach the real provider
        // with the key in .env, and the test would pass while spending money.
        Http::preventStrayRequests();
        $this->keepTelnyxOffline();
        $this->answerTheReadingAndTheReview();
    }

    /** A rendered email as it reads: the spans that keep a phone, a time or a day on one line (EmailText) left out. */
    protected function asRead(string $html): string
    {
        return (string) preg_replace('/<span style="white-space:nowrap">(.*?)<\/span>/', '$1', $html);
    }
}
