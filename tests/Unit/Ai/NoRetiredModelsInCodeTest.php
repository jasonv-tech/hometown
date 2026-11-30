<?php

declare(strict_types=1);

namespace Tests\Unit\Ai;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Production runs current models only. The model a caller uses comes from config; a name written into a caller as a
 * fallback keeps a retired model at work or sends a wrong name to a provider. The price table and its docblocks may name
 * old models: past rows are priced with them.
 */
final class NoRetiredModelsInCodeTest extends TestCase
{
    private const string RETIRED = '/[\'"](gpt-3[^\'"]*|gpt-4[^\'"]*|gpt-5\.[0-4][^\'"]*|o[134](-mini)?|claude-[^\'"]+)[\'"]/';

    public function test_no_caller_or_config_names_a_retired_model(): void
    {
        $root = dirname(__DIR__, 3);
        $hits = [];
        foreach (['app', 'config'] as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file instanceof SplFileInfo && $file->getExtension() === 'php' && ! str_ends_with($file->getPathname(), 'app/Models/AiModelPrice.php')) {
                    array_push($hits, ...$this->retiredNamesIn($file, $root));
                }
            }
        }

        $this->assertSame([], $hits, "Old model names in the code:\n".implode("\n", $hits));
    }

    /** @return list<string> each line of the file that names a retired model, as path:line model */
    private function retiredNamesIn(SplFileInfo $file, string $root): array
    {
        $hits = [];
        $lines = file($file->getPathname());
        foreach ($lines === false ? [] : $lines as $n => $line) {
            if (preg_match(self::RETIRED, $line, $m) === 1) {
                $hits[] = substr($file->getPathname(), strlen($root) + 1).':'.($n + 1).' '.$m[1];
            }
        }

        return $hits;
    }
}
