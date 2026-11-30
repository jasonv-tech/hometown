<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Enums\QuoteStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ClientQuoteActionTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    public function test_client_can_approve_own_quote(): void
    {
        $client = $this->makeUser();
        $quote = $this->makeQuote($client->id, 'viewed');

        $this->actingAs($client)
            ->postJson("/portal/client/quotes/{$quote->id}/approve")
            ->assertOk()
            ->assertJson(['status' => 'approved']);

        $this->assertSame(QuoteStatus::Approved->value, $quote->refresh()->status->value);
        $this->assertNotNull($quote->approved_at);
    }

    public function test_client_can_decline_own_quote(): void
    {
        $client = $this->makeUser();
        $quote = $this->makeQuote($client->id, 'sent');

        $this->actingAs($client)
            ->postJson("/portal/client/quotes/{$quote->id}/decline", ['reason' => 'Too expensive'])
            ->assertOk()
            ->assertJson(['status' => 'declined']);

        $this->assertSame(QuoteStatus::Declined->value, $quote->refresh()->status->value);
    }

    public function test_client_cannot_act_on_another_users_quote(): void
    {
        $owner = $this->makeUser();
        $quote = $this->makeQuote($owner->id, 'sent');
        $intruder = $this->makeUser();

        $this->actingAs($intruder)
            ->postJson("/portal/client/quotes/{$quote->id}/approve")
            ->assertNotFound();

        $this->assertSame(QuoteStatus::Sent->value, $quote->refresh()->status->value);
    }

    public function test_already_approved_quote_cannot_be_reapproved(): void
    {
        $client = $this->makeUser();
        $quote = $this->makeQuote($client->id, 'approved');

        $this->actingAs($client)
            ->postJson("/portal/client/quotes/{$quote->id}/approve")
            ->assertStatus(422)
            ->assertJsonPath('message', 'This quote was already approved.');
    }

    /** The portal said "Please try again" to a quote that could never be approved again. */
    public function test_an_expired_quote_says_why_it_cannot_be_approved(): void
    {
        $client = $this->makeUser();
        $quote = $this->makeQuote($client->id, 'sent');
        $quote->update(['valid_until' => '2026-09-01']);
        $this->travelTo(CarbonImmutable::parse('2026-09-24 12:00', 'America/Chicago'));

        $this->actingAs($client)->getJson('/portal/client/quotes')
            ->assertJsonPath('quotes.0.customer_state', 'expired')
            ->assertJsonPath('summary.pending_count', 0);
        $this->actingAs($client)
            ->postJson("/portal/client/quotes/{$quote->id}/approve")
            ->assertStatus(422)
            ->assertJsonPath('message', 'This quote expired on September 1, 2026.');
    }

    public function test_a_draft_is_not_shown_to_the_customer(): void
    {
        $client = $this->makeUser();
        $draft = $this->makeQuote($client->id, 'draft');

        $this->actingAs($client)->getJson('/portal/client/quotes')->assertJsonCount(0, 'quotes');
        $this->actingAs($client)->postJson("/portal/client/quotes/{$draft->id}/approve")->assertNotFound();
    }

    private function makeUser(): User
    {
        $this->seq++;

        return User::create([
            'first_name' => 'C',
            'last_name' => (string) $this->seq,
            'email' => 'c'.$this->seq.'@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
    }

    private function makeQuote(?int $customerUserId, string $status = 'sent'): Quote
    {
        $company = Company::create([
            'owner_id' => $this->makeUser()->id,
            'name' => 'Co '.$this->seq,
            'is_active' => true,
        ]);
        $customer = Customer::create([
            'company_id' => $company->id,
            'user_id' => $customerUserId,
            'first_name' => 'Cust',
            'last_name' => (string) $this->seq,
        ]);

        return Quote::create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'total_cents' => 9900,
        ]);
    }
}
