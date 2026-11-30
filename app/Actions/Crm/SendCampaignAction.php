<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Contracts\Services\EmailProviderContract;
use App\Contracts\Services\SmsServiceContract;
use App\Enums\CampaignStatus;
use App\Events\Crm\CampaignSent;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Support\Typed;
use App\Support\UnsubscribeToken;
use Throwable;

final readonly class SendCampaignAction
{
    public function __construct(
        private BuildCampaignAudienceAction $buildCampaignAudienceAction,
        private RecordActivityAction $recordActivityAction,
        private EmailProviderContract $emailProvider,
        private SmsServiceContract $smsProvider,
    ) {}

    public function execute(Campaign $campaign): void
    {
        // Atomically claim the campaign: only the caller whose UPDATE actually flips a sendable row proceeds. Without
        // this, two concurrent sends (a scheduled run + a manual send, or a retried job) both pass a plain status check
        // and blast every recipient twice.
        $claimed = Campaign::whereKey($campaign->id)
            ->whereIn('status', [CampaignStatus::Draft->value, CampaignStatus::Scheduled->value])
            ->update([
                'status' => CampaignStatus::Sending->value,
                'started_at' => now(),
            ]);
        if ($claimed === 0) {
            return;
        }

        $campaign->refresh();

        $this->buildCampaignAudienceAction->execute($campaign);

        $recipients = $campaign->recipients()->where('status', 'pending')->get();
        $sent = 0;

        foreach ($recipients as $recipient) {
            try {
                // Marks the recipient 'sent' on success, so a crash-and-retry
                // skips already-delivered recipients (they leave the 'pending'
                // filter above).
                $this->sendToRecipient($campaign, $recipient);
                $sent++;
            } catch (Throwable $e) {
                $recipient->update([
                    'status' => 'failed',
                    'event_payload' => ['error' => substr($e->getMessage(), 0, 500)],
                ]);
            }
        }

        $campaign->update([
            'status' => CampaignStatus::Sent->value,
            'finished_at' => now(),
            'count_sent' => $sent,
        ]);

        $this->recordActivityAction->execute(
            kind: 'campaign.sent',
            subject: $campaign,
            companyId: $campaign->company_id,
            summary: "Campaign \"{$campaign->name}\" sent to {$sent} recipients",
            payload: ['sent' => $sent, 'total' => $recipients->count()],
        );

        event(new CampaignSent($campaign));
    }

    private function sendToRecipient(Campaign $campaign, CampaignRecipient $recipient): void
    {
        $customer = $recipient->customer;
        $vars = [
            'first_name' => $customer->first_name ?? 'there',
            'last_name' => $customer->last_name ?? '',
            'company_name' => $campaign->company->name ?? 'Hometown',
        ];

        $this->sendTheEmail($campaign, $recipient, $vars);

        $this->sendTheText($campaign, $recipient, $vars);

        $recipient->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * The campaign's email, with its merge fields filled and an unsubscribe line.
     *
     * @param  array{first_name: string, last_name: string, company_name: string}  $vars
     */
    private function sendTheEmail(Campaign $campaign, CampaignRecipient $recipient, array $vars): void
    {
        if ($campaign->channel->requiresEmail() && (($recipient->email ?? '') !== '') && ($campaign->emailTemplate !== null)) {
            $body = $campaign->emailTemplate->render($vars);
            $subject = $campaign->emailTemplate->subject_line ?? $campaign->name;
            foreach ($vars as $k => $v) {
                $subject = str_replace('{{'.$k.'}}', (string) $v, $subject);
            }

            // Every campaign email can be left with one click: the link for
            // the reader, the headers for Gmail and Yahoo's unsubscribe button
            // (RFC 8058), both signed for this customer only.
            $unsubscribeUrl = route('email.unsubscribe', UnsubscribeToken::for((int) $recipient->customer_id));
            $body .= '<p style="margin-top:32px;font-size:12px;color:#737373">Don\'t want these emails? '
                .'<a href="'.e($unsubscribeUrl).'" style="color:#737373">Unsubscribe</a>.</p>';

            $this->emailProvider->send(
                to: Typed::string($recipient->email),
                subject: $subject,
                htmlBody: $body,
                companyId: $campaign->company_id,
                subjectType: 'campaign',
                subjectId: $campaign->id,
                headers: [
                    'List-Unsubscribe' => '<'.$unsubscribeUrl.'>',
                    'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
                ],
            );
        }
    }

    /**
     * The campaign's text, with its merge fields filled.
     *
     * @param  array{first_name: string, last_name: string, company_name: string}  $vars
     */
    private function sendTheText(Campaign $campaign, CampaignRecipient $recipient, array $vars): void
    {
        if ($campaign->channel->requiresSms() && (($recipient->phone_e164 ?? '') !== '') && ($campaign->smsTemplate !== null)) {
            $body = $campaign->smsTemplate->render($vars);

            $this->smsProvider->send(
                to: Typed::string($recipient->phone_e164),
                body: $body,
                companyId: $campaign->company_id,
                subjectType: 'campaign',
                subjectId: $campaign->id,
            );
        }
    }
}
