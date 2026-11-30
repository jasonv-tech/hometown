<?php

declare(strict_types=1);

namespace App\Mail\Ops;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A nightly billing reconciliation found a difference: Stripe's meter against the batches, or the ledger against its lots. */
final class BillingReconciliationAlertMail extends Mailable
{
    use Queueable;

    /** @param list<array<string, int|string>> $gaps */
    public function __construct(
        public readonly string $check,
        public readonly string $day,
        public readonly array $gaps,
        public readonly int $staleHolds = 0,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->check === 'meter'
            ? "[Hometown ops] Stripe's meter differs from the ledger for {$this->day}"
            : "[Hometown ops] The credit ledger does not add up ({$this->day})");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ops.billing-reconciliation', with: ['check' => $this->check, 'day' => $this->day, 'gaps' => $this->gaps, 'staleHolds' => $this->staleHolds]);
    }
}
