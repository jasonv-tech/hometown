<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Ends every session and token of the account, and the cookie that keeps it signed in. */
final readonly class SignOutEverywhereAction
{
    public function execute(User $user): void
    {
        $driver = Config::string('session.driver', '');
        if ($driver === 'database') {
            DB::connection(Typed::filled(config('session.connection')))
                ->table(Config::string('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        } elseif (app()->isProduction()) {
            Log::critical('[session] web sessions left open: the session driver is '.$driver, ['user_id' => $user->id]);
        }

        $user->tokens()->delete();
        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }
}
