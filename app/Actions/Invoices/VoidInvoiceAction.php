<?php

declare(strict_types=1);

namespace App\Actions\Invoices;

use App\Models\Invoice;
use Illuminate\Validation\ValidationException;

final class VoidInvoiceAction
{
    public function execute(Invoice $invoice): Invoice
    {
        if ($invoice->status === Invoice::STATUS_VOID) {
            return $invoice;
        }

        if ($invoice->status === Invoice::STATUS_PAID) {
            throw ValidationException::withMessages([
                'invoice' => 'This invoice has been paid. Refund the payment before voiding it.',
            ]);
        }

        $invoice->update(['status' => Invoice::STATUS_VOID]);

        return $invoice->refresh();
    }
}
