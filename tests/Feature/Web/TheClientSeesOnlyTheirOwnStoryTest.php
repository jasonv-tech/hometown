<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\ActivityEntry;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The customer's activity page shows their quotes and payments, in their own
 * words. The same log holds the pro's notes, stages and deals about them.
 */
final class TheClientSeesOnlyTheirOwnStoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotes_and_payments_show_and_the_pros_notes_do_not(): void
    {
        $client = User::factory()->create();
        $company = Company::create(['owner_id' => User::factory()->create()->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = Customer::create(['company_id' => $company->id, 'user_id' => $client->id, 'first_name' => 'Maria']);
        $someoneElse = Customer::create(['company_id' => $company->id, 'first_name' => 'Ana']);
        $quote = Quote::create(['company_id' => $company->id, 'customer_id' => $customer->id, 'number' => 'Q-1', 'status' => 'approved', 'total_cents' => 180000]);
        $otherQuote = Quote::create(['company_id' => $company->id, 'customer_id' => $someoneElse->id, 'number' => 'Q-2', 'status' => 'sent', 'total_cents' => 90000]);
        $payment = Payment::create(['company_id' => $company->id, 'customer_id' => $customer->id, 'quote_id' => $quote->id, 'provider' => 'stripe', 'amount_cents' => 18000, 'currency' => 'usd', 'status' => 'succeeded', 'payment_type' => 'final']);

        // The log as production writes it: quote events on the quote, payment events on the payment.
        $log = fn (string $type, int $id, string $kind, string $summary, int $minutesAgo): ActivityEntry => ActivityEntry::create([
            'company_id' => $company->id, 'subject_type' => $type, 'subject_id' => $id, 'actor_type' => 'user',
            'kind' => $kind, 'summary' => $summary, 'occurred_at' => now()->subMinutes($minutesAgo),
        ]);
        $log('quote', $quote->id, 'quote.sent', 'Quote Q-1 sent to customer', 30);
        $log('customer', $customer->id, 'note.created', 'Haggles on every job', 20);
        $log('customer', $customer->id, 'customer.stage_changed', 'Moved to Dormant', 15);
        $log('quote', $quote->id, 'quote.created', 'Draft quote Q-1 created', 12);
        $log('quote', $quote->id, 'quote.approved', 'Quote Q-1 approved', 10);
        $log('payment', $payment->id, 'payment.failed', 'Card declined: insufficient funds', 9);
        $log('payment', $payment->id, 'payment.received', 'Payment of $180.00 received via visa ••4242', 8);
        $log('quote', $otherQuote->id, 'quote.sent', 'Quote Q-2 sent to customer', 5);

        $page = $this->actingAs($client)->getJson('/portal/client/activity')->assertOk();

        $this->assertSame([
            'You paid Whitfield Fence & Deck $180.00',
            'You approved quote Q-1 from Whitfield Fence & Deck',
            'Whitfield Fence & Deck sent you quote Q-1',
        ], array_column($this->arr($page->json('activities')), 'summary'));
        $this->assertSame(['id', 'kind', 'summary', 'occurred_at'], array_keys($this->arr($page->json('activities.0'))));

        $quotes = $this->actingAs($client)->getJson('/portal/client/activity?kind=quote')->assertOk();
        $this->assertSame(['quote.approved', 'quote.sent'], array_column($this->arr($quotes->json('activities')), 'kind'));

        $payments = $this->actingAs($client)->getJson('/portal/client/activity?kind=payment')->assertOk();
        $this->assertSame(['payment.received'], array_column($this->arr($payments->json('activities')), 'kind'));
    }
}
