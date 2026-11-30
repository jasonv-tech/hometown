<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use Tests\TestCase;

/** GET /v1 answers without a key: the current version, the documentation and the contract. */
final class TheApiRootSaysWhereTheDocsAreTest extends TestCase
{
    public function test_the_root_answers_without_a_key(): void
    {
        $this->getJson('https://'.config('platform.host').'/v1')->assertOk()->assertExactJson([
            'object' => 'api',
            'current_version' => config('platform.current_version'),
            'documentation' => 'https://developers.wfskills.com',
            'contract' => 'https://'.config('platform.host').'/openapi/v1.json',
        ]);
    }
}
