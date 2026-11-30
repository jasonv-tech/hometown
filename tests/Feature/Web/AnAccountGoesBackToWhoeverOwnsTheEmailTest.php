<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Actions\Auth\SignOutEverywhereAction;
use App\Models\ClientInvite;
use App\Models\Company;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\Support\Expect;
use Tests\TestCase;

/**
 * Anyone can sign up with someone else's email and set the password. The link in the verification email verifies only
 * in that account's own session, so a click from the owner's browser (or a mail scanner) proves nothing for the
 * stranger. More in docs/internal/audit/AnAccountGoesBackToWhoeverOwnsTheEmailTest.md.
 */
final class AnAccountGoesBackToWhoeverOwnsTheEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_link_verifies_only_in_the_accounts_own_session(): void
    {
        $account = $this->strangersAccount();
        $link = EmailVerificationCode::generateForUser($account)->token;

        $this->withoutVite()->get('/email/verify/'.$link)->assertOk()->assertSee('Sign in to verify your email');
        $this->assertGuest();
        $this->assertFalse($account->refresh()->hasVerifiedEmail(), 'a click from any browser verified the account');

        $this->actingAs($account)->get('/email/verify/'.$link)->assertOk()->assertSee('Email verified');
        $this->assertTrue($account->refresh()->hasVerifiedEmail());
    }

    /** The API kept its own copy of the link, which verified from any browser. */
    public function test_the_old_api_link_sends_to_the_web_one(): void
    {
        $account = $this->strangersAccount();
        $link = EmailVerificationCode::generateForUser($account)->token;

        $this->get('/api/email/verify/'.$link)->assertRedirect('/email/verify/'.$link);
        $this->assertFalse($account->refresh()->hasVerifiedEmail(), 'the API link verified the account');
    }

    public function test_signed_in_as_someone_else_signing_out_comes_back_to_the_link(): void
    {
        $account = $this->strangersAccount();
        $link = EmailVerificationCode::generateForUser($account)->token;

        $this->withoutVite()->actingAs($this->strangersAccount('someone.else@example.test'))
            ->get('/email/verify/'.$link)
            ->assertOk()->assertSee('Sign out')->assertSeeHtml('name="return_to" value="/email/verify/'.$link.'"');
        $this->assertFalse($account->refresh()->hasVerifiedEmail());
    }

    /** On a phone, the email the link belongs to is one less thing to type. */
    public function test_the_sign_in_page_it_leads_to_knows_the_email(): void
    {
        $account = $this->strangersAccount();
        $link = EmailVerificationCode::generateForUser($account)->token;

        $this->withoutVite()->get('/email/verify/'.$link)->assertOk();

        $this->get('/login?return_to='.urlencode('/email/verify/'.$link))->assertOk()->assertSeeHtml('data-email="ana@example.test"');
    }

    public function test_signing_in_comes_back_to_the_link(): void
    {
        $account = $this->strangersAccount();
        $query = '?return_to='.urlencode('/email/verify/abc123');

        $this->postJson('/login'.$query, ['email' => $account->email, 'password' => 'the strangers password'])
            ->assertOk()
            ->assertJsonPath('redirect', '/email/verify/abc123');
    }

    public function test_signing_in_with_google_takes_the_account_back(): void
    {
        $account = $this->strangersAccount();
        $invite = $this->waitingInvitation($account);
        $google = (new GoogleUser)->setRaw(['given_name' => 'Ana', 'family_name' => 'Ruiz'])->map(['id' => 'g-ana', 'email' => 'ana@example.test']);
        $provider = Mockery::mock(Provider::class);
        Expect::on($provider, 'user')->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect();

        $account = $account->fresh();
        $this->assertInstanceOf(User::class, $account);
        $this->assertTrue($account->hasVerifiedEmail());
        $this->assertFalse(Hash::check('the strangers password', $account->password), "the stranger's password still works");
        $this->assertSame(0, $account->tokens()->count(), "the stranger's app is still signed in");
        $this->assertNull($invite->refresh()->consumed_at, 'an invitation was accepted for the owner');
    }

    public function test_a_verified_account_keeps_its_password_when_it_adds_google(): void
    {
        $account = $this->strangersAccount('owner@example.test');
        $account->markEmailAsVerified();

        $google = (new GoogleUser)->setRaw(['given_name' => 'Ana'])->map(['id' => 'g-owner', 'email' => 'owner@example.test']);
        $provider = Mockery::mock(Provider::class);
        Expect::on($provider, 'user')->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect();

        $this->assertTrue(Hash::check('the strangers password', $account->refresh()->password));
        $this->assertSame(1, $account->tokens()->count());
    }

    public function test_a_password_reset_signs_out_every_session(): void
    {
        config(['session.driver' => 'database']);
        $account = $this->strangersAccount();
        DB::table('sessions')->insert(['id' => 'strangers-session', 'user_id' => $account->id, 'payload' => '', 'last_activity' => time()]);
        $token = Password::createToken($account);

        $this->withoutVite()->post('/reset-password', [
            'token' => $token, 'email' => 'ana@example.test',
            'password' => 'anas own new password', 'password_confirmation' => 'anas own new password',
        ]);

        $this->assertTrue(Hash::check('anas own new password', $account->refresh()->password));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $account->id)->count(), "the stranger's session is still open");
        $this->assertSame(0, $account->tokens()->count(), "the stranger's app is still signed in");
    }

    /**
     * The reset link reached the inbox, so the email is the owner's. The
     * invitation waiting on the account may be one a stranger picked: the
     * owner sees it on the home and accepts it or not.
     */
    public function test_a_password_reset_verifies_the_email_and_accepts_nothing_for_the_owner(): void
    {
        $account = $this->strangersAccount();
        $invite = $this->waitingInvitation($account);
        $token = Password::createToken($account);

        $this->withoutVite()->post('/reset-password', [
            'token' => $token, 'email' => 'ana@example.test',
            'password' => 'anas own new password', 'password_confirmation' => 'anas own new password',
        ]);

        $this->assertTrue($account->refresh()->hasVerifiedEmail());
        $this->assertNull($invite->refresh()->consumed_at, 'an invitation was accepted for the owner');

        $html = $this->actingAs($this->reloaded($account))->get('/portal/client')->assertOk()->getContent();
        preg_match('/data-pending-invite="([^"]*)"/', (string) $html, $found);
        $this->assertSame(
            route('hub.invite.detail', $invite->token),
            data_get(json_decode(html_entity_decode($found[1] ?? 'null'), true), 'accept_url'),
            'the home does not offer the invitation for review',
        );
    }

    /** Only the database keeps sessions by account; any other driver leaves them open. */
    public function test_production_says_so_when_it_cannot_end_web_sessions(): void
    {
        config(['session.driver' => 'file']);
        $this->app['env'] = 'production';
        $log = Log::spy();

        resolve(SignOutEverywhereAction::class)->execute($this->strangersAccount());

        $log->shouldHaveReceived('critical', [Mockery::any(), Mockery::any()]);
    }

    private function strangersAccount(string $email = 'ana@example.test'): User
    {
        $account = User::create([
            'first_name' => 'Not', 'last_name' => 'Ana', 'email' => $email,
            'password' => bcrypt('the strangers password'), 'is_active' => true,
        ]);
        $account->createToken('phone');

        return $account;
    }

    /** A pro's invitation, kept on the account until its email is verified. */
    private function waitingInvitation(User $account): ClientInvite
    {
        $pro = User::create([
            'first_name' => 'Dale', 'last_name' => 'Whitfield', 'email' => 'dale@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence', 'is_active' => true]);

        return ClientInvite::create([
            'company_id' => $company->id, 'inviter_user_id' => $pro->id, 'email' => 'not.ana@example.test', 'pending_user_id' => $account->id,
        ]);
    }
}
