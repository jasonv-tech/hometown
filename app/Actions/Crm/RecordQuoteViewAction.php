<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Enums\QuoteStatus;
use App\Models\Quote;

/** The first time the customer opens the quote. Only a sent quote becomes */
final readonly class RecordQuoteViewAction
{
    public function __construct(
        private RecordActivityAction $recordActivityAction,
    ) {}

    /**
     * The first time the customer opens the quote. Only a sent quote becomes "viewed": one the pro already marked
     * approved stays approved. Both writes are conditional statements rather than a read and a save, so a view that
     * races an approval cannot set the quote back to "viewed", and two simultaneous first views record only one.
     */
    public function execute(Quote $quote, ?string $ip = null): Quote
    {
        if ($quote->first_viewed_at !== null || $quote->status === QuoteStatus::Draft) {
            return $quote;
        }

        $now = now();
        $first = Quote::query()->whereKey($quote->id)->whereNull('first_viewed_at')->update(['first_viewed_at' => $now]) === 1;
        if (! $first) {
            return $quote;
        }

        $quote->first_viewed_at = $now;
        if (Quote::query()->whereKey($quote->id)->where('status', QuoteStatus::Sent->value)->update(['status' => QuoteStatus::Viewed->value]) === 1) {
            $quote->status = QuoteStatus::Viewed;
        }

        $quote->syncOriginal();

        $this->recordActivityAction->execute(
            kind: 'quote.viewed',
            subject: $quote,
            companyId: $quote->company_id,
            actorType: 'customer',
            summary: "Quote {$quote->number} viewed",
            payload: ['ip' => $ip],
        );

        return $quote;
    }
}
