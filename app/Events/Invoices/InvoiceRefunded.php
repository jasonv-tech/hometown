<?php

declare(strict_types=1);

namespace App\Events\Invoices;

use Illuminate\Foundation\Events\Dispatchable;

/** A paid invoice was refunded, in full or in part: what the customer still paid after it. */
final readonly class InvoiceRefunded
{
    use Dispatchable;

    public function __construct(public string $invoiceType, public int $invoiceId, public int $keptCents = 0) {}
}
