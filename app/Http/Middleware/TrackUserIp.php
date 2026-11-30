<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackUserIp
{
    /**
     * Remembers for 30 days the IP of a signed-in web visit, so the public chat knows a device that has an account, even
     * after it signs out.
     *
     * @param  Next  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (($request->user() !== null)) {
            $ip = $request->ip();
            $bypass = (array) config('chat.public_chat_bypass_ips', []);
            // Dev/QA IPs are intentionally not cached so they keep seeing the guest experience, cache would immediately
            // re-flag them.
            if (! in_array($ip, $bypass, true)) {
                cache()->put(
                    'registered_ip_'.$ip,
                    Auth::id(),
                    now()->addDays(30)
                );
            }
        }

        return $next($request);
    }
}
