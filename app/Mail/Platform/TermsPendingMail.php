<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use App\Models\Platform\ApiTenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Date;

/** To the owner of an account with live keys that has not accepted the API Terms in force; "updated" only to one that accepted an earlier version. */
final class TermsPendingMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /** @param array{terms: string, dpa: string, subprocessors: string, privacy_mx: string} $links */
    public function __construct(public readonly ApiTenant $tenant, public readonly string $version, public readonly string $graceEnds, public readonly array $links) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline());
    }

    public function content(): Content
    {
        return new Content(view: 'emails.platform.terms-pending', with: [
            'headline' => $this->headline(),
            'account' => (string) $this->tenant->name,
            'dated' => Date::parse($this->version, 'UTC')->format('F j, Y'),
            'graceEnds' => $this->graceEnds,
            'termsUrl' => $this->links['terms'],
            'dpaUrl' => $this->links['dpa'],
            'url' => route('portal.developer'),
        ]);
    }

    private function headline(): string
    {
        return $this->tenant->terms_version === null ? 'Accept the Estimate API Terms' : 'Accept the updated Estimate API Terms';
    }
}
