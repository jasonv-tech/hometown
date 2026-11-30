<?php

declare(strict_types=1);

namespace App\Enums\Store;

/** Where a plugin is on its way to the store and out of it. */
enum PluginStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Published = 'published';
    case Retired = 'retired';
}
