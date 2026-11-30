<?php

declare(strict_types=1);

namespace App\Listeners\Crm;

use App\Actions\Crm\RecordActivityAction;
use App\Events\Crm\CampaignSent;
use App\Events\Crm\ClientInviteConsumed;
use App\Events\Crm\ClientInviteSent;
use App\Events\Crm\DealWon;
use App\Events\Crm\ExpenseRecorded;
use App\Events\Crm\JobPhotoUploaded;
use App\Events\Crm\LeadConverted;
use App\Events\Crm\PaymentReceived;
use App\Events\Crm\QuoteApproved;
use App\Events\Crm\QuoteSent;
use App\Models\Customer;
use App\Models\Quote;
use Illuminate\Database\Eloquent\Model;

/** The CRM timeline lines no service writes itself: a deal won, a quote sent or approved, a payment, an invite, a campaign, a photo, an expense. */
final readonly class RecordActivityListener
{
    public function __construct(
        private RecordActivityAction $recordActivityAction, ) {}

    /** @return array<class-string, string> each event and the method the dispatcher calls for it, resolving the listener each time */
    public function subscribe(): array
    {
        return [
            LeadConverted::class => 'onLeadConverted',
            DealWon::class => 'onDealWon',
            QuoteSent::class => 'onQuoteSent',
            QuoteApproved::class => 'onQuoteApproved',
            PaymentReceived::class => 'onPaymentReceived',
            ClientInviteSent::class => 'onClientInviteSent',
            ClientInviteConsumed::class => 'onClientInviteConsumed',
            CampaignSent::class => 'onCampaignSent',
            JobPhotoUploaded::class => 'onJobPhotoUploaded',
            ExpenseRecorded::class => 'onExpenseRecorded',
        ];
    }

    public function onLeadConverted(LeadConverted $e): void
    {
        $this->recordActivityAction->execute(
            kind: 'deal.created_from_lead',
            subject: $e->deal,
            companyId: $e->deal->company_id,
            summary: "Deal created from lead #{$e->lead->id}",
            payload: ['lead_id' => $e->lead->id],
        );
    }

    public function onDealWon(DealWon $e): void
    {
        $customer = $this->customerOf($e->deal);
        if ($customer instanceof Customer) {
            $this->recordActivityAction->execute(
                kind: 'customer.deal_won',
                subject: $customer,
                companyId: $customer->company_id,
                summary: 'Won deal: '.$this->text($e->deal->getAttribute('title')),
                payload: ['deal_id' => $e->deal->id, 'value_cents' => $e->deal->getAttribute('value_cents')],
            );
        }
    }

    public function onQuoteSent(QuoteSent $e): void
    {
        $this->quoteLine($e->quote, 'quote.sent', 'sent');
    }

    public function onQuoteApproved(QuoteApproved $e): void
    {
        $this->quoteLine($e->quote, 'quote.approved', 'approved');
    }

    public function onPaymentReceived(PaymentReceived $e): void
    {
        $payment = $e->payment;
        if ($payment->customer instanceof Customer) {
            $this->recordActivityAction->execute(
                kind: 'payment.received',
                subject: $payment->customer,
                companyId: $payment->company_id,
                summary: 'Payment of $'.$this->dollars($payment->amount_cents).' received',
                payload: ['payment_id' => $payment->id, 'amount_cents' => $payment->amount_cents, 'provider' => $payment->provider],
            );
        }
    }

    public function onClientInviteSent(ClientInviteSent $e): void
    {
        $invite = $e->invite;
        $channel = $this->text($invite->getAttribute('channel_sent'));
        $this->recordActivityAction->execute(
            kind: 'invite.sent',
            subject: $invite,
            companyId: $invite->company_id,
            summary: "Client invite sent via {$channel}",
            payload: ['invite_id' => $invite->id, 'channel' => $channel],
        );
    }

    public function onClientInviteConsumed(ClientInviteConsumed $e): void
    {
        $invite = $e->invite;
        $this->recordActivityAction->execute(
            kind: 'invite.consumed',
            subject: $invite,
            companyId: $invite->company_id,
            summary: 'Client invite accepted',
            payload: ['invite_id' => $invite->id, 'consumed_by' => $invite->getAttribute('consumed_by_user_id')],
        );
    }

    public function onCampaignSent(CampaignSent $e): void
    {
        $campaign = $e->campaign;
        $sent = $campaign->getAttribute('count_sent');
        $this->recordActivityAction->execute(
            kind: 'campaign.sent',
            subject: $campaign,
            companyId: $campaign->company_id,
            summary: 'Campaign "'.$this->text($campaign->getAttribute('name')).'" sent to '.$this->text($sent).' recipients',
            payload: ['campaign_id' => $campaign->id, 'count_sent' => $sent],
        );
    }

    public function onJobPhotoUploaded(JobPhotoUploaded $e): void
    {
        $photo = $e->photo;
        $subject = $photo->getRelationValue('subject');
        $kind = $photo->kind?->value;
        $this->recordActivityAction->execute(
            kind: 'photo.uploaded',
            subject: $photo,
            companyId: $subject instanceof Model && is_int($subject->getAttribute('company_id')) ? $subject->getAttribute('company_id') : null,
            summary: 'Job photo uploaded ('.($kind ?? '').')',
            payload: ['photo_id' => $photo->id, 'kind' => $kind],
        );
    }

    public function onExpenseRecorded(ExpenseRecorded $e): void
    {
        $expense = $e->expense;
        $this->recordActivityAction->execute(
            kind: 'expense.recorded',
            subject: $expense,
            companyId: $expense->company_id,
            summary: 'Expense of $'.$this->dollars($expense->amount_cents).' recorded',
            payload: ['expense_id' => $expense->id, 'amount_cents' => $expense->amount_cents],
        );
    }

    private function quoteLine(Quote $quote, string $kind, string $what): void
    {
        $customer = $this->customerOf($quote);
        if ($customer instanceof Customer) {
            $this->recordActivityAction->execute(
                kind: $kind,
                subject: $customer,
                companyId: $quote->company_id,
                summary: 'Quote #'.$this->text($quote->getAttribute('number')).' '.$what,
                payload: ['quote_id' => $quote->id, 'total_cents' => $quote->getAttribute('total_cents')],
            );
        }
    }

    private function customerOf(Model $record): ?Customer
    {
        $customer = $record->getRelationValue('customer');

        return $customer instanceof Customer ? $customer : null;
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function dollars(int $cents): string
    {
        return number_format($cents / 100, 2);
    }
}
