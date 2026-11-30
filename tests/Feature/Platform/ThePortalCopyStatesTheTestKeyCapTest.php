<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use Tests\TestCase;

/** The portal tells owners how many estimates their test keys make a day; the number in its words is the one the API enforces. */
final class ThePortalCopyStatesTheTestKeyCapTest extends TestCase
{
    public function test_every_sentence_about_the_daily_test_cap_names_the_configured_cap(): void
    {
        $cap = (string) config()->integer('platform.limits.sandbox_daily_cap');
        foreach (['en', 'es'] as $language) {
            $copy = json_decode((string) file_get_contents(resource_path("js/portal/copy/developer.{$language}.json")), true, flags: JSON_THROW_ON_ERROR);
            $this->assertIsArray($copy);
            foreach (['quickstart.body', 'keys.subtitle', 'keys.empty.body', 'keys.create.body'] as $key) {
                $this->assertIsString($copy[$key] ?? null, $key);
                $this->assertStringContainsString($cap, $copy[$key], "{$language} {$key}");
            }
        }
    }
}
