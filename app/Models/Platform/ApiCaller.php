<?php

declare(strict_types=1);

namespace App\Models\Platform;

use App\Data\Platform\BusinessSubject;
use LogicException;

/**
 * Who is calling the public API on this request, as the guards bound it: the tenant, the key it used and, on the
 * Business API, the business it acts for. Outside an API request there is none.
 */
final class ApiCaller
{
    public static function tenant(): ApiTenant
    {
        $tenant = self::tenantOrNull();

        return $tenant ?? throw new LogicException('No API tenant is bound.');
    }

    public static function tenantOrNull(): ?ApiTenant
    {
        $tenant = app()->bound('platform.tenant') ? resolve('platform.tenant') : null;

        return $tenant instanceof ApiTenant ? $tenant : null;
    }

    public static function key(): ApiKey
    {
        return self::keyOrNull() ?? throw new LogicException('No API key is bound.');
    }

    public static function keyOrNull(): ?ApiKey
    {
        $key = app()->bound('platform.key') ? resolve('platform.key') : null;

        return $key instanceof ApiKey ? $key : null;
    }

    public static function subjectOrNull(): ?BusinessSubject
    {
        $subject = app()->bound('platform.subject') ? resolve('platform.subject') : null;

        return $subject instanceof BusinessSubject ? $subject : null;
    }

    public static function subject(): BusinessSubject
    {
        return self::subjectOrNull() ?? throw new LogicException('No business subject is bound.');
    }
}
