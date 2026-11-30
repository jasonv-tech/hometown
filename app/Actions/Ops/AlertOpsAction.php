<?php

declare(strict_types=1);

namespace App\Actions\Ops;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Something the team has to act on: always in the ops log, and by mail when ops.alert_email is set. */
final readonly class AlertOpsAction
{
    /** @param array<string, mixed> $context */
    public function execute(string $message, array $context, Mailable $mail): void
    {
        Log::channel('ops')->error($message, $context);
        $to = config('ops.alert_email');
        if (is_string($to) && $to !== '') {
            Mail::to($to)->send($mail);
        }
    }
}
