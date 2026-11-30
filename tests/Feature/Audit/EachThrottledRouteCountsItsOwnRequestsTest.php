<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Override;
use Tests\TestCase;

/**
 * Every "throttle:N,M" route shared one count per account or IP: opening a quote page eleven times in a minute (30
 * allowed) blocked the password reset (10 allowed).
 */
final class EachThrottledRouteCountsItsOwnRequestsTest extends TestCase
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('throttle:30,1')->get('/_throttle/browse', fn (): string => 'ok');
        Route::middleware('throttle:10,1')->get('/_throttle/reset', fn (): string => 'ok');
    }

    public function test_one_route_does_not_use_up_another(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $this->get('/_throttle/browse')->assertOk();
        }

        $this->get('/_throttle/reset')->assertOk();
    }

    public function test_a_route_still_stops_at_its_own_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get('/_throttle/reset')->assertOk();
        }

        $this->get('/_throttle/reset')->assertStatus(429);
    }

    public function test_a_signed_in_user_counts_per_route_too(): void
    {
        $user = User::create([
            'first_name' => 'Dale', 'last_name' => 'Whitfield', 'email' => 'dale@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);

        for ($i = 0; $i < 11; $i++) {
            $this->actingAs($user)->get('/_throttle/browse')->assertOk();
        }

        $this->actingAs($user)->get('/_throttle/reset')->assertOk();
    }
}
