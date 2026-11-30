<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quote;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * Quotes made in the portal were numbered Q-202609-0101 and those made
 * elsewhere Q-K4PGACSU. The "Sent" count included the quotes the customer had
 * opened, and the "Sent" filter left them out: "Sent 1" above an empty list.
 */
final class QuotesAreNumberedAndCountedOneWayTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_follow_the_invoices_and_the_sent_filter_matches_its_count(): void
    {
        Date::setTestNow('2026-09-28 10:00');
        $pro = User::factory()->create(['is_contractor' => true, 'active_profile' => 'contractor']);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = Customer::create(['company_id' => $company->id, 'first_name' => 'Maria', 'email' => 'maria@example.com']);
        $quote = fn (string $status): Quote => Quote::create([
            'company_id' => $company->id, 'customer_id' => $customer->id, 'status' => $status, 'currency' => 'USD',
            'subtotal_cents' => 50000, 'discount_cents' => 0, 'tax_cents' => 0, 'total_cents' => 50000, 'deposit_cents' => 0,
        ]);

        $sent = $quote('sent');
        $opened = $quote('viewed');

        $this->assertSame(['Q-2026-0001', 'Q-2026-0002'], [$sent->number, $opened->number]);
        $page = $this->actingAs($pro)->getJson('/portal/contractor/quotes?status=sent')->assertOk();
        $this->assertSame(2, $page->json('stats.sent'));
        $this->assertCount(2, $this->arr($page->json('quotes.data')));
    }

    /**
     * Each business numbers from 0001, and the numbers were unique across the
     * platform: the second business to send an invoice in a year got a server
     * error for the first one's number.
     */
    public function test_two_businesses_each_send_their_first_invoice_and_quote(): void
    {
        Date::setTestNow('2026-09-28 10:00');
        foreach (['Whitfield Fence & Deck', 'Gulf Coast Fence'] as $name) {
            $owner = User::factory()->create(['is_contractor' => true]);
            $company = Company::create(['owner_id' => $owner->id, 'name' => $name, 'is_active' => true]);
            $customer = Customer::create(['company_id' => $company->id, 'first_name' => 'Maria']);

            $quote = Quote::create(['company_id' => $company->id, 'customer_id' => $customer->id, 'status' => 'draft', 'total_cents' => 1000]);
            $invoice = Invoice::create([
                'number' => Invoice::nextNumberFor($company->id), 'company_id' => $company->id,
                'user_id' => User::factory()->create()->id, 'status' => 'issued',
                'subtotal' => 10, 'tax' => 0, 'total' => 10, 'amount' => 10, 'currency' => 'USD',
            ]);

            $this->assertSame(['Q-2026-0001', 'INV-2026-0001'], [$quote->number, $invoice->number]);
        }
    }

    /**
     * The next number was "how many this year, plus one": a deleted draft made the next quote take a number already
     * used, which the business's unique index refuses with a server error. And the year was UTC's, so a quote made on
     * New Year's Eve at 7 p.m. in Mississippi was numbered for the next.
     */
    public function test_a_deleted_draft_and_new_years_eve_do_not_repeat_or_skip_a_year(): void
    {
        Date::setTestNow(Date::parse('2026-12-31 19:00', Timezone::BUSINESS));
        $pro = User::factory()->create(['is_contractor' => true]);
        $company = Company::create(['owner_id' => $pro->id, 'name' => 'Whitfield Fence & Deck', 'is_active' => true]);
        $customer = Customer::create(['company_id' => $company->id, 'first_name' => 'Maria']);
        $make = fn (): Quote => Quote::create(['company_id' => $company->id, 'customer_id' => $customer->id, 'status' => 'draft', 'total_cents' => 1000]);

        [$first, $second, $third] = [$make(), $make(), $make()];
        $second->delete();

        // Asked before saving, so a count-based number fails here and not on the unique index.
        $this->assertSame('Q-2026-0004', Quote::nextNumberFor($company->id), 'the next number follows the highest, not the count');
        $this->assertSame(['Q-2026-0001', 'Q-2026-0003', 'Q-2026-0004'], [$first->number, $third->number, $make()->number]);
    }
}
