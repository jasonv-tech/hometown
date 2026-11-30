<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Invoice;
use App\Support\EmailDate;
use App\Support\Typed;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** The pro's invoice, in the customer's inbox, with the PDF a click away. */
final class InvoiceIssuedMail extends QueuedMail
{
    /** How long the PDF link in the email keeps working. */
    private const int LINK_DAYS = 120;

    public function __construct(public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        $company = $this->invoice->company;
        $replyTo = $company?->replyToAddress();

        return new Envelope(
            replyTo: ($replyTo ?? '') !== '' ? [new Address(($replyTo ?? ''), (string) $company?->name)] : [],
            subject: "Invoice {$this->invoice->number} from {$company?->name}",
        );
    }

    public function content(): Content
    {
        $invoice = $this->invoice->loadMissing(['company', 'items', 'user']);

        return new Content(
            view: 'emails.invoices.issued',
            with: [
                'firstName' => Typed::filled($invoice->user?->first_name) ?? 'there',
                'companyName' => $invoice->company->name ?? 'Your pro',
                'number' => $invoice->number,
                'total' => '$'.number_format((float) $invoice->total, 2),
                'dueOn' => $invoice->due_at !== null ? EmailDate::day($invoice->due_at) : null,
                'items' => $invoice->items,
                'notes' => $invoice->notes,
                // A reply reaches the business only when it has an address to take it.
                'canReply' => filled($invoice->company?->replyToAddress()),
                'pdfUrl' => URL::temporarySignedRoute('invoices.pdf.link', now()->addDays(self::LINK_DAYS), ['invoice' => $invoice->id]),
                // Without the address in the link, where logs and click tracking would keep it.
                'setPasswordUrl' => route('password.request'),
            ],
        );
    }
}
