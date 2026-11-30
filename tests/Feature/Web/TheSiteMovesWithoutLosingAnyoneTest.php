<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Http\Middleware\MoveToCanonicalHost;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Override;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * The site moved from wfskills.com to myhomet.com: a page on the old address answers 301 to the same path, a
 * signed-in browser arrives signed in, and what cannot follow a redirect keeps working on the old address.
 */
final class TheSiteMovesWithoutLosingAnyoneTest extends TestCase
{
    use RefreshDatabase;

    private const string OLD = 'https://wfskills.com';

    private const string NEW = 'https://myhomet.com';

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['app.url' => self::NEW, 'app.legacy_hosts' => ['wfskills.com', 'www.wfskills.com'], 'session.driver' => 'database']);
        $this->freshBrowser();
    }

    public function test_a_page_on_the_old_address_moves_to_the_same_path_for_good(): void
    {
        $this->get(self::OLD.'/about?ref=card')->assertStatus(301)->assertHeader('Location', self::NEW.'/about?ref=card');
        $this->get('https://www.wfskills.com/services/exterior')->assertStatus(301)->assertHeader('Location', self::NEW.'/services/exterior');
        $this->assertSame(0, DB::table('sessions')->count(), 'a crawler following the redirect costs no session');

        $this->get(self::NEW.'/about')->assertOk();
    }

    public function test_what_cannot_follow_a_redirect_stays_on_the_old_address(): void
    {
        $this->assertStays($this->postJson(self::OLD.'/public-chat/send', []));
        $this->assertStays($this->getJson(self::OLD.'/api/user'));
        $this->assertStays($this->get(self::OLD.'/invoices/1/pdf?expires=1&signature=abc'));
        $this->assertStays($this->get(self::OLD.'/about', ['Sec-Fetch-Mode' => 'cors']));
        $this->assertStays($this->get(self::OLD.'/app/jobs/7'));
        $this->assertStays($this->get(self::OLD.'/ics/1/abc.ics'));
        $this->assertStays($this->get(self::OLD.'/.well-known/assetlinks.json'));
    }

    public function test_each_address_names_its_own_sitemap(): void
    {
        $this->get(self::OLD.'/robots.txt')->assertOk()->assertSeeHtml('Sitemap: '.self::OLD.'/sitemap.xml');
        $this->get(self::NEW.'/robots.txt')->assertOk()->assertSeeHtml('Sitemap: '.self::NEW.'/sitemap.xml');
        $this->get(self::OLD.'/sitemaps/sitemap-marketing.xml')->assertOk()->assertSeeHtml('<loc>'.self::OLD.'/about</loc>');
        $this->get(self::NEW.'/sitemaps/sitemap-marketing.xml')->assertOk()->assertSeeHtml('<loc>'.self::NEW.'/about</loc>');
        $this->get('https://someone-elses.example/sitemap.xml')->assertOk()->assertSeeHtml('<loc>'.self::NEW.'/sitemaps/sitemap-marketing.xml</loc>');
    }

    public function test_a_page_left_open_on_the_old_address_moves_on_its_next_visit(): void
    {
        $this->get(self::OLD.'/about', ['X-Inertia' => 'true'])->assertStatus(409)->assertHeader('X-Inertia-Location', self::NEW.'/about');
    }

    public function test_a_browser_with_a_session_on_the_old_address_goes_by_arrive_and_a_crawler_never_does(): void
    {
        $cookie = (string) config('session.cookie');
        $browser = ['Sec-Fetch-Mode' => 'navigate'];

        $this->withCookie($cookie, 'x')->get(self::OLD.'/portal/contractor?tab=jobs', $browser)
            ->assertStatus(302)->assertHeader('Location', self::NEW.'/session/arrive?from=wfskills.com&to=%2Fportal%2Fcontractor%3Ftab%3Djobs');
        $this->freshBrowser();
        $this->withCookie($cookie, 'x')->get(self::OLD.'/auth/google/callback?code=c&state=s', $browser)
            ->assertStatus(301)->assertHeader('Location', self::NEW.'/auth/google/callback?code=c&state=s');
        $this->freshBrowser();
        $this->withCookie($cookie, 'x')->get(self::OLD.'/services/exterior')
            ->assertStatus(301)->assertHeader('Location', self::NEW.'/services/exterior');
        $this->freshBrowser();
        $this->withCookie($cookie, 'x')->withCookie(MoveToCanonicalHost::MOVED_COOKIE, '1')->get(self::OLD.'/about', $browser)
            ->assertStatus(301)->assertHeader('Location', self::NEW.'/about');
    }

    public function test_a_signed_in_visitor_arrives_signed_in_and_the_old_session_is_gone(): void
    {
        $user = User::factory()->create();
        $nonce = $this->arrive('/portal/contractor?tab=jobs');

        $depart = $this->departSignedIn($user, $nonce, '/portal/contractor?tab=jobs');
        $oldId = Session::getId();
        $handoff = (string) $depart->headers->get('Location');
        $this->assertMatchesRegularExpression('#^'.preg_quote(self::NEW, '#').'/session/handoff/[A-Za-z0-9]{64}$#', $handoff);
        $this->assertInstanceOf(Cookie::class, $depart->getCookie(MoveToCanonicalHost::MOVED_COOKIE, false));

        $this->freshBrowser();
        $this->withCookie('wf_handoff', $nonce)->get($handoff)->assertRedirect(self::NEW.'/portal/contractor?tab=jobs');

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame('kept', Session::get('two_factor_passed_at'));
        $this->assertDatabaseMissing('sessions', ['id' => $oldId]);
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);

        $this->freshBrowser();
        $this->withCookie('wf_handoff', $nonce)->get($handoff)->assertRedirect(self::NEW);
        $this->assertGuest('web');
    }

    public function test_remember_me_is_issued_anew_and_the_cache_holds_nothing_readable(): void
    {
        $user = User::factory()->create();
        $guard = Auth::guard('web');
        $this->assertInstanceOf(SessionGuard::class, $guard);
        $nonce = $this->arrive('/portal/client');

        $depart = $this->departSignedIn($user, $nonce, '/portal/client', 'the-old-addresses-recaller');
        $token = Str::afterLast((string) $depart->headers->get('Location'), '/');
        $sealed = Cache::get('host-move:'.hash('sha256', $token));
        $this->assertIsString($sealed);
        $this->assertStringNotContainsString(Session::getId(), $sealed);
        $this->assertStringNotContainsString('the-old-addresses-recaller', $sealed);

        $this->freshBrowser();
        $arrived = $this->withCookie('wf_handoff', $nonce)->get(self::NEW.'/session/handoff/'.$token);

        $this->assertAuthenticatedAs($user, 'web');
        $recaller = $arrived->getCookie($guard->getRecallerName(), false);
        $this->assertInstanceOf(Cookie::class, $recaller, 'the new address remembers the visitor too');
        $this->assertStringNotContainsString('the-old-addresses-recaller', (string) $recaller->getValue());
    }

    public function test_a_link_carrying_someone_elses_token_signs_no_one_in(): void
    {
        $attacker = User::factory()->create();
        $handoff = (string) $this->departSignedIn($attacker, 'the-attackers-nonce', '/portal/client')->headers->get('Location');

        $this->freshBrowser();
        $this->withCookie('wf_handoff', 'the-visitors-nonce')->get($handoff)->assertRedirect(self::NEW.'/portal/client');
        $this->assertGuest('web');
        $this->assertSame(1, DB::table('sessions')->where('user_id', $attacker->id)->count());
    }

    public function test_arrive_and_depart_stay_on_this_site(): void
    {
        $arrive = $this->get(self::NEW.'/session/arrive?from=wfskills.com&to=//elsewhere.example');
        $nonce = (string) $arrive->getCookie('wf_handoff')?->getValue();
        $arrive->assertRedirect(self::OLD.'/session/depart?'.http_build_query(['nonce' => $nonce, 'to' => '/']));
        $this->freshBrowser();
        $this->get(self::NEW.'/session/arrive?from=elsewhere.example&to=/about')->assertRedirect(self::NEW.'/about');
        $this->get(self::OLD.'/session/depart?nonce=n&to=/\elsewhere.example')->assertRedirect(self::NEW.'/');

        $this->actingAs(User::factory()->create());
        $this->get(self::NEW.'/session/arrive?from=wfskills.com&to=/portal/client')->assertRedirect(self::NEW.'/portal/client');
    }

    public function test_nothing_moves_when_no_old_address_is_configured(): void
    {
        config(['app.legacy_hosts' => []]);

        $this->get(self::OLD.'/about')->assertOk();
    }

    /** Arrive on the new address with no session there: returns the nonce it left in this browser. */
    private function arrive(string $to): string
    {
        return $this->nonceFrom(self::NEW.'/session/arrive?'.http_build_query(['from' => 'wfskills.com', 'to' => $to]));
    }

    private function nonceFrom(string $url): string
    {
        $response = $this->get($url);
        $cookie = $response->getCookie('wf_handoff');
        $this->assertInstanceOf(Cookie::class, $cookie);
        $this->freshBrowser();

        return (string) $cookie->getValue();
    }

    /**
     * The old address, signed in there with a 2FA mark and perhaps a long-lived login cookie, answering /session/depart.
     *
     * @return TestResponse<Response>
     */
    private function departSignedIn(User $user, string $nonce, string $to, ?string $recaller = null): TestResponse
    {
        $this->freshBrowser();
        $guard = Auth::guard('web');
        $this->assertInstanceOf(SessionGuard::class, $guard);
        if ($recaller !== null) {
            $this->withCookie($guard->getRecallerName(), $recaller);
        }

        return $this->withSession([$guard->getName() => $user->id, 'two_factor_passed_at' => 'kept'])
            ->get(self::OLD.'/session/depart?'.http_build_query(['nonce' => $nonce, 'to' => $to]))
            ->assertStatus(302);
    }

    /** @param TestResponse<Response> $response */
    private function assertStays(TestResponse $response): void
    {
        $this->assertNotContains($response->getStatusCode(), [301, 302, 409], (string) $response->headers->get('Location'));
    }

    /**
     * The next request comes from a browser with no session yet. One app serves every request of a test, so
     * the session store, the guard that reads it and the cookies sent are started over by hand.
     */
    private function freshBrowser(): void
    {
        resolve(SessionManager::class)->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app->forgetInstance('auth.driver');
        Auth::forgetGuards();
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
    }
}
