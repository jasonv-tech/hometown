<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * An invite link that matched nothing went to "Create your account" with no word about it, and the sign-up page greeted
 * the visitor with the invitation an earlier link had left in the session: "Whitfield invited you", with someone else's
 * email in the form.
 */
final class AnInviteLinkThatMatchesNothingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_says_the_link_is_not_valid_and_forgets_the_earlier_invitation(): void
    {
        $this->withSession(['invite.code' => 'OLD123', 'invite.email' => 'jane@example.com', 'invite.inviter_name' => 'Dana'])
            ->get('/invite/NOPE99')
            ->assertRedirect('/register?invite_invalid=1')
            ->assertSessionMissing('invite.email');
    }

    /** A customer's invitation from an earlier link filled the form under "That invite link isn't valid anymore". */
    public function test_a_customers_invitation_from_an_earlier_link_is_forgotten_too(): void
    {
        $this->withSession(['client_invite' => str_repeat('a', 64), 'oauth.return_to' => '/hub/invite/'.str_repeat('a', 64)])
            ->get('/invite/NOPE99')
            ->assertRedirect('/register?invite_invalid=1')
            ->assertSessionMissing('client_invite')
            ->assertSessionMissing('oauth.return_to');
    }

    public function test_the_sign_up_page_greets_no_one_for_a_code_that_is_not_an_invitation(): void
    {
        $this->withoutVite();

        $this->withSession(['invite.code' => 'OLD123', 'invite.email' => 'jane@example.com'])
            ->get('/register?invite=GARBAGE')->assertOk()->assertSeeHtml('data-invite=""')
            ->assertDontSee('jane@example.com');
    }
}
