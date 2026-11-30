<?php

declare(strict_types=1);

namespace Tests\PHPStan;

use Illuminate\Mail\Mailable;
use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClassConstant;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use ReflectionProperty;
use ShipMonk\PHPStan\DeadCode\Provider\ReflectionBasedMemberUsageProvider;
use ShipMonk\PHPStan\DeadCode\Provider\VirtualUsageData;
use SplFileInfo;

/**
 * What Laravel reaches without a call PHPStan can follow: a `[Listener::class, 'method']` handed to Event::listen,
 * an enum a model cast or a validation rule fills from stored text, a mailable's public property its view reads, and a
 * constant a view names by its class.
 */
final class FrameworkWiringUsageProvider extends ReflectionBasedMemberUsageProvider
{
    private const array WIRING = ['app/Providers', 'bootstrap', 'routes', 'config'];

    private const array MODELS = ['app/Models', 'app/Http/Requests', 'app/Http/Controllers', 'packages/hometown/intelligence/src/Models'];

    private const array VIEWS = ['resources/views', 'packages/hometown/intelligence/resources/views'];

    /** @var array{callables: array<string, true>, enums: array<string, true>, viewVariables: array<string, true>, viewConstants: array<string, true>}|null */
    private ?array $seen = null;

    #[Override]
    protected function shouldMarkMethodAsUsed(ReflectionMethod $method): ?VirtualUsageData
    {
        $class = $method->getDeclaringClass();
        $key = strtolower($class->getShortName().'::'.$method->getName());

        return match (true) {
            // The container builds services from their bindings and type hints, never through a `new` PHPStan can see.
            $method->isConstructor() => VirtualUsageData::withNote('built by the container'),
            // Eloquent calls bootTrait() and initializeTrait() on every model that uses the trait.
            $this->bootsATrait($method) => VirtualUsageData::withNote('booted by Eloquent'),
            isset($this->seen()['callables'][$key]) => VirtualUsageData::withNote('handed to the framework as a callable array'),
            default => null,
        };
    }

    #[Override]
    protected function shouldMarkEnumCaseAsUsed(ReflectionEnumUnitCase $enumCase): ?VirtualUsageData
    {
        return isset($this->seen()['enums'][strtolower($enumCase->getDeclaringClass()->getShortName())])
            ? VirtualUsageData::withNote('read from storage through a cast or a validation rule')
            : null;
    }

    #[Override]
    protected function shouldMarkConstantAsUsed(ReflectionClassConstant $constant): ?VirtualUsageData
    {
        return isset($this->seen()['viewConstants'][strtolower($constant->getDeclaringClass()->getName()).'::'.$constant->getName()])
            ? VirtualUsageData::withNote('named by its class in a Blade view')
            : null;
    }

    #[Override]
    protected function shouldMarkPropertyAsRead(ReflectionProperty $property): ?VirtualUsageData
    {
        return $property->isPublic() && $property->getDeclaringClass()->isSubclassOf(Mailable::class) && isset($this->seen()['viewVariables'][$property->getName()])
            ? VirtualUsageData::withNote('read by the mail view')
            : null;
    }

    /** @return array{callables: array<string, true>, enums: array<string, true>, viewVariables: array<string, true>, viewConstants: array<string, true>} */
    private function seen(): array
    {
        if ($this->seen !== null) {
            return $this->seen;
        }

        $seen = ['callables' => $this->callables(), 'enums' => $this->enums(), ...$this->viewMarks()];

        return $this->seen = $seen;
    }

    /**
     * @param  list<string>  $roots
     * @return iterable<string>
     */
    private function sources(array $roots): iterable
    {
        foreach ($roots as $root) {
            $path = dirname(__DIR__, 2).'/'.$root;
            if (! is_dir($path)) {
                continue;
            }

            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                if ($file instanceof SplFileInfo && str_ends_with($file->getPathname(), '.php')) {
                    yield (string) file_get_contents($file->getPathname());
                }
            }
        }
    }

    /** @return array<string, true> `[Class::class, 'method']` pairs handed to the framework */
    private function callables(): array
    {
        $seen = [];
        foreach ($this->sources(self::WIRING) as $source) {
            preg_match_all("/\\[\\s*(\\w+)::class\\s*,\\s*'(\\w+)'\\s*\\]/", $source, $pairs, PREG_SET_ORDER);
            foreach ($pairs as [, $class, $method]) {
                $seen[strtolower($class.'::'.$method)] = true;
            }

            // A controller group of routes: the routes inside it name only the method.
            preg_match_all('/Route::controller\((\w+)::class\)(.*?)\}\);/s', $source, $groups, PREG_SET_ORDER);
            foreach ($groups as [, $class, $body]) {
                preg_match_all("/Route::\\w+\\('[^']*',\\s*'(\\w+)'\\)/", $body, $methods);
                foreach ($methods[1] as $method) {
                    $seen[strtolower($class.'::'.$method)] = true;
                }
            }
        }

        return $seen;
    }

    /** @return array<string, true> enums a cast or a rule names */
    private function enums(): array
    {
        $seen = [];
        foreach ($this->sources(self::MODELS) as $source) {
            preg_match_all('/(?:=>\s*|Rule::enum\(\s*|new Enum\(\s*|AsEnumCollection::of\(\s*|AsEnumArrayObject::of\(\s*)(\w+)::class/', $source, $enums);
            foreach ($enums[1] as $enum) {
                $seen[strtolower($enum)] = true;
            }
        }

        return $seen;
    }

    /** @return array{viewVariables: array<string, true>, viewConstants: array<string, true>} what the views read */
    private function viewMarks(): array
    {
        $seen = ['viewVariables' => [], 'viewConstants' => []];
        foreach ($this->sources(self::VIEWS) as $source) {
            preg_match_all('/\$(\w+)/', $source, $variables);
            foreach ($variables[1] as $variable) {
                $seen['viewVariables'][$variable] = true;
            }

            preg_match_all('/\\\\?(App(?:\\\\\w+)+)::([A-Z][A-Z0-9_]*)\b/', $source, $constants, PREG_SET_ORDER);
            foreach ($constants as [, $class, $constant]) {
                $seen['viewConstants'][strtolower($class).'::'.$constant] = true;
            }
        }

        return $seen;
    }

    /** bootTrait() and initializeTrait() of a trait, read from the trait itself or from a class that uses it. */
    private function bootsATrait(ReflectionMethod $method): bool
    {
        $class = $method->getDeclaringClass();
        $traits = $class->isTrait() ? [$class->getShortName()] : array_map(static fn (string $trait): string => substr($trait, (int) strrpos('\\'.$trait, '\\')), $class->getTraitNames());

        return array_any($traits, fn (string $trait): bool => in_array($method->getName(), ['boot'.$trait, 'initialize'.$trait], true));
    }
}
