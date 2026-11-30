<?php

declare(strict_types=1);

namespace App\Events\Invoices;

use Illuminate\Foundation\Events\Dispatchable;

/** An invoice was paid in full: a CRM invoice (invoice) or one the app keeps (app_invoice). */
final readonly class InvoicePaid
{
    use Dispatchable;

    public function __construct(public string $invoiceType, public int $invoiceId, public int $totalCents, public string $currency) {}
}
