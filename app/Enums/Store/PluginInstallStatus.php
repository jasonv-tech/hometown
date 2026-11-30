<?php

declare(strict_types=1);

namespace App\Enums\Store;

/** Whether an installed plugin is working for the pro. */
enum PluginInstallStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Removed = 'removed';
}
