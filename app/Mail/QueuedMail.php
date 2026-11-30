<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** An email that goes out through the queue, with the models it names reloaded when it is sent. */
abstract class QueuedMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;
}
