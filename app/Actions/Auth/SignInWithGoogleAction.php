<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\GoogleCalendarToken;
use App\Models\User;
use App\Models\UserProgress;
use App\Support\Timezone;
use App\Support\Typed;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as GoogleUser;

/**
 * The account behind a Google sign-in, made on the first one: Google has verified the email. A sign-in that also
 * granted the calendar keeps its token, so the calendar is connected without asking again.
 */
final readonly class SignInWithGoogleAction
{
    public function __construct(private SignOutEverywhereAction $signOutEverywhere) {}

    /** @return array{0: User, 1: bool} the account, and whether it is new */
    public function execute(GoogleUser $google): array
    {
        $user = User::query()->where('email', $google->getEmail())->first();
        $isNew = ! $user instanceof User;
        $user = $user instanceof User ? $this->claim($user, $google) : $this->open($google);

        if (Typed::filled($google->refreshToken) !== null) {
            GoogleCalendarToken::query()->updateOrCreate(['user_id' => $user->id], [
                'access_token' => $google->token,
                'refresh_token' => $google->refreshToken,
                'token_expires_at' => Date::now()->addSeconds(Typed::int($google->expiresIn, 3600)),
                'is_active' => true,
                'connected_via_login' => true,
            ]);
            Log::info('[GoogleCalendar] Token saved via Google login', ['user_id' => $user->id]);
        }

        return [$user, $isNew];
    }

    private function open(GoogleUser $google): User
    {
        $user = User::query()->create([
            'first_name' => Typed::filled($google->offsetGet('given_name')) ?? 'User',
            'last_name' => Typed::string($google->offsetGet('family_name')),
            'email' => $google->getEmail(),
            'google_id' => $google->getId(),
            'password' => Hash::make(Str::random(32)),
            'language' => app()->getLocale(),
            'timezone' => Timezone::DEFAULT,
            'is_contractor' => false,
            'is_active' => true,
            'joined_at' => Date::now(),
            'email_verified_at' => Date::now(),
        ]);
        UserProgress::query()->create(['user_id' => $user->id, 'level' => 1, 'xp' => 0, 'xp_to_next_level' => 100]);

        return $user;
    }

    /**
     * An account that already had the email takes the Google id. If nobody had proved the email before, whoever set
     * the password may be someone else: the password goes, and so does every session made with it.
     */
    private function claim(User $user, GoogleUser $google): User
    {
        $updates = Typed::filled($user->google_id) === null ? ['google_id' => $google->getId()] : [];
        if ($user->email_verified_at === null) {
            $updates += ['email_verified_at' => Date::now(), 'password' => Hash::make(Str::random(40))];
            $this->signOutEverywhere->execute($user);
        }

        if ($updates !== []) {
            $user->forceFill($updates)->save();
        }

        return $user;
    }
}
