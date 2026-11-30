<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Http\Middleware\RequireConfirmedPassword;
use App\Models\Platform\ApiTenant;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/** Calls to the developer portal on the app's own host, signed in as a tenant's owner. Needs PlatformHelpers. */
trait PortalHelpers
{
    protected function portalUrl(string $path): string
    {
        return rtrim($this->str(config('app.url')), '/').'/'.ltrim($path, '/');
    }

    /** Signs in as the owner, with the password confirmed when $confirmed. */
    protected function asOwner(ApiTenant $tenant, bool $confirmed = true): static
    {
        $this->actingAs($this->ownerOf($tenant));
        if ($confirmed) {
            $this->withSession([RequireConfirmedPassword::SESSION_KEY => now()->getTimestamp()]);
        }

        return $this;
    }

    /** @return array<mixed, mixed> mixed> the props a portal page was rendered with */
    protected function propsOf(string $path): array
    {
        $response = $this->get($this->portalUrl($path))->assertOk();
        $props = $response->viewData('props');
        $this->assertIsArray($props);

        return $props;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return TestResponse<Response>
     */
    protected function portal(string $method, string $path, array $body = []): TestResponse
    {
        return $this->json($method, $this->portalUrl($path), $body);
    }
}
