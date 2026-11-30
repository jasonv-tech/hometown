<?php

declare(strict_types=1);

namespace App\Http\Support;

/** The plan that gives a set of features: every account, Pro, or Workforce (which holds Pro too). */
final class PlanOf
{
    /**
     * @param  list<string>  $keys
     * @return 'every'|'pro'|'workforce'
     */
    public static function keys(array $keys): string
    {
        $free = config()->array('capabilities.free_keys');
        $pro = config()->array('capabilities.tier1');
        if (array_diff($keys, $free) === []) {
            return 'every';
        }

        return array_diff($keys, [...$free, ...$pro]) === [] ? 'pro' : 'workforce';
    }
}
