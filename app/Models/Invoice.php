<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToAppointment;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToCustomer;
use App\Models\Concerns\BelongsToQuote;
use App\Models\Concerns\BelongsToUser;
use App\Models\Concerns\HasAppointments;
use App\Models\Concerns\HasPayments;
use App\Models\Concerns\NumbersItsPaperwork;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

class Invoice extends Model
{
    use BelongsToAppointment;
    use BelongsToCompany;
    use BelongsToCustomer;
    use BelongsToQuote;
    use BelongsToUser;
    use HasAppointments;
    use HasPayments;
    use NumbersItsPaperwork;

    public const string STATUS_DRAFT = 'draft';

    public const string STATUS_ISSUED = 'issued';

    public const string STATUS_PAID = 'paid';

    public const string STATUS_VOID = 'void';

    protected $fillable = [
        'number', 'user_id', 'company_id', 'appointment_id',
        'quote_id', 'customer_id',
        'amount', 'currency', 'status',
        'issued_at', 'due_at', 'paid_at',
        'subtotal', 'tax', 'total', 'notes',
        'stripe_payment_intent_id',
    ];

    /** "INV-2026-0007": the business's seventh invoice this year. */
    public static function nextNumberFor(int $companyId): string
    {
        return self::nextPaperworkNumber('INV', $companyId);
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function isPayable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_ISSUED], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_VOID], true);
    }

    /**
     * What is still owed on these invoices, in cents, after any partial payment,
     * as Payments shows each one: the dashboard summed their totals, and counted
     * a $200 deposit on a $500 invoice both as collected and as still pending.
     */
    /** @param  Builder<self>  $invoices */
    public static function owedCents(Builder $invoices): int
    {
        return Typed::int($invoices->withWhatWasPaid()->get(['id', 'total'])->sum(fn (self $invoice): int => $invoice->owedOnIt()));
    }

    /** What is still owed on this one, in cents, loaded withWhatWasPaid(): the customer and the pro read the same figure. */
    public function owedOnIt(): int
    {
        return max(0, (int) round((float) $this->total * 100) - Typed::int($this->getAttribute('recorded_cents')));
    }

    /**
     * What the payments recorded against each invoice add up to, for owedOnIt().
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withWhatWasPaid(Builder $query): void
    {
        $query->withSum(['payments as recorded_cents' => static fn (Builder $payments): \Illuminate\Contracts\Database\Query\Builder => Payment::moneyOnly($payments)], 'amount_cents');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }
}
