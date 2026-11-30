<?php

declare(strict_types=1);

namespace Tests\Unit\Contracts;

use Closure;
use ReflectionFunction;
use Tests\TestCase;

/**
 * A contract the service does not implement promises methods nobody has: `POST /dashboard/v2/notifications` died with a
 * TypeError on one, and the Call Panel's booking on another. Every binding implements what it is bound to.
 */
final class ServicesImplementTheirContractsTest extends TestCase
{
    public function test_every_binding_implements_its_contract(): void
    {
        $bindings = $this->bindings();
        $this->assertNotEmpty($bindings);

        $broken = [];
        foreach ($bindings as $contract => $concrete) {
            $implements = class_implements($concrete);
            if (! in_array($contract, $implements === false ? [] : $implements, true)) {
                $broken[] = "{$concrete} does not implement {$contract}";
            }
        }

        $this->assertSame([], $broken);
    }

    /**
     * @return array<string, class-string> contract => concrete
     */
    private function bindings(): array
    {
        $out = [];
        foreach ($this->app->getBindings() as $abstract => $binding) {
            $abstract = (string) $abstract;
            if (! str_starts_with($abstract, 'App\\Contracts\\')) {
                continue;
            }

            $concrete = data_get($binding, 'concrete');
            if ($concrete instanceof Closure) {
                $concrete = new ReflectionFunction($concrete)->getStaticVariables()['concrete'] ?? null;
            }

            if (! is_string($concrete) || ! class_exists($concrete)) {
                $made = $this->app->make($abstract);
                $this->assertIsObject($made);
                $concrete = $made::class;
            }

            $out[$abstract] = $concrete;
        }

        return $out;
    }
}
