<?php

declare(strict_types=1);

namespace App\Mail\Ops;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent right away, not queued: it reports that the queue is failing.
 */
final class FailedJobsAlertMail extends Mailable
{
    use Queueable;

    /**
     * @param  list<array{uuid: string, queue: string, failed_at: string, error: string}>  $failures
     */
    public function __construct(
        public readonly int $newFailures,
        public readonly int $total,
        public readonly array $failures,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: sprintf('[Hometown ops] %d new failed job(s)', $this->newFailures));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.ops.failed-jobs');
    }
}
