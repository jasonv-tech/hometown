<?php

declare(strict_types=1);

namespace Tests\Unit\Ops;

use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `.env.example` is committed, and whatever it holds reaches every clone, every CI runner and, from E6 on, the public
 * edition. On it held an OpenAI project key (`:90`), the DeepSeek key the local and production environments were using
 * (`:82`) and a fixed APP_KEY (`:3`). More in docs/internal/audit/EnvExampleHasNoSecretsTest.md.
 */
final class EnvExampleHasNoSecretsTest extends TestCase
{
    /** @return Iterator<string, array{string}> */
    public static function keyShapes(): Iterator
    {
        yield 'OpenAI or DeepSeek' => ['/sk-(proj-)?[A-Za-z0-9_-]{20,}/'];
        yield 'Google API' => ['/AIza[0-9A-Za-z_-]{35}/'];
        yield 'Stripe' => ['/(sk|rk)_(live|test)_[0-9A-Za-z]{10,}/'];
        yield 'Hometown platform' => ['/hw_(live|test)_[0-9A-Za-z]{20,}/'];
    }

    #[DataProvider('keyShapes')]
    public function test_no_value_is_shaped_like_a_provider_key(string $pattern): void
    {
        $this->assertSame(0, $this->occurrencesIn($pattern), 'A value in .env.example is shaped like a provider key.');
    }

    public function test_the_app_key_is_left_for_key_generate(): void
    {
        $this->assertSame(1, $this->occurrencesIn('/^APP_KEY=$/m'), 'APP_KEY in .env.example must be empty.');
    }

    public function test_the_ai_keys_stay_declared_as_placeholders(): void
    {
        foreach (['OPENAI_API_KEY', 'OPENAI_PLATFORM_API_KEY', 'DEEPSEEK_API_KEY'] as $name) {
            $this->assertSame(1, $this->occurrencesIn("/^{$name}=sk-REPLACE-ME$/m"), "{$name} must be the placeholder.");
        }
    }

    public function test_the_admin_seed_password_is_declared_empty(): void
    {
        $this->assertSame(1, $this->occurrencesIn('/^ADMIN_SEED_PASSWORD=$/m'), 'ADMIN_SEED_PASSWORD must be declared empty.');
    }

    private function occurrencesIn(string $pattern): int
    {
        return (int) preg_match_all($pattern, (string) file_get_contents(dirname(__DIR__, 3).'/.env.example'));
    }
}
