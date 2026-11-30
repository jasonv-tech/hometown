<?php

declare(strict_types=1);

namespace App\Mail\Crm;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class QuoteSentMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Quote $quote,
    ) {}

    public function envelope(): Envelope
    {
        $companyName = $this->quote->company->name ?? 'Hometown Workforce';
        $replyTo = $this->quote->company?->replyToAddress();

        return new Envelope(
            replyTo: ($replyTo ?? '') !== '' ? [new Address(($replyTo ?? ''), $companyName)] : [],
            subject: "You have a new quote from {$companyName}",
        );
    }

    public function content(): Content
    {
        $customer = $this->quote->customer;

        return new Content(
            view: 'emails.crm.quote-sent',
            with: [
                'quote' => $this->quote,
                'customerName' => $customer->first_name ?? 'there',
                'companyName' => $this->quote->company->name ?? 'Hometown Workforce',
                'quoteNumber' => $this->quote->number,
                'totalFormatted' => '$'.number_format($this->quote->total_cents / 100, 2),
                'items' => $this->quote->items,
                'validUntil' => $this->quote->valid_until,
                'approveUrl' => url("/q/{$this->quote->approval_token}"),
            ],
        );
    }
}
