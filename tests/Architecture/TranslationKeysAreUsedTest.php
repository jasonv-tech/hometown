<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\Artisan;
use Override;
use Tests\TestCase;

/** Every translation key in lang/ is used somewhere in the code, in each language. */
final class TranslationKeysAreUsedTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->mockConsoleOutput = false;
    }

    public function test_no_translation_key_is_dead(): void
    {
        foreach (['en', 'es'] as $locale) {
            Artisan::call('translator:dead', ['locale' => $locale]);
            $output = Artisan::output();

            $this->assertMatchesRegularExpression('/\b0 dead translations keys detected/', $output, "Dead translation keys in {$locale}:\n{$output}");
        }
    }
}
