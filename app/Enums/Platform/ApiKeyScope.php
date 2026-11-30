<?php

declare(strict_types=1);

namespace App\Enums\Platform;

/** What a key may do. The Records scopes need the add-on; billing:manage arrives with billing. */
enum ApiKeyScope: string
{
    case EstimatesRead = 'estimates:read';
    case EstimatesWrite = 'estimates:write';
    case TasksRead = 'tasks:read';
    case UsageRead = 'usage:read';
    case WebhooksManage = 'webhooks:manage';
    case RecordsRead = 'records:read';
    case RecordsWrite = 'records:write';
    case CustomersWrite = 'customers:write';
    case BillingManage = 'billing:manage';
    case PluginsRead = 'plugins:read';
    case PluginsWrite = 'plugins:write';

    /** @return list<string> every scope but the three of the Records add-on */
    public static function withoutRecords(): array
    {
        $records = [self::RecordsRead, self::RecordsWrite, self::CustomersWrite, self::PluginsRead, self::PluginsWrite];

        return array_values(array_map(static fn (self $scope): string => $scope->value, array_filter(self::cases(), static fn (self $scope): bool => ! in_array($scope, $records, true))));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $scope): string => $scope->value, self::cases());
    }
}
