<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Actions\Crm\Concerns\AnswersAQuote;
use App\Enums\QuoteStatus;
use App\Mail\Crm\QuoteDeclinedMail;
use App\Models\Quote;
use Illuminate\Support\Facades\DB;

final readonly class DeclineQuoteAction
{
    use AnswersAQuote;

    public function __construct(
        private RecordActivityAction $recordActivityAction,
    ) {}

    public function execute(Quote $quote, ?string $reason = null): Quote
    {
        $quote = DB::transaction(function () use ($quote, $reason): Quote {
            $quote = Quote::query()->lockForUpdate()->findOrFail($quote->id);
            $this->assertCustomerCanAnswer($quote, QuoteStatus::Declined);

            $quote->update([
                'status' => QuoteStatus::Declined->value,
                'declined_at' => now(),
            ]);

            $this->recordActivityAction->execute(
                kind: 'quote.declined',
                subject: $quote,
                companyId: $quote->company_id,
                actorType: 'customer',
                summary: ($reason ?? '') !== '' ? "Quote declined: {$reason}" : "Quote {$quote->number} declined",
                payload: ['reason' => $reason],
            );

            return $quote;
        });

        $this->tellThePro($quote, new QuoteDeclinedMail($quote, $reason));

        return $quote;
    }
}
