<?php

declare(strict_types=1);

namespace App\Actions\Invoices;

use App\Actions\Gamification\AwardXpAction;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\XpSource;
use App\Events\Invoices\InvoicePaid;
use App\Exceptions\Domain\DomainException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * An invoice is paid: its status, and the money. What was not recorded yet (all of it, or the balance after a partial
 * payment) is recorded now, so Payments, the dashboard and the reports count it once. The pro's portal, the panel and a
 * payment that covers the total all mark it through here.
 */
final class MarkInvoicePaidAction
{
    /** @var array<string, mixed>|null the XP for being paid quickly, for the pro's toast */
    public ?array $lastXpReward = null;

    /** False when the invoice was already paid and nothing changed: a second click. */
    public bool $marked = false;

    public function __construct(
        private readonly AwardXpAction $awardXp,
    ) {}

    public function execute(Invoice $invoice, string $provider = 'manual', ?string $notes = null): Invoice
    {
        $this->lastXpReward = null;
        $this->marked = false;

        DB::transaction(fn () => $this->markPaid($invoice, $provider, $notes));

        if ($this->marked) {
            $paid = Invoice::query()->findOrFail($invoice->id);
            DB::afterCommit(static fn (): ?array => event(new InvoicePaid('invoice', $paid->id, (int) round((float) $paid->total * 100), (string) ($paid->currency ?? 'USD'))));
        }

        return $this->rewardAQuickPayment($invoice);
    }

    private function markPaid(Invoice $invoice, string $provider, ?string $notes): void
    {
        // One mark at a time: a second click waits here, then finds it paid and records nothing.
        $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
        if ($invoice->status === Invoice::STATUS_PAID) {
            return;
        }

        // A void invoice is owed nothing: marking it paid recorded money that never came in.
        if (! $invoice->isPayable()) {
            throw new DomainException('A void invoice can’t be marked paid.');
        }

        $invoice->update([
            'status' => Invoice::STATUS_PAID,
            'paid_at' => now(),
        ]);
        $this->marked = true;
        $this->recordTheBalance($invoice, $provider, $notes);
    }

    /** The money itself: the balance nobody recorded yet, how it was paid as the person marking it says. */
    private function recordTheBalance(Invoice $invoice, string $provider, ?string $notes): void
    {
        $recorded = (int) Payment::where('invoice_id', $invoice->id)->countsAsMoney()->sum('amount_cents');
        $balance = (int) round((float) $invoice->total * 100) - $recorded;
        if ($balance <= 0) {
            return;
        }

        Payment::create([
            'company_id' => $invoice->company_id,
            'customer_id' => $invoice->customer_id,
            'invoice_id' => $invoice->id,
            'provider' => $provider,
            'amount_cents' => $balance,
            'currency' => $invoice->currency ?? 'USD',
            'status' => PaymentStatus::Succeeded->value,
            'payment_type' => PaymentType::Final->value,
            'processed_at' => now(),
            'payload' => [
                'notes' => $notes ?? "Invoice {$invoice->number} marked paid",
                'customer_name' => Typed::filled(trim(($invoice->user->first_name ?? '').' '.($invoice->user->last_name ?? ''))),
                'recorded_by' => auth()->id(),
            ],
        ]);
    }

    /** An invoice paid within two days earns its pro XP. */
    private function rewardAQuickPayment(Invoice $invoice): Invoice
    {
        $invoice = $invoice->refresh()->load(['items', 'company.owner']);

        // Reward contractors who get paid promptly (under 48h from issue). Carbon 3 signs the
        // difference: paid_at->diffInHours(issued_at) is negative, and every payment passed.
        $issuedAt = $invoice->issued_at;
        $paidAt = $invoice->paid_at;
        $contractor = $invoice->company?->owner;
        if ($contractor !== null && $issuedAt !== null && $paidAt !== null && $issuedAt->diffInHours($paidAt) < 48) {
            $this->lastXpReward = $this->awardXp->execute(
                $contractor,
                XpSource::InvoicePaidQuick,
                null,
                ['source_id' => "invoice:{$invoice->id}"],
            );
        }

        return $invoice;
    }
}
