<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\File;
use Tests\Architecture\Concerns\KnownExceptions;
use Tests\TestCase;

/** Every asset in public/ that Vite does not build, and every image in resources/, is referenced somewhere. */
final class PublicAssetsAreReferencedTest extends TestCase
{
    use KnownExceptions;

    private const string SERVED_BY_CONVENTION = '#^public/(index\.php|\.htaccess|robots\.txt|favicon\.(ico|svg)|apple-touch-icon\.png|site\.webmanifest|manifest\.json|sitemap\.xml|llms\.txt|\.well-known/.+|google[0-9a-f]+\.html)$#';

    public function test_every_asset_is_referenced(): void
    {
        $code = $this->sourceText();

        // A name built from parts ("${image}-dark-phone.webp") counts through its base name in quotes,
        // and a WebP through the PNG or JPEG beside it, which <Picture> serves it in place of.
        $unreferenced = array_filter($this->assets(), static function (string $path) use ($code): bool {
            $base = (string) preg_replace('/(-dark)?(-phone)?\.\w+$/', '', basename($path));
            $originals = str_ends_with($path, '.webp')
                ? array_map(static fn (string $ext): string => (string) preg_replace('/\.webp$/', ".{$ext}", basename($path)), ['png', 'jpg', 'jpeg'])
                : [];
            $servedInPlace = array_filter($originals, static fn (string $name): bool => str_contains($code, $name)) !== [];

            return ! $servedInPlace && ! str_contains($code, basename($path)) && ! str_contains($code, "'{$base}'");
        });

        $this->assertOnlyKnown('public-assets', array_values(array_map(static fn (string $path): string => "unreferenced: {$path}", $unreferenced)));
    }

    /** @return list<string> tracked files under public/ and resources/ that only a reference can serve */
    private function assets(): array
    {
        exec('git -C '.escapeshellarg(base_path()).' ls-files -- public resources', $tracked);

        return array_values(array_filter($tracked, $this->isAsset(...)));
    }

    private function isAsset(string $path): bool
    {
        if (str_starts_with($path, 'public/')) {
            return ! str_starts_with($path, 'public/build/') && preg_match(self::SERVED_BY_CONVENTION, $path) !== 1;
        }

        return str_starts_with($path, 'resources/') && preg_match('/\.(png|jpe?g|gif|svg|webp|ico|mp4|webm)$/i', $path) === 1;
    }

    private function sourceText(): string
    {
        $code = '';
        foreach (['app', 'config', 'resources', 'routes', 'database', 'public/openapi'] as $dir) {
            foreach (File::allFiles(base_path($dir)) as $file) {
                if (preg_match('/\.(php|tsx?|css|json|md|html|xml)$/', $file->getFilename()) === 1) {
                    $code .= $file->getContents()."\n";
                }
            }
        }

        return $code;
    }
}
