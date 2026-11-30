<?php

declare(strict_types=1);

namespace App\Mail\Crm;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class QuoteApprovedMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Quote $quote,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Quote {$this->quote->number} was approved",
        );
    }

    public function content(): Content
    {
        $customer = $this->quote->customer;
        $signature = $this->quote->signature;

        return new Content(
            view: 'emails.crm.quote-approved',
            with: [
                'quote' => $this->quote,
                'customerName' => $customer->full_name ?? 'A customer',
                'totalFormatted' => '$'.number_format($this->quote->total_cents / 100, 2),
                'signedAt' => $signature?->signed_at,
                'quoteNumber' => $this->quote->number,
                'viewUrl' => url("/portal/contractor/quotes/{$this->quote->id}"),
            ],
        );
    }
}
