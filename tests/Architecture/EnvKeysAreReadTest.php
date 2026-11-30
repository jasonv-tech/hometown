<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;
use Tests\Architecture\Concerns\KnownExceptions;
use Tests\TestCase;

/** Every key of the example environment is read in config/, and every env() in config/ has its key. */
final class EnvKeysAreReadTest extends TestCase
{
    use KnownExceptions;

    public function test_the_example_environment_and_the_config_name_the_same_keys(): void
    {
        $declared = [];
        foreach (['.env.example', '.env.community.example'] as $example) {
            if (File::exists(base_path($example))) {
                preg_match_all('/^([A-Z][A-Z0-9_]*)=/m', File::get(base_path($example)), $m);
                $declared = [...$declared, ...$m[1]];
            }
        }

        $configs = [...File::allFiles(config_path()), ...(File::isDirectory(base_path('packages/hometown/intelligence/config')) ? File::allFiles(base_path('packages/hometown/intelligence/config')) : [])];
        $readByApp = $this->keysReadIn($configs, "/env\\(\\s*'([A-Z][A-Z0-9_]*)'/");
        $read = [
            ...$readByApp,
            ...$this->keysReadIn([...File::allFiles(base_path('vendor/laravel/framework/config')), ...File::allFiles(base_path('vendor/laravel/framework/src/Illuminate/Foundation/Console'))], "/env\\(\\s*'([A-Z][A-Z0-9_]*)'/"),
            ...$this->keysReadIn(File::allFiles(resource_path('js')), '/import\\.meta\\.env\\.([A-Z][A-Z0-9_]*)/'),
        ];

        // The open edition ships .env.community.example as its .env.example: it names what an install needs, not every
        // key Hometown's own servers read, so there only a declared key nobody reads is a mistake.
        $openEdition = ! File::exists(base_path('.env.community.example'));

        $this->assertOnlyKnown('env-keys', [
            ...array_map(fn (string $key): string => "declared, never read: {$key}", array_diff($declared, $read)),
            ...($openEdition ? [] : array_map(fn (string $key): string => "read, not declared: {$key}", array_diff($readByApp, $declared))),
        ]);
    }

    /**
     * @param  array<SplFileInfo>  $files
     * @return list<string>
     */
    private function keysReadIn(array $files, string $pattern): array
    {
        $keys = [];
        foreach ($files as $file) {
            preg_match_all($pattern, $file->getContents(), $m);
            $keys = [...$keys, ...($m[1] ?? [])];
        }

        return $keys;
    }
}
