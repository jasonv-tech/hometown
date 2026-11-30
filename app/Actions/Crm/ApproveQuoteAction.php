<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Actions\Crm\Concerns\AnswersAQuote;
use App\Enums\QuoteStatus;
use App\Events\Crm\QuoteApproved;
use App\Mail\Crm\QuoteApprovedMail;
use App\Models\Quote;
use App\Models\QuoteSignature;
use App\Services\Crm\SignatureService;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;
use Throwable;

/** $signatureData is empty when the customer approves from the portal, and */
final readonly class ApproveQuoteAction
{
    use AnswersAQuote;

    public function __construct(
        private RecordActivityAction $recordActivityAction,
        private SignatureService $signatures,
    ) {}

    /**
     * $signatureData is empty when the customer approves from the portal, and carries signed_by_name, signed_by_email
     * and the signature image (a PNG data URI) when they sign on the public page. The public page stored the signature
     * and then created it a second time here, so every signed approval answered 500 on the unique quote_id.
     *
     * @param  array<string, mixed>  $signatureData
     */
    public function execute(Quote $quote, array $signatureData, ?string $ip = null, ?string $ua = null): Quote
    {
        $ua = $ua === null ? null : mb_substr($ua, 0, 255);
        $signature = null;

        try {
            $quote = DB::transaction(function () use ($quote, $signatureData, $ip, $ua, &$signature): Quote {
                // Two taps, or the page open in two tabs: the second waits here
                // and then finds the quote already approved.
                $quote = Quote::query()->lockForUpdate()->findOrFail($quote->id);
                $this->assertCustomerCanAnswer($quote, QuoteStatus::Approved);

                $quote->update([
                    'status' => QuoteStatus::Approved->value,
                    'approved_at' => now(),
                    'approved_ip' => $ip,
                    'approved_user_agent' => $ua,
                ]);

                if (isset($signatureData['image'])) {
                    $signature = $this->signatures->persist(
                        $quote, Typed::string($signatureData['image']), Typed::string($signatureData['signed_by_name'] ?? null), Typed::stringOrNull($signatureData['signed_by_email'] ?? null), $ip, $ua,
                    );
                }

                $this->recordActivityAction->execute(
                    kind: 'quote.approved',
                    subject: $quote,
                    companyId: $quote->company_id,
                    actorType: 'customer',
                    summary: $signature instanceof QuoteSignature ? "Quote {$quote->number} approved and signed" : "Quote {$quote->number} approved",
                    payload: ['ip' => $ip, 'total_cents' => $quote->total_cents],
                );

                return $quote;
            });
        } catch (Throwable $throwable) {
            if ($signature instanceof QuoteSignature) {
                $this->signatures->discard($signature);
            }

            throw $throwable;
        }

        // After the commit: a listener must not run with the row still locked, or for an approval that rolled back, and
        // the approval stands if one fails. The CRM's automation rules, which could text the pro, were never registered
        // as listeners (bootstrap/providers.php).
        $this->announce(new QuoteApproved($quote));
        $this->tellThePro($quote, new QuoteApprovedMail($quote));

        return $quote;
    }

    /** The customer's answer is saved; a listener that fails is reported, not shown to them. */
    private function announce(object $event): void
    {
        try {
            event($event);
        } catch (Throwable $throwable) {
            report($throwable);
        }
    }
}
