<?php

declare(strict_types=1);

namespace App\Enums\Platform;

/** What a key or token may do with a pro's own business, by module. */
enum BusinessScope: string
{
    case CustomersRead = 'customers:read';
    case CustomersWrite = 'customers:write';
    case JobsRead = 'jobs:read';
    case JobsWrite = 'jobs:write';
    case EstimatesRead = 'estimates:read';
    case EstimatesWrite = 'estimates:write';
    case ScheduleRead = 'schedule:read';
    case ScheduleWrite = 'schedule:write';
    case MessagesRead = 'messages:read';
    case MessagesWrite = 'messages:write';
    case ReviewsRead = 'reviews:read';
    case SocialRead = 'social:read';
    case SocialWrite = 'social:write';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $scope): string => $scope->value, self::cases());
    }
}
