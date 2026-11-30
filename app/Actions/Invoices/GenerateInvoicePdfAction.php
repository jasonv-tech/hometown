<?php

declare(strict_types=1);

namespace App\Actions\Invoices;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

final class GenerateInvoicePdfAction
{
    public function execute(Invoice $invoice): Response
    {
        $invoice->loadMissing(['items', 'user', 'company', 'appointment.listing']);

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->setPaper('letter');

        return $pdf->download("{$invoice->number}.pdf");
    }
}
