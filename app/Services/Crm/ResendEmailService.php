<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Contracts\Services\EmailProviderContract;
use App\Models\Customer;
use App\Models\EmailMessage;
use App\Support\Typed;
use Illuminate\Support\Facades\Http;
use Override;

class ResendEmailService implements EmailProviderContract
{
    #[Override]
    public function send(
        string $to,
        string $subject,
        string $htmlBody,
        ?string $from = null,
        ?int $companyId = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $headers = [],
    ): EmailMessage {
        $from ??= config('mail.from.address', 'noreply@wfskills.com');

        $response = Http::withToken(Typed::string(config('services.resend.key')))
            ->post('https://api.resend.com/emails', array_filter([
                'from' => $from,
                'to' => [$to],
                'subject' => $subject,
                'html' => $htmlBody,
                'headers' => $headers === [] ? null : $headers,
            ], fn (array|string|null $value): bool => $value !== null));

        $providerId = $response->json('id');

        return EmailMessage::create([
            'company_id' => $companyId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'to' => $to,
            'from' => $from,
            'provider_message_id' => $providerId,
            'status' => $response->successful() ? 'sent' : 'failed',
            'direction' => 'outbound',
            'subject_line' => $subject,
            'body' => $htmlBody,
        ]);
    }

    #[Override]
    public function handleWebhook(array $payload): void
    {
        $type = Typed::string($payload['type'] ?? '');
        $data = Typed::keyed($payload['data'] ?? []);
        $messageId = Typed::filled($data['email_id'] ?? null);

        if ($messageId === null) {
            return;
        }

        $email = EmailMessage::where('provider_message_id', $messageId)->first();
        if (($email === null)) {
            return;
        }

        $history = $email->event_history ?? [];
        $history[] = [
            'type' => $type,
            'at' => now()->toISOString(),
            'data' => $data,
        ];

        $statusMap = [
            'email.delivered' => 'delivered',
            'email.opened' => 'opened',
            'email.clicked' => 'clicked',
            'email.bounced' => 'bounced',
            'email.complained' => 'complained',
        ];

        $email->update([
            'status' => $statusMap[$type] ?? $email->status,
            'event_history' => $history,
        ]);

        if ($type === 'email.complained') {
            Customer::where('email', $email->to)
                ->update(['email_opt_in' => false]);
        }
    }
}
