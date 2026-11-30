<?php

declare(strict_types=1);

namespace Tests\PHPStan;

use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionMethod;
use ShipMonk\PHPStan\DeadCode\Provider\ReflectionBasedMemberUsageProvider;
use ShipMonk\PHPStan\DeadCode\Provider\VirtualUsageData;
use SplFileInfo;

/**
 * What the Blade views call, which PHPStan never reads: `\App\...::method()` by its class, and `->method()` on a
 * variable by name alone, since a view does not say what its variables are.
 */
final class BladeUsageProvider extends ReflectionBasedMemberUsageProvider
{
    private const array VIEWS = ['resources/views', 'packages/hometown/intelligence/resources/views'];

    /** @var array{static: array<string, true>, named: array<string, true>}|null */
    private ?array $calls = null;

    #[Override]
    protected function shouldMarkMethodAsUsed(ReflectionMethod $method): ?VirtualUsageData
    {
        $calls = $this->calls ??= $this->read();
        if (isset($calls['static'][strtolower($method->getDeclaringClass()->getName().'::'.$method->getName())])) {
            return VirtualUsageData::withNote('called by its class from a Blade view');
        }

        return $method->isPublic() && ! $method->isStatic() && isset($calls['named'][strtolower($method->getName())])
            ? VirtualUsageData::withNote('called by name from a Blade view')
            : null;
    }

    /** @return array{static: array<string, true>, named: array<string, true>} */
    private function read(): array
    {
        $calls = ['static' => [], 'named' => []];
        foreach (self::sources() as $source) {
            preg_match_all('/\\\\?(App(?:\\\\\w+)+)::(\w+)\s*\(/', $source, $static, PREG_SET_ORDER);
            foreach ($static as [, $class, $name]) {
                $calls['static'][strtolower($class.'::'.$name)] = true;
            }

            preg_match_all('/->(\w+)\s*\(/', $source, $named);
            foreach ($named[1] as $name) {
                $calls['named'][strtolower($name)] = true;
            }
        }

        return $calls;
    }

    /** @return iterable<string> every view's source */
    private static function sources(): iterable
    {
        foreach (self::VIEWS as $root) {
            $path = dirname(__DIR__, 2).'/'.$root;
            $files = is_dir($path) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) : [];
            foreach ($files as $file) {
                if ($file instanceof SplFileInfo && str_ends_with($file->getPathname(), '.php')) {
                    yield (string) file_get_contents($file->getPathname());
                }
            }
        }
    }
}
