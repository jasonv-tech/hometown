<?php

declare(strict_types=1);

namespace App\Mail\Crm;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class QuoteDeclinedMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Quote $quote,
        public readonly ?string $declineReason = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Quote {$this->quote->number} was declined",
        );
    }

    public function content(): Content
    {
        $customer = $this->quote->customer;

        return new Content(
            view: 'emails.crm.quote-declined',
            with: [
                'quote' => $this->quote,
                'customerName' => $customer->full_name ?? 'A customer',
                'quoteNumber' => $this->quote->number,
                'declineReason' => $this->declineReason,
                'viewUrl' => url("/portal/contractor/quotes/{$this->quote->id}"),
            ],
        );
    }
}
