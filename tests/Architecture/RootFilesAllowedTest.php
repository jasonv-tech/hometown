<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Concerns\KnownExceptions;
use Tests\TestCase;

/** The repository root holds only the closed list of standard 06, section 4.7. */
final class RootFilesAllowedTest extends TestCase
{
    use KnownExceptions;

    private const array ALLOWED = [
        'app', 'bootstrap', 'config', 'database', 'deploy', 'docs', 'docs-site', 'lang', 'packages', 'public', 'resources', 'routes', 'scripts', 'sdks', 'storage', 'tests',
        '.github', '.githooks', '.vale', 'LICENSES',
        'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'phpunit.xml', 'phpunit.mariadb.xml', 'phpunit.community.xml',
        'vite.config.ts', 'vitest.config.ts', 'playwright.config.ts', 'lighthouserc.cjs', 'components.json', 'tsconfig.json', 'eslint.config.ts', '.prettierrc.json', 'knip.json',
        '.dependency-cruiser.cjs', '.jscpd.json', 'phpstan.neon.dist', 'pint.json', 'phpcs.xml.dist', 'rector.php', 'deptrac.yaml', 'infection.json5', 'composer-dependency-analyser.php',
        '.vale.ini', '.markdownlint-cli2.jsonc', 'cspell.json', 'osv-scanner.toml', '.gitleaks.toml', '.editorconfig', '.gitignore', '.gitattributes', '.env.example', '.env.community.example',
        'compose.yaml', 'Dockerfile', 'README.md', 'LICENSE', 'CONTRIBUTING.md', 'SECURITY.md', 'TRADEMARKS.md', 'CODE_OF_CONDUCT.md', 'REUSE.toml', '.nvmrc', 'CHANGELOG-COMMUNITY.md',
        '.claude', 'CLAUDE.md', 'boost.json', '.mcp.json', 'LICENSE-PRIVATE', '.env.staging.example',
        'phpstan.neon', 'phpstan-baseline.php',
    ];

    public function test_the_root_holds_only_the_closed_list(): void
    {
        exec('git -C '.escapeshellarg(base_path()).' ls-files -z', $output);
        $entries = array_unique(array_map(fn (string $path): string => explode('/', $path, 2)[0], array_filter(explode("\0", implode("\0", $output)), static fn (string $path): bool => $path !== '')));

        $this->assertOnlyKnown('root-files', array_map(fn (string $entry): string => "outside the list: {$entry}", array_values(array_diff($entries, self::ALLOWED))));
    }
}
