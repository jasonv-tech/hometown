<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Support\Facades\Route;
use Tests\Architecture\Concerns\KnownExceptions;
use Tests\TestCase;

/** Every route points at a class and method that exist. */
final class RouteActionsExistTest extends TestCase
{
    use KnownExceptions;

    public function test_every_route_action_exists(): void
    {
        $broken = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            $action = $route->getActionName();
            if ($action === 'Closure' || str_starts_with($action, 'Illuminate\\')) {
                continue;
            }

            $parts = explode('@', $action, 2);
            $class = $parts[0];
            $method = $parts[1] ?? '__invoke';
            if (! class_exists($class) || ! method_exists($class, $method)) {
                /** @var list<string> $methods */
                $methods = $route->methods();
                $broken[] = implode('|', $methods).' '.$route->uri().' -> '.$action;
            }
        }

        $this->assertOnlyKnown('route-actions', $broken);
    }
}
