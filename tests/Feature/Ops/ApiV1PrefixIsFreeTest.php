<?php

declare(strict_types=1);

namespace Tests\Feature\Ops;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * E2 publishes the platform API under /api/v1. An unused JSON:API package
 * (`app/JsonApi`, removed in E1 B7) was set up to claim that prefix; nothing
 * may sit there before E2 does.
 */
final class ApiV1PrefixIsFreeTest extends TestCase
{
    public function test_no_route_lives_under_api_v1(): void
    {
        $taken = collect(Route::getRoutes()->getRoutes())
            ->map(fn (\Illuminate\Routing\Route $route): string => $route->uri())
            ->filter(fn (string $uri): bool => $uri === 'api/v1' || str_starts_with($uri, 'api/v1/'))
            ->values()
            ->all();

        $this->assertSame([], $taken);
        $this->assertDirectoryDoesNotExist(app_path('JsonApi'));
        $this->assertFileDoesNotExist(config_path('jsonapi.php'));
    }
}
