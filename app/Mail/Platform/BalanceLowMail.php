<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use App\Models\Platform\ApiTenant;
use Illuminate\Mail\Mailables\Content;
use Override;

/** To the billing contact when live credits fall to 20% of what the lots in force held, and again at zero. */
final class BalanceLowMail extends CreditsMail
{
    public function __construct(ApiTenant $tenant, int $remaining, public readonly bool $exhausted)
    {
        parent::__construct($tenant, $remaining);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.platform.balance-low', with: [...$this->shared(), 'exhausted' => $this->exhausted, 'url' => route('portal.developer')]);
    }

    #[Override]
    protected function headline(): string
    {
        return $this->exhausted ? 'Your Estimate API credits ran out' : 'Your Estimate API credits are running low';
    }
}
