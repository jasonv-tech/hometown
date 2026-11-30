<?php

declare(strict_types=1);

namespace App\Mail\Platform;

use Illuminate\Mail\Mailables\Content;
use Override;

/** To the billing contact when the bank declined an automatic top-up: the top-up is paused until a new card. */
final class TopUpDeclinedMail extends CreditsMail
{
    public function content(): Content
    {
        return new Content(view: 'emails.platform.top-up-declined', with: [...$this->shared(), 'url' => route('portal.developer.billing')]);
    }

    #[Override]
    protected function headline(): string
    {
        return 'Your card was declined for an automatic top-up';
    }
}
