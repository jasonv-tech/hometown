<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Portal;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Override;
use Tests\Feature\Platform\PlatformHelpers;
use Tests\TestCase;

/** Every developer route asks for a signed-in user, and every page of an account answers 404 to someone without one. */
final class DeveloperRoutesGuardTest extends TestCase
{
    use PlatformHelpers;
    use PortalHelpers;
    use RefreshDatabase;

    /** Pages that answer someone without an account: the home explains, signup lets them open one. */
    private const array OPEN = ['portal/developer', 'portal/developer/signup', 'portal/developer/webhooks'];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlatform();
    }

    public function test_every_route_needs_a_signed_in_user(): void
    {
        foreach ($this->routes() as $route) {
            $this->assertContains('auth', $route->gatherMiddleware(), $route->uri());
        }
    }

    public function test_every_page_of_an_account_answers_404_without_one(): void
    {
        $this->actingAs(User::factory()->create());
        $pages = array_filter($this->routes(), fn (Route $r): bool => in_array('GET', $r->methods(), true) && str_starts_with($r->uri(), 'portal/developer/') && ! in_array($r->uri(), self::OPEN, true));
        $this->assertGreaterThanOrEqual(6, count($pages));

        foreach ($pages as $route) {
            $this->get($this->portalUrl($route->uri()))->assertNotFound();
        }

        $this->get($this->portalUrl('/portal/developer'))->assertOk()->assertViewHas('props', fn (array $props): bool => array_key_exists('tenant', $props) && $props['tenant'] === null);
    }

    public function test_each_page_renders_for_its_owner_with_its_name(): void
    {
        $this->asOwner($this->tenant(), confirmed: false);

        foreach (['keys', 'usage', 'logs', 'billing', 'retention', 'playground'] as $page) {
            $this->get($this->portalUrl("/portal/developer/{$page}"))->assertOk()->assertViewHas('page', "developer-{$page}");
        }
    }

    /** @return list<Route> */
    private function routes(): array
    {
        return array_values(array_filter(Router::getRoutes()->getRoutes(), static fn (Route $r): bool => str_starts_with($r->uri(), 'portal/developer') || str_starts_with($r->uri(), 'portal/api/developer')));
    }
}
