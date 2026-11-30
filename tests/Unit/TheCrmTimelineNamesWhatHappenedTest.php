<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Events\Crm\DealWon;
use App\Events\Crm\PaymentReceived;
use App\Events\Crm\QuoteApproved;
use App\Events\Crm\QuoteSent;
use App\Listeners\Crm\RecordActivityListener;
use App\Models\ActivityEntry;
use App\Models\Customer;
use App\Models\Deal;
use App\Models\Payment;
use App\Models\Quote;
use Override;
use Tests\TestCase;

/** Each CRM event writes one timeline line about the customer, and an event with no customer writes none. */
final class TheCrmTimelineNamesWhatHappenedTest extends TestCase
{
    /** @var list<array{kind: string, company: int|null, summary: string|null}> */
    public array $lines = [];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Each line the listener writes is caught before it reaches the database.
        ActivityEntry::creating(function (ActivityEntry $entry): bool {
            $this->lines[] = ['kind' => $entry->kind, 'company' => $entry->company_id, 'summary' => $entry->summary];

            return false;
        });
    }

    public function test_a_payment_a_quote_and_a_won_deal_each_write_their_line(): void
    {
        $customer = (new Customer)->forceFill(['id' => 7, 'company_id' => 3]);
        $listener = resolve(RecordActivityListener::class);

        $listener->onPaymentReceived(new PaymentReceived((new Payment)->forceFill(['id' => 1, 'company_id' => 3, 'amount_cents' => 12550, 'provider' => 'cash'])->setRelation('customer', $customer)));
        $listener->onQuoteSent(new QuoteSent((new Quote)->forceFill(['id' => 2, 'company_id' => 3, 'number' => 'Q-0042'])->setRelation('customer', $customer)));
        $listener->onQuoteApproved(new QuoteApproved((new Quote)->forceFill(['id' => 2, 'company_id' => 3, 'number' => 'Q-0042'])->setRelation('customer', $customer)));
        $listener->onDealWon(new DealWon((new Deal)->forceFill(['id' => 4, 'title' => 'Fence and gate'])->setRelation('customer', $customer)));

        $this->assertSame([
            ['payment.received', 'Payment of $125.50 received'],
            ['quote.sent', 'Quote #Q-0042 sent'],
            ['quote.approved', 'Quote #Q-0042 approved'],
            ['customer.deal_won', 'Won deal: Fence and gate'],
        ], array_map(static fn (array $line): array => [$line['kind'], $line['summary']], $this->lines));
        $this->assertSame([3, 3, 3, 3], array_column($this->lines, 'company'));
    }

    public function test_an_event_without_a_customer_writes_nothing(): void
    {
        $listener = resolve(RecordActivityListener::class);

        $listener->onPaymentReceived(new PaymentReceived((new Payment)->forceFill(['id' => 1, 'company_id' => 3, 'amount_cents' => 100])->setRelation('customer', null)));
        $listener->onQuoteSent(new QuoteSent((new Quote)->forceFill(['id' => 2, 'company_id' => 3])->setRelation('customer', null)));

        $this->assertSame([], $this->lines);
    }

    public function test_the_dispatcher_reaches_the_line_through_the_subscriber(): void
    {
        $customer = (new Customer)->forceFill(['id' => 7, 'company_id' => 3]);

        event(new PaymentReceived((new Payment)->forceFill(['id' => 1, 'company_id' => 3, 'amount_cents' => 4000, 'provider' => 'check'])->setRelation('customer', $customer)));

        $this->assertSame([['payment.received', 'Payment of $40.00 received']], array_map(static fn (array $line): array => [$line['kind'], $line['summary']], $this->lines));
    }
}
