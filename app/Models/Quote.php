<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Models\Concerns\BelongsToAppointment;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToCreatedBy;
use App\Models\Concerns\BelongsToCustomer;
use App\Models\Concerns\BelongsToDeal;
use App\Models\Concerns\BelongsToInvoice;
use App\Models\Concerns\HasActivities;
use App\Models\Concerns\HasNotes;
use App\Models\Concerns\HasPayments;
use App\Models\Concerns\NumbersItsPaperwork;
use App\Support\Timezone;
use App\Support\Typed;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Override;

class Quote extends AbstractModel
{
    use BelongsToAppointment;
    use BelongsToCompany;
    use BelongsToCreatedBy;
    use BelongsToCustomer;
    use BelongsToDeal;
    use BelongsToInvoice;
    use HasActivities;
    use HasNotes;
    use HasPayments;
    use NumbersItsPaperwork;

    protected $fillable = [
        'company_id', 'customer_id', 'deal_id', 'appointment_id', 'invoice_id',
        'number', 'status', 'currency',
        'subtotal_cents', 'discount_cents', 'tax_cents', 'total_cents', 'deposit_cents',
        'tax_rate', 'valid_until', 'terms', 'internal_notes',
        'sent_at', 'first_viewed_at', 'approved_at', 'declined_at', 'expired_at', 'converted_at',
        'approval_token', 'created_by_user_id',
        'approved_ip', 'approved_user_agent',
    ];

    /** "Q-2026-0007": the business's seventh quote this year, numbered the way its invoices are. */
    public static function nextNumberFor(int $companyId): string
    {
        return self::nextPaperworkNumber('Q', $companyId);
    }

    /**
     * "Valid until September 30" means all of September 30 in the business time zone. The date alone was compared with
     * the clock, so the quote expired at midnight UTC the night before: 7 p.m. on September 29 in Mississippi, while
     * the page still said "expires today".
     */
    public function hasExpired(): bool
    {
        if ($this->status === QuoteStatus::Expired) {
            return true;
        }

        return $this->validUntilDay()?->endOfDay()->isPast() ?? false;
    }

    /** Days the customer has left to approve, in the business time zone: 0 on the last day. */
    public function daysLeftToApprove(): ?int
    {
        $lastDay = $this->validUntilDay();

        return $lastDay instanceof CarbonImmutable ? (int) round(today()->diffInDays($lastDay, false)) : null;
    }

    /**
     * Where the quote stands for the customer: draft (not sent yet), open,
     * approved, declined or expired. A converted quote was approved.
     */
    public function customerState(): string
    {
        return match (true) {
            $this->status === QuoteStatus::Draft => 'draft',
            in_array($this->status, [QuoteStatus::Approved, QuoteStatus::Converted], true) => 'approved',
            $this->status === QuoteStatus::Declined => 'declined',
            $this->hasExpired() => 'expired',
            default => 'open',
        };
    }

    public function recalculateTotals(): void
    {
        $subtotal = $this->items->sum('line_total_cents');
        $taxable = $this->items->where('taxable', true)->sum('line_total_cents');
        $taxCents = (int) round(Typed::float($taxable) * (float) $this->tax_rate);

        $this->update([
            'subtotal_cents' => $subtotal,
            'tax_cents' => $taxCents,
            'total_cents' => Typed::int($subtotal) - $this->discount_cents + $taxCents,
        ]);
    }

    /** @return HasMany<QuoteItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('sort_order');
    }

    /** @return HasOne<QuoteSignature, $this> */
    public function signature(): HasOne
    {
        return $this->hasOne(QuoteSignature::class);
    }

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (Quote $quote): void {
            // One way to number a quote, whichever screen or app made it.
            if (($quote->number ?? '') === '') {
                $quote->number = ($quote->company_id ?? 0) !== 0 ? self::nextNumberFor((int) $quote->company_id) : 'Q-'.strtoupper(Str::random(8));
            }

            if ((($quote->approval_token ?? '') === '')) {
                $quote->approval_token = Str::random(64);
            }
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'tax_cents' => 'integer',
            'total_cents' => 'integer',
            'deposit_cents' => 'integer',
            'tax_rate' => 'decimal:4',
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'first_viewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'declined_at' => 'datetime',
            'expired_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    private function validUntilDay(): ?CarbonImmutable
    {
        return $this->valid_until === null ? null : CarbonImmutable::parse($this->valid_until->toDateString(), Timezone::BUSINESS);
    }
}
