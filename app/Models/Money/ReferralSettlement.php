<?php

declare(strict_types=1);

namespace App\Models\Money;

use App\Models\JobReferral;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The commission a pro owes the pro who referred a job, once its invoice is paid: one per referral, due a week
 * after the payment, void if the invoice is refunded first.
 *
 * @property int $id
 * @property int $job_referral_id
 * @property string $invoice_type
 * @property int $invoice_id
 * @property int $payer_user_id
 * @property int $payee_user_id
 * @property int $amount_cents
 * @property string $currency
 * @property string|null $method
 * @property string $status
 * @property string|null $stripe_checkout_session_id
 * @property Carbon $due_at
 * @property Carbon|null $settled_at
 * @property Carbon|null $voided_at
 */
class ReferralSettlement extends Model
{
    protected $fillable = [
        'job_referral_id', 'invoice_type', 'invoice_id', 'payer_user_id', 'payee_user_id', 'amount_cents', 'currency', 'method', 'status',
        'stripe_checkout_session_id', 'stripe_transfer_id', 'due_at', 'settled_at', 'voided_at',
    ];

    /** The commission on an invoice total, rounded half up to the cent. */
    public static function amountFor(int $totalCents, int $commissionBps): int
    {
        return intdiv($totalCents * $commissionBps + 5000, 10000);
    }

    /**
     * A pro's settlements, newest first, as the portal and the app list them: what they owe, or are owed, and when.
     *
     * @return list<array{id: int, owe: bool, amount_cents: int, currency: string, status: string, due_at: string, settled_at: string|null}>
     */
    public static function listFor(User $pro): array
    {
        return array_values(self::query()
            ->where(static fn (Builder $q): Builder => $q->where('payer_user_id', $pro->id)->orWhere('payee_user_id', $pro->id))
            ->latest('id')->limit(50)->get()
            ->map(static fn (self $s): array => [
                'id' => $s->id, 'owe' => $s->payer_user_id === $pro->id, 'amount_cents' => $s->amount_cents, 'currency' => $s->currency,
                'status' => $s->status, 'due_at' => $s->due_at->toIso8601String(), 'settled_at' => $s->settled_at?->toIso8601String(),
            ])->all());
    }

    /** @return BelongsTo<JobReferral, $this> */
    public function referral(): BelongsTo
    {
        return $this->belongsTo(JobReferral::class, 'job_referral_id');
    }

    #[Override]
    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'due_at' => 'datetime', 'settled_at' => 'datetime', 'voided_at' => 'datetime'];
    }
}
