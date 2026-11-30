<?php

declare(strict_types=1);

namespace App\Domain\Platform;

use RuntimeException;

/** A webhook URL Hometown will not deliver to; the message says why, in words a developer can act on. */
final class WebhookUrlRejected extends RuntimeException {}
