<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Actions\Invoices\GenerateInvoicePdfAction;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Response;

/**
 * The invoice PDF behind the link in the invoice email. The link is signed, so
 * the customer opens it without an account; nothing else reaches this route.
 */
final class InvoicePdfLinkController extends Controller
{
    public function __invoke(Invoice $invoice, GenerateInvoicePdfAction $pdf): Response
    {
        abort_if($invoice->status === Invoice::STATUS_VOID, 410, 'This invoice was voided.');

        return $pdf->execute($invoice);
    }
}
