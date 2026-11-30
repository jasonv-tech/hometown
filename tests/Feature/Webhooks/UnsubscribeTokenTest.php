<?php

declare(strict_types=1);

namespace Tests\Feature\Webhooks;

use App\Actions\Crm\SendCampaignAction;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Company;
use App\Models\Customer;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Support\Typed;
use App\Support\UnsubscribeToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * `POST /api/webhooks/email/unsubscribe` took an email address and opted that customer out, for anyone who asked. The
 * link in a campaign now carries a token signed with the app key, and only that customer can be unsubscribed with it.
 * More in docs/internal/audit/UnsubscribeTokenTest.md.
 */
final class UnsubscribeTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_the_link_only_asks(): void
    {
        $customer = $this->customer('maria@example.test');

        // What a mail scanner does: fetch the link and nothing else.
        $this->get('/email/unsubscribe/'.UnsubscribeToken::for($customer->id))
            ->assertOk()->assertSee("Unsubscribe from Co's emails?")->assertSeeHtml('m•••@example.test')
            ->assertDontSee('maria@example.test');

        $this->assertTrue($customer->refresh()->email_opt_in);
    }

    /** A customer whose address was removed read "to ." with no address in it. */
    public function test_a_customer_without_an_address_gets_a_whole_sentence(): void
    {
        $customer = $this->customer('maria@example.test');
        $customer->forceFill(['email' => null])->save();

        $this->get('/email/unsubscribe/'.UnsubscribeToken::for($customer->id))->assertOk()->assertSeeHtml("We'll stop sending you marketing emails.")->assertDontSeeHtml('emails to <span');
    }

    public function test_the_button_unsubscribes_the_customer_it_was_made_for(): void
    {
        $customer = $this->customer('maria@example.test');
        $link = '/email/unsubscribe/'.UnsubscribeToken::for($customer->id);

        $this->post($link)->assertRedirect($link)->assertStatus(303);

        $this->assertFalse($customer->refresh()->email_opt_in);
        $this->get($link)->assertOk()->assertSeeHtml("You're unsubscribed");
    }

    public function test_one_click_unsubscribe_from_the_mail_client_works_too(): void
    {
        $customer = $this->customer('maria@example.test');

        $this->post('/email/unsubscribe/'.UnsubscribeToken::for($customer->id), ['List-Unsubscribe' => 'One-Click'])->assertOk();

        $this->assertFalse($customer->refresh()->email_opt_in);
    }

    public function test_a_token_changed_to_point_at_another_customer_unsubscribes_nobody(): void
    {
        $maria = $this->customer('maria@example.test');
        $joe = $this->customer('joe@example.test');
        $signature = explode('.', (string) (base64_decode(strtr(UnsubscribeToken::for($maria->id), '-_', '+/'), true)), 2)[1] ?? '';
        $forged = rtrim(strtr(base64_encode($joe->id.'.'.$signature), '+/', '-_'), '=');

        $this->get('/email/unsubscribe/'.$forged)->assertNotFound();
        $this->post('/email/unsubscribe/'.$forged)->assertNotFound();
        $this->get('/email/unsubscribe/not-a-token')->assertNotFound();

        $this->assertTrue($joe->refresh()->email_opt_in);
        $this->assertTrue($maria->refresh()->email_opt_in);
    }

    public function test_a_campaign_email_carries_the_link_and_the_one_click_headers(): void
    {
        config(['services.resend.key' => 're_test']);
        Http::fake(['api.resend.com/emails' => Http::response(['id' => 'em_1'])]);
        $customer = $this->customer('maria@example.test');
        $template = EmailTemplate::create([
            'company_id' => $customer->company_id, 'key' => 'spring', 'name' => 'Spring',
            'subject_line' => 'Spring deals', 'body_markdown' => 'Hello {{first_name}}',
        ]);
        $campaign = Campaign::create([
            'company_id' => $customer->company_id, 'name' => 'Spring', 'channel' => 'email',
            'email_template_id' => $template->id, 'status' => 'draft',
        ]);
        CampaignRecipient::create([
            'campaign_id' => $campaign->id, 'customer_id' => $customer->id,
            'email' => 'maria@example.test', 'status' => 'pending',
        ]);

        resolve(SendCampaignAction::class)->execute($campaign);

        $link = route('email.unsubscribe', UnsubscribeToken::for($customer->id));
        Http::assertSent(fn (Request $r): bool => str_contains(Typed::string($r['html']), e($link))
            && (data_get($r, 'headers.List-Unsubscribe')) === '<'.$link.'>'
            && (data_get($r, 'headers.List-Unsubscribe-Post')) === 'List-Unsubscribe=One-Click');
    }

    public function test_the_open_unsubscribe_by_email_is_gone(): void
    {
        $customer = $this->customer('maria@example.test');

        $this->postJson('/api/webhooks/email/unsubscribe', ['email' => 'maria@example.test'])->assertNotFound();

        $this->assertTrue($customer->refresh()->email_opt_in);
    }

    private function customer(string $email): Customer
    {
        $owner = User::create([
            'first_name' => 'Pro', 'last_name' => 'Owner', 'email' => uniqid('o').'@example.test',
            'password' => bcrypt('a long test password'), 'is_active' => true,
        ]);
        $company = Company::create(['owner_id' => $owner->id, 'name' => 'Co', 'is_active' => true]);

        return Customer::create(['company_id' => $company->id, 'first_name' => 'Maria', 'email' => $email, 'email_opt_in' => true]);
    }
}
