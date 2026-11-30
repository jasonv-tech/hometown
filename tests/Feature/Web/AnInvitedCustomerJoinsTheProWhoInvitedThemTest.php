<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Actions\Crm\ConsumeClientInviteAction;
use App\Actions\Crm\CreateClientInviteAction;
use App\Mail\VerifyEmailMail;
use App\Models\ActivityEntry;
use App\Models\ClientInvite;
use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailVerificationCode;
use App\Models\Quote;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use LogicException;
use Mockery;
use Override;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Expect;
use Tests\TestCase;

/**
 * A pro invites a customer from the portal; the customer opens the link. the invitation did nothing: "Create account"
 * sent the customer to sign up as a contractor ("Your business"), the invitation was never used, and no account was
 * tied to the pro. More in docs/internal/audit/AnInvitedCustomerJoinsTheProWhoInvitedThemTest.md.
 */
final class AnInvitedCustomerJoinsTheProWhoInvitedThemTest extends TestCase
{
    use RefreshDatabase;

    private User $pro;

    private Company $company;

    private ClientInvite $invite;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->withoutVite();
        $this->pro = User::create([
            'first_name' => 'Dale', 'last_name' => 'Whitfield', 'email' => 'dale@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $this->company = Company::create(['owner_id' => $this->pro->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $this->invite = ClientInvite::create([
            'company_id' => $this->company->id,
            'inviter_user_id' => $this->pro->id,
            'email' => 'maria@example.test',
            'first_name' => 'Maria',
            'prefilled_service_type' => 'Fence repair',
        ]);
    }

    /**
     * Creating an invitation sends nothing: the pro gets a link to send. The
     * pro's activity said "Client invite sent to ..." all the same.
     */
    public function test_the_pro_gets_a_link_and_nothing_claims_it_was_sent(): void
    {
        $this->pro->forceFill(['contractor_verification_status' => User::CONTRACTOR_VERIFICATION_STATUS_VERIFIED])->save();
        Customer::create(['company_id' => $this->company->id, 'first_name' => 'Jane', 'last_name' => 'Doe', 'email' => 'jane@example.test']);

        $created = $this->actingAs($this->pro)
            ->postJson('/portal/contractor/api/invites', ['first_name' => 'Jane', 'email' => 'jane@example.test', 'channel_sent' => 'link'])
            ->assertCreated()
            ->json();

        $this->assertSame(url('/invite/'.Typed::string(data_get($created, 'short_code'))), data_get($created, 'invite_url'));
        // Ten characters: the link is the only key to the invitation.
        $this->assertSame(10, strlen(Typed::string(data_get($created, 'short_code'))));
        // Which record the link opens, so a typo shows before the link goes out.
        $this->assertSame('Jane Doe', data_get($created, 'customer_name'));
        $this->assertSame(
            'Invite link created for jane@example.test',
            ActivityEntry::where('kind', 'invite.created')->latest('id')->value('summary'),
        );
    }

    public function test_opening_the_invitation_does_not_use_it_up(): void
    {
        $this->get($this->page())->assertOk()->assertSeeHtml('&quot;viewer&quot;:&quot;guest&quot;')->assertSeeHtml('&quot;first_name&quot;:&quot;Maria&quot;')
            ->assertSessionHas('client_invite', $this->invite->token);

        $this->assertNull($this->invite->refresh()->consumed_at);
    }

    public function test_the_sign_up_page_sets_up_a_customer_account(): void
    {
        $this->get($this->page());

        $this->get('/register')->assertOk()->assertSeeHtml('&quot;kind&quot;:&quot;client&quot;')->assertSeeHtml('&quot;company_name&quot;:&quot;Whitfield Fence&quot;')->assertSeeHtml('&quot;first_name&quot;:&quot;Maria&quot;');
    }

    public function test_signing_up_joins_the_pro_once_the_email_is_verified(): void
    {
        $this->get($this->page());

        $this->signUp()->assertRedirect('/verify-email');
        $this->assertNull($this->invite->refresh()->consumed_at, 'accepted before the email was verified');

        // The code page says who she is now connected with.
        $this->verifyEmailOf('maria@example.test')->assertJsonPath('connected_to', 'Whitfield Fence');

        $this->assertJoined(User::where('email', 'maria@example.test')->sole());
    }

    /**
     * The email is verified from the link in it, often in another browser or days later, when the session that held the
     * invitation is gone. The invitation waited forever.
     */
    public function test_verifying_from_another_browser_still_joins_the_pro(): void
    {
        $this->get($this->page());
        $this->signUp()->assertRedirect('/verify-email');
        $link = EmailVerificationCode::where('user_id', User::where('email', 'maria@example.test')->value('id'))->value('token');
        $link = Typed::string($link);

        // The phone, where she signs in first. The page says who she joins.
        $this->flushSession();
        auth()->logout();
        $this->get('/email/verify/'.$link)
            ->assertOk()->assertSee('Sign in to verify your email')->assertSeeHtml("you're connected with Whitfield Fence right after.");
        $maria = User::where('email', 'maria@example.test')->sole();
        $this->actingAs($maria)->get('/email/verify/'.$link)->assertOk()->assertSeeHtml("You're connected with Whitfield Fence.");

        $this->assertJoined($maria);
    }

    /** The email with the code was the one step left and did not say for what. */
    public function test_the_verification_email_names_the_pro(): void
    {
        $this->get($this->page());
        $this->signUp();

        Mail::assertQueued(VerifyEmailMail::class, fn (VerifyEmailMail $mail): bool => $mail->inviteCompany === 'Whitfield Fence'
            && $mail->envelope()->subject === 'Verify your email to connect with Whitfield Fence');
    }

    /** Only the sign-up page and form read an invitation from the URL. */
    public function test_another_page_cannot_be_handed_an_invitation(): void
    {
        $account = $this->customer(verified: false);

        $html = $this->actingAs($account)->get('/portal/client?invite='.$this->invite->token)->assertOk()->getContent();

        $this->assertStringContainsString('data-pending-invite="null"', (string) $html);
    }

    /**
     * Someone signs up with Ana's email, and Ana verifies it from the link that
     * reaches her inbox. The password is still the stranger's: nothing of Ana's
     * may end up in that account, and the link signs nobody in.
     */
    public function test_verifying_an_account_someone_else_made_gives_them_nothing(): void
    {
        $ana = Customer::create(['company_id' => $this->company->id, 'first_name' => 'Ana', 'email' => 'ana@example.test']);
        Quote::create(['company_id' => $this->company->id, 'customer_id' => $ana->id, 'status' => 'sent', 'total_cents' => 90000]);
        $anasInvite = resolve(CreateClientInviteAction::class)->execute([
            'company_id' => $this->company->id, 'inviter_user_id' => $this->pro->id, 'email' => 'ana@example.test', 'channel_sent' => 'link',
        ]);

        // A stranger signs up with Ana's email, through another link of the pro's.
        $this->get($this->page());
        $this->signUp(['email' => 'ana@example.test', 'first_name' => 'Not', 'last_name' => 'Ana']);
        $account = User::where('email', 'ana@example.test')->sole();
        $link = EmailVerificationCode::where('user_id', $account->id)->value('token');
        $link = Typed::string($link);

        // Ana, in her own browser: she opened her invitation, then the email.
        $this->flushSession();
        auth()->logout();
        $this->get('/hub/invite/'.$anasInvite->token)->assertOk();
        $this->get('/email/verify/'.$link)->assertOk()->assertSee('Sign in to verify your email');

        $this->assertFalse($account->refresh()->hasVerifiedEmail(), "Ana's click verified the stranger's account");
        $this->assertNull($ana->refresh()->user_id, "Ana's record went to an account a stranger controls");
        $this->assertNull($anasInvite->refresh()->consumed_at);
        $this->actingAs($this->reloaded($account))->getJson('/portal/client/quotes')->assertJsonCount(0, 'quotes');
    }

    /** Someone who skips the code lands on a home that says what is left. */
    public function test_the_home_says_how_to_finish_joining(): void
    {
        $this->get($this->page());
        $this->signUp();

        $html = $this->get('/portal/client')->assertOk()->getContent();

        preg_match('/data-pending-invite="([^"]*)"/', (string) $html, $found);
        $this->assertSame(
            ['company_name' => 'Whitfield Fence', 'email' => 'maria@example.test', 'accept_url' => null],
            json_decode(html_entity_decode($found[1] ?? 'null'), true),
        );
        $this->get('/verify-email')->assertSeeHtml('data-invite-company="Whitfield Fence"');
    }

    /** The pro typed Maria's email; she signs up with another one and still gets her record. */
    public function test_the_record_the_pro_invited_is_linked_not_copied(): void
    {
        $maria = Customer::create(['company_id' => $this->company->id, 'first_name' => 'Maria', 'email' => 'maria@example.test']);
        $this->invite = resolve(CreateClientInviteAction::class)->execute([
            'company_id' => $this->company->id, 'inviter_user_id' => $this->pro->id, 'email' => 'maria@example.test', 'channel_sent' => 'link',
        ]);
        $this->assertSame($maria->id, $this->invite->expected_customer_id, 'the invitation does not name the record the pro meant');

        $this->signUp(['email' => 'maria.new@example.test'])->assertRedirect('/verify-email');
        $this->verifyEmailOf('maria.new@example.test');

        $this->assertJoined(User::where('email', 'maria.new@example.test')->sole());
        $this->assertSame($maria->id, $this->invite->refresh()->expected_customer_id);
    }

    /** Another customer's address, and their quotes. */
    public function test_an_account_with_someone_elses_email_gets_nothing_of_theirs(): void
    {
        $victim = Customer::create(['company_id' => $this->company->id, 'first_name' => 'Ana', 'email' => 'ana@example.test']);
        Quote::create(['company_id' => $this->company->id, 'customer_id' => $victim->id, 'status' => 'sent', 'total_cents' => 90000]);
        $this->get($this->page());

        $this->signUp(['email' => 'ana@example.test', 'first_name' => 'Not', 'last_name' => 'Ana'])->assertRedirect('/verify-email');
        $intruder = User::where('email', 'ana@example.test')->sole();

        $this->assertNull($victim->refresh()->user_id, "a stranger was tied to Ana's record");
        $this->assertNull($this->invite->refresh()->consumed_at);
        $this->actingAs($intruder)->getJson('/portal/client/quotes')->assertJsonCount(0, 'quotes');
    }

    public function test_a_contractor_signing_up_does_not_accept_it(): void
    {
        $this->get($this->page());

        $this->signUp(['is_contractor' => true, 'business_name' => 'Lopez Roofing', 'email' => 'lopez@example.test'])->assertRedirect('/verify-email');

        $this->assertNull($this->invite->refresh()->consumed_at);
        $this->assertSame(0, Customer::where('company_id', $this->company->id)->count());
    }

    public function test_someone_with_an_account_accepts_it(): void
    {
        $maria = $this->customer(verified: true);
        $this->actingAs($maria);

        $this->get($this->page())->assertOk()->assertSeeHtml('&quot;viewer&quot;:&quot;member&quot;');
        $this->post($this->page().'/consume')->assertRedirect('/portal/client');

        $this->assertJoined($maria);
        $this->get($this->page())->assertRedirect('/portal/client');
    }

    /** The pro had removed Maria's record: accepting again met the database's refusal instead of the pro. */
    public function test_accepting_brings_back_the_record_the_pro_removed(): void
    {
        $maria = $this->customer(verified: true);
        $removed = Customer::create(['company_id' => $this->company->id, 'user_id' => $maria->id, 'first_name' => 'Maria', 'source' => 'invite']);
        $removed->delete();

        $this->actingAs($maria)->post($this->page().'/consume')->assertRedirect('/portal/client');

        $this->assertFalse($removed->refresh()->trashed());
        $this->assertJoined($maria);
    }

    /** Accepting landed on a home that never named the pro, so it looked like nothing had happened. */
    public function test_the_customers_home_names_the_pro_they_joined(): void
    {
        $this->company->forceFill(['business_phone' => '(601) 555-0142', 'business_email' => 'office@whitfield.test'])->save();
        $maria = $this->customer();
        $closed = Company::create(['owner_id' => $this->pro->id, 'name' => 'Closed Roofing', 'is_active' => false]);
        Customer::create(['company_id' => $closed->id, 'user_id' => $maria->id, 'first_name' => 'Maria']);

        $this->actingAs($maria)->post($this->page().'/consume');
        $html = $this->get('/portal/client')->assertOk()->getContent();

        preg_match('/data-connected-companies="([^"]*)"/', (string) $html, $found);
        $this->assertSame([[
            'id' => $this->company->id,
            'name' => 'Whitfield Fence',
            'logo_url' => null,
            'brand_color' => null,
            'phone' => '(601) 555-0142',
            'email' => 'office@whitfield.test',
            'service' => 'Fence repair',
        ]], json_decode(html_entity_decode($found[1] ?? 'null'), true));
    }

    public function test_an_account_verifies_its_email_before_it_accepts(): void
    {
        $maria = $this->customer(verified: false);
        EmailVerificationCode::generateForUser($maria);

        $this->actingAs($maria)->post($this->page().'/consume')->assertRedirect('/verify-email');
        $this->assertNull($this->invite->refresh()->consumed_at);

        $this->verifyEmailOf($maria->email);

        $this->assertJoined($maria);
    }

    /** A record of another pro's is never the one an invitation links. */
    public function test_an_invitation_never_links_another_pros_record(): void
    {
        $other = Company::create(['owner_id' => $this->pro->id, 'name' => 'Other Co', 'is_active' => true]);
        $theirs = Customer::create(['company_id' => $other->id, 'first_name' => 'Maria', 'email' => 'maria.other@example.test']);
        $this->invite->forceFill(['expected_customer_id' => $theirs->id])->save();

        resolve(ConsumeClientInviteAction::class)->execute($this->invite, $maria = $this->customer());

        $this->assertNull($theirs->refresh()->user_id);
        $this->assertSame($maria->id, Customer::where('company_id', $this->company->id)->value('user_id'));
    }

    /** Logging out from the invitation comes back to it. */
    public function test_logging_out_comes_back_to_the_invitation(): void
    {
        $this->actingAs($this->customer())
            ->post('/logout', ['return_to' => $this->page()])
            ->assertRedirect($this->page());
    }

    /** The service refuses too, for any caller that skips PendingClientInvite. */
    public function test_the_service_refuses_an_unverified_account(): void
    {
        $this->expectException(LogicException::class);

        resolve(ConsumeClientInviteAction::class)->execute($this->invite, $this->customer(verified: false));
    }

    public function test_a_contractor_account_cannot_accept_a_customer_invitation(): void
    {
        $pro = User::create([
            'first_name' => 'Other', 'last_name' => 'Pro', 'email' => 'other.pro@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
        $pro->markEmailAsVerified();

        $this->actingAs($pro)->get($this->page())->assertOk()->assertSeeHtml('&quot;viewer&quot;:&quot;contractor&quot;');
        $this->actingAs($pro)->post($this->page().'/consume')->assertForbidden();
        $this->assertNull($this->invite->refresh()->consumed_at);
    }

    public function test_the_pro_cannot_accept_their_own_invitation(): void
    {
        $this->actingAs($this->pro);

        $this->get($this->page())->assertOk()->assertSeeHtml('&quot;viewer&quot;:&quot;inviter&quot;');
        $this->post($this->page().'/consume')->assertForbidden();

        $this->assertNull($this->invite->refresh()->consumed_at);
    }

    /** An accepted invitation opens on its own page, with a way to sign in, not an error. */
    public function test_an_accepted_invitation_says_so_on_its_page(): void
    {
        $this->actingAs($this->customer())->post($this->page().'/consume');
        auth()->logout();

        $this->get($this->page())->assertStatus(410)->assertSeeHtml('&quot;state&quot;:&quot;accepted&quot;')->assertSeeHtml('&quot;viewer&quot;:&quot;guest&quot;');

        $this->actingAs($this->pro)->get($this->page())->assertSeeHtml('&quot;accepted_by&quot;:&quot;Maria Lopez&quot;');
    }

    public function test_signing_up_with_google_joins_too(): void
    {
        $this->get($this->page());
        $google = (new GoogleUser)->setRaw(['given_name' => 'Maria', 'family_name' => 'Lopez'])->map(['id' => 'g-1', 'email' => 'maria.g@example.test']);
        $provider = Mockery::mock(Provider::class);
        Expect::on($provider, 'user')->andReturn($google);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/auth/google/callback')->assertRedirect();

        $this->assertJoined(User::where('email', 'maria.g@example.test')->sole());
    }

    public function test_logging_in_comes_back_to_the_invitation(): void
    {
        $maria = $this->customer();
        $query = '?return_to='.urlencode($this->page());

        $this->get('/login'.$query)->assertOk();
        $this->postJson('/login'.$query, ['email' => $maria->email, 'password' => 'a long test password'])
            ->assertOk()
            ->assertJsonPath('redirect', $this->page());
    }

    private function page(): string
    {
        return '/hub/invite/'.$this->invite->token;
    }

    /**
     * @param  array<string, string|bool>  $overrides
     * @return TestResponse<Response>
     */
    private function signUp(array $overrides = []): TestResponse
    {
        return $this->postJson('/register', $overrides + [
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria@example.test',
            'password' => 'a long test password', 'password_confirmation' => 'a long test password',
            'phone' => '+16015550100', 'is_contractor' => false, 'invite' => $this->invite->token,
        ]);
    }

    private function customer(bool $verified = true): User
    {
        $user = User::create([
            'first_name' => 'Maria', 'last_name' => 'Lopez', 'email' => 'maria.lopez@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        if ($verified) {
            $user->markEmailAsVerified();
        }

        return $user;
    }

    /**
     * What the customer does next: types the code from the email.
     *
     * @return TestResponse<Response>
     */
    private function verifyEmailOf(string $email): TestResponse
    {
        $user = User::where('email', $email)->sole();
        $code = EmailVerificationCode::where('user_id', $user->id)->latest('id')->value('code');

        return $this->actingAs($user)->postJson('/verify-email', ['code' => $code])->assertOk();
    }

    private function assertJoined(User $user): void
    {
        $invite = $this->invite->fresh();
        $this->assertNotNull($invite?->consumed_at, 'the invitation was never used');
        $this->assertSame($user->id, $invite->consumed_by_user_id);
        $this->assertSame(1, Customer::where('company_id', $this->company->id)->count(), 'the pro got a second record for the same customer');
        $this->assertSame($user->id, Customer::where('company_id', $this->company->id)->value('user_id'), 'the account is not tied to the pro');
    }
}
