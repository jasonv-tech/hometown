<?php

declare(strict_types=1);

namespace App\Enums\Store;

/** How turning a plugin on takes effect. */
enum PluginActivationKind: string
{
    case Feature = 'feature';
    case Config = 'config';
    case Bundle = 'bundle';
    case Integration = 'integration';
}
