<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Concerns\BelongsToAppointment;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToCustomer;
use App\Models\Concerns\BelongsToInvoice;
use App\Models\Concerns\BelongsToQuote;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Override;
use stdClass;

/** A payment a business took, or one a billing customer made for the Estimate API. */
class Payment extends AbstractModel
{
    use BelongsToAppointment;
    use BelongsToCompany;
    use BelongsToCustomer;
    use BelongsToInvoice;
    use BelongsToQuote;

    protected $fillable = [
        'company_id', 'customer_id', 'invoice_id', 'quote_id', 'appointment_id',
        'provider', 'provider_payment_id', 'provider_customer_id',
        'amount_cents', 'currency', 'status', 'payment_type',
        'method_brand', 'method_last4',
        'processed_at', 'payload',
    ];

    /**
     * Money a business took in, in cents: payments net of refunds by the day they came in, and the part of an
     * invoice marked paid that no payment accounts for. Payments, the dashboard and the panel all read this.
     */
    public static function collectedCents(?int $companyId, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null): int
    {
        $payments = self::query()
            ->when($companyId !== null, static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->where('company_id', $companyId))
            ->countsAsMoney()
            ->when($from, static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereRaw('COALESCE(processed_at, created_at) >= ?', [$from]))
            ->when($to, static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->whereRaw('COALESCE(processed_at, created_at) <= ?', [$to]))
            ->sum('amount_cents');

        return self::paidByHand($companyId, $from, $to)->reduce(static fn (int $total, object $row): int => $total + $row->cents, is_numeric($payments) ? (int) $payments : 0);
    }

    /**
     * For each invoice marked paid, the part its payments leave out, by the day it was marked paid. Only money
     * in counts: a refund is its own negative row, and counted here too it would come back as paid by hand.
     *
     * @return Collection<int, stdClass&object{paid_at: string|null, cents: int}>
     */
    public static function paidByHand(?int $companyId, ?DateTimeInterface $from = null, ?DateTimeInterface $to = null): Collection
    {
        $recorded = '(SELECT COALESCE(SUM(p.amount_cents), 0) FROM payments p WHERE p.invoice_id = invoices.id AND p.amount_cents > 0 AND p.status IN (?, ?, ?))';
        $statuses = [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value, PaymentStatus::Refunded->value];

        return Invoice::query()
            ->when($companyId !== null, static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->where('company_id', $companyId))
            ->where('status', Invoice::STATUS_PAID)
            ->when($from, static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->where('paid_at', '>=', $from))
            ->when($to, static fn (Builder $q): \Illuminate\Contracts\Database\Query\Builder => $q->where('paid_at', '<=', $to))
            ->whereRaw("ROUND(invoices.total * 100) > {$recorded}", $statuses)
            ->selectRaw("invoices.paid_at, ROUND(invoices.total * 100) - {$recorded} AS cents", $statuses)
            ->toBase()
            ->get()
            ->map(static fn (stdClass $row): object => (object) [
                'paid_at' => is_string($row->paid_at) ? $row->paid_at : null,
                'cents' => is_numeric($row->cents) ? (int) $row->cents : 0,
            ]);
    }

    /**
     * The same rows for a query a relation hands over, such as an invoice's payments summed in withSum().
     *
     * @param  Builder<*>  $query
     * @return Builder<*>
     */
    public static function moneyOnly(Builder $query): Builder
    {
        $query->getQuery()->whereNotNull('company_id')->whereIn('status', [
            PaymentStatus::Succeeded->value,
            PaymentStatus::PartiallyRefunded->value,
            PaymentStatus::Refunded->value,
        ]);

        return $query;
    }

    /**
     * The rows that add up to money a business took: payments that went through, including ones later
     * refunded, and each refund as its own negative row. What a billing customer pays for the Estimate
     * API has no company and is never counted.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function countsAsMoney(Builder $query): Builder
    {
        self::moneyOnly($query);

        return $query;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'payment_type' => PaymentType::class,
            'amount_cents' => 'integer',
            'processed_at' => 'datetime',
            'payload' => 'array',
        ];
    }
}
