<?php

declare(strict_types=1);

namespace App\Enums\Platform;

/** A live key calls the model and spends credits; a test key answers from the sandbox for free. */
enum ApiKeyEnvironment: string
{
    case Live = 'live';
    case Test = 'test';
}
