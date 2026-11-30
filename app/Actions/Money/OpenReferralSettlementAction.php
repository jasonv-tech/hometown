<?php

declare(strict_types=1);

namespace App\Actions\Money;

use App\Models\AppInvoice;
use App\Models\AppJob;
use App\Models\Invoice;
use App\Models\JobReferral;
use App\Models\Money\ReferralSettlement;
use Illuminate\Support\Facades\DB;

/**
 * An invoice of a referred job was paid: the pro who did the job owes the referrer the agreed commission, due a
 * week later. Once per referral, however many times the invoice is marked paid.
 */
final readonly class OpenReferralSettlementAction
{
    private const int DUE_DAYS = 7;

    public function execute(string $invoiceType, int $invoiceId, int $totalCents, string $currency): ?ReferralSettlement
    {
        $referral = $this->referralOf($invoiceType, $invoiceId);
        if (! $referral instanceof JobReferral || $referral->commission_agreed_at === null || (int) $referral->commission_bps <= 0) {
            return null;
        }

        return DB::transaction(static function () use ($referral, $invoiceType, $invoiceId, $totalCents, $currency): ReferralSettlement {
            $settlement = ReferralSettlement::query()->firstOrCreate(['job_referral_id' => $referral->id], [
                'invoice_type' => $invoiceType, 'invoice_id' => $invoiceId, 'payer_user_id' => $referral->to_user_id, 'payee_user_id' => $referral->from_user_id,
                'amount_cents' => ReferralSettlement::amountFor($totalCents, (int) $referral->commission_bps), 'currency' => strtoupper($currency),
                'status' => 'due', 'due_at' => now()->addDays(self::DUE_DAYS),
            ]);
            $referral->forceFill(['settlement_status' => $settlement->status])->save();

            return $settlement;
        });
    }

    private function referralOf(string $invoiceType, int $invoiceId): ?JobReferral
    {
        $appointmentId = match ($invoiceType) {
            'invoice' => Invoice::query()->whereKey($invoiceId)->value('appointment_id'),
            'app_invoice' => AppJob::query()->where('client_id', AppInvoice::query()->whereKey($invoiceId)->value('job_client_id'))->value('appointment_id'),
            default => null,
        };

        return is_numeric($appointmentId) ? JobReferral::query()->where('appointment_id', (int) $appointmentId)->where('status', JobReferral::STATUS_CLAIMED)->first() : null;
    }
}
