<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Models\ClientInvite;
use App\Models\Company;
use App\Models\ContractorConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A contractor invites a customer with a link `CreateClientInviteAction` builds as /invite/{short_code}. More in
 * docs/internal/audit/AClientInviteLinkKeepsTheInviteTest.md.
 */
final class AClientInviteLinkKeepsTheInviteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_invite_link_lands_on_the_invitation(): void
    {
        $contractor = $this->contractor();
        $company = Company::create(['owner_id' => $contractor->id, 'name' => 'Whitfield Fence', 'is_active' => true]);
        $invite = ClientInvite::create([
            'company_id' => $company->id,
            'inviter_user_id' => $contractor->id,
            'first_name' => 'Maria',
            'prefilled_service_type' => 'Fence repair',
        ]);

        $this->get('/invite/'.$invite->short_code)
            ->assertRedirect(route('hub.invite.detail', $invite->token));

        // And the page names who invited them.
        $this->withoutVite()->get(route('hub.invite.detail', $invite->token))->assertOk()->assertSeeHtml('&quot;inviter_name&quot;:&quot;Dana&quot;')->assertSeeHtml('&quot;name&quot;:&quot;Whitfield Fence&quot;');
    }

    public function test_a_contractor_invite_link_still_lands_on_registration_with_the_code(): void
    {
        $contractor = $this->contractor();
        ContractorConnection::create([
            'user_id' => $contractor->id,
            'status' => 'pending',
            'invited_via' => 'email',
            'invite_email' => 'friend@example.test',
            'invite_code' => 'NETWORK42',
        ]);

        $this->get('/invite/NETWORK42')->assertRedirect('/register?invite=NETWORK42');
    }

    /** Still to registration, and the page says the link matched nothing. */
    public function test_an_unknown_code_goes_to_registration(): void
    {
        $this->get('/invite/NOSUCHCODE')->assertRedirect('/register?invite_invalid=1');
    }

    private function contractor(): User
    {
        return User::create([
            'first_name' => 'Dana', 'last_name' => 'Pro', 'email' => uniqid('d').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true, 'is_contractor' => true,
        ]);
    }
}
