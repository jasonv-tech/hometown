<?php

declare(strict_types=1);

namespace App\Actions\Crm\Concerns;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/** The customer's yes or no to a quote: when they may still give it, and how the pro hears it. */
trait AnswersAQuote
{
    /**
     * The pro hears the customer's answer at the business address, or at the
     * owner's own when the business has none.
     */
    private function tellThePro(Quote $quote, Mailable $mail): void
    {
        $to = $quote->company?->replyToAddress();
        if ($to === null) {
            return;
        }

        try {
            Mail::to($to)->queue($mail);
        } catch (Throwable $throwable) {
            report($throwable);
        }
    }

    /**
     * The customer reads these messages, on the public page and in the portal,
     * instead of "Cannot transition quote from approved to approved".
     */
    private function assertCustomerCanAnswer(Quote $quote, QuoteStatus $answer): void
    {
        $refusal = match ($quote->customerState()) {
            'approved' => 'This quote was already approved.',
            'declined' => 'This quote was already declined.',
            'expired' => $quote->valid_until === null
                ? 'This quote has expired.'
                : 'This quote expired on '.$quote->valid_until->format('F j, Y').'.',
            default => null,
        };

        if ($refusal !== null) {
            throw ValidationException::withMessages(['status' => $refusal]);
        }

        $this->assertTransition($quote, $answer);
    }

    private function assertTransition(Quote $quote, QuoteStatus $next): void
    {
        if (! $quote->status->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'status' => "Cannot transition quote from {$quote->status->value} to {$next->value}",
            ]);
        }
    }
}
