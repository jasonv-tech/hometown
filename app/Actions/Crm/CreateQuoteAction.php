<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use App\Models\QuoteItem;
use Illuminate\Support\Facades\DB;

final readonly class CreateQuoteAction
{
    public function __construct(
        private RecordActivityAction $recordActivityAction,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $items
     */
    public function execute(array $data, array $items = []): Quote
    {
        return DB::transaction(function () use ($data, $items): Quote {
            $data['status'] ??= QuoteStatus::Draft->value;
            $quote = new Quote;
            $quote->fill($data)->save();

            foreach ($items as $i => $item) {
                $item['quote_id'] = $quote->id;
                $item['sort_order'] ??= $i;
                (new QuoteItem)->fill($item)->save();
            }

            $quote->load('items');
            $quote->recalculateTotals();

            $this->recordActivityAction->execute(
                kind: 'quote.created',
                subject: $quote,
                companyId: $quote->company_id,
                actorUserId: $quote->created_by_user_id,
                actorType: 'user',
                summary: "Quote {$quote->number} created for \${$this->formatCents($quote->total_cents)}",
            );

            return $quote;
        });
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
