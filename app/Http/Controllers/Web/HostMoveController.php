<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Middleware\MoveToCanonicalHost;
use App\Support\SiteHost;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Carries a signed-in session from the old address to the new one in three hops (arrive, depart, handoff),
 * through a one-time token bound to a nonce cookie, so a link with someone else's token signs no one in.
 * What the token points to is encrypted, and a lasting sign-in is issued anew on the new address, never copied.
 */
final class HostMoveController
{
    private const int TOKEN_SECONDS = 60;

    private const string NONCE_COOKIE = 'wf_handoff';

    public function arrive(Request $request): RedirectResponse
    {
        $to = SiteHost::path($request->query('to'));
        $from = $request->query('from');
        if (Auth::guard('web')->check() || ! is_string($from) || ! SiteHost::isLegacy($from)) {
            return redirect()->to($to);
        }

        $nonce = Str::random(40);
        Cookie::queue(Cookie::make(self::NONCE_COOKIE, $nonce, 5));

        return redirect()->away('https://'.$from.'/session/depart?'.http_build_query(['nonce' => $nonce, 'to' => $to]));
    }

    public function depart(Request $request): RedirectResponse
    {
        $to = SiteHost::path($request->query('to'));
        $root = 'https://'.SiteHost::canonical();
        if (! SiteHost::isLegacy($request->getHost())) {
            return redirect()->to($to);
        }

        Cookie::queue(Cookie::make(MoveToCanonicalHost::MOVED_COOKIE, '1', 60 * 24 * 400));
        $guard = Auth::guard('web');
        $nonce = $request->query('nonce');
        if (! $guard instanceof SessionGuard || ! is_string($nonce) || $nonce === '' || ! $guard->check()) {
            return redirect()->away($root.$to);
        }

        $token = Str::random(64);
        Cache::put($this->key($token), Crypt::encrypt([
            'session' => $request->session()->getId(),
            'remember' => $request->cookies->getString($guard->getRecallerName()) !== '',
            'nonce' => hash('sha256', $nonce),
            'to' => $to,
        ]), self::TOKEN_SECONDS);

        return redirect()->away($root.'/session/handoff/'.$token);
    }

    public function handoff(Request $request, string $token): RedirectResponse
    {
        $handoff = $this->pull($token);
        $nonce = $request->cookies->get(self::NONCE_COOKIE);
        Cookie::queue(Cookie::forget(self::NONCE_COOKIE));
        if ($handoff === null) {
            return redirect()->to('/');
        }

        $guard = Auth::guard('web');
        if ($guard instanceof SessionGuard && is_string($nonce) && hash_equals($handoff['nonce'], hash('sha256', $nonce)) && ! $guard->check()) {
            $session = $request->session();
            $session->setId($handoff['session']);
            $session->start();
            $session->migrate(true);
            $user = $handoff['remember'] ? $guard->getProvider()->retrieveById($session->get($guard->getName())) : null;
            if ($user !== null) {
                $guard->login($user, true);
            }
        }

        return redirect()->to(SiteHost::path($handoff['to']));
    }

    /** @return array{session: string, remember: bool, nonce: string, to: string}|null */
    private function pull(string $token): ?array
    {
        $sealed = Cache::pull($this->key($token));
        try {
            $handoff = is_string($sealed) ? Crypt::decrypt($sealed) : null;
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($handoff) || ! is_string($handoff['session'] ?? null) || ! is_string($handoff['nonce'] ?? null) || ! is_string($handoff['to'] ?? null)) {
            return null;
        }

        return ['session' => $handoff['session'], 'remember' => ($handoff['remember'] ?? false) === true, 'nonce' => $handoff['nonce'], 'to' => $handoff['to']];
    }

    private function key(string $token): string
    {
        return 'host-move:'.hash('sha256', $token);
    }
}
