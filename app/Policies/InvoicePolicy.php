<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice) || $this->isRecipient($user, $invoice);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice) && ! $invoice->isTerminal();
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice) && $invoice->status === Invoice::STATUS_DRAFT;
    }

    public function markPaid(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice) && $invoice->isPayable();
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice) && ! $invoice->isTerminal();
    }

    public function pdf(User $user, Invoice $invoice): bool
    {
        return $this->ownsInvoice($user, $invoice) || $this->isRecipient($user, $invoice);
    }

    private function ownsInvoice(User $user, Invoice $invoice): bool
    {
        $companyIds = $user->companies()->pluck('id')->all();

        return in_array($invoice->company_id, $companyIds, true);
    }

    private function isRecipient(User $user, Invoice $invoice): bool
    {
        return $invoice->user_id === $user->id;
    }
}
