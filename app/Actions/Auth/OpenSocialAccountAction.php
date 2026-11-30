<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\Contractors\ProvisionContractorAction;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** A new account from a sign-in with Apple or Google: the provider proved the email, and there is no password to know. */
final readonly class OpenSocialAccountAction
{
    public function __construct(private ProvisionContractorAction $provisionContractorAction) {}

    public function execute(string $email, ?string $firstName, string $lastName, ?string $timezone, bool $asContractor, ?string $businessName): User
    {
        $user = User::query()->create([
            'first_name' => $firstName ?? 'User',
            'last_name' => $lastName,
            'email' => $email,
            'password' => Hash::make(Str::random(32)),
            'language' => app()->getLocale(),
            'timezone' => Timezone::normalize($timezone) ?? Timezone::DEFAULT,
            'is_contractor' => false,
            'is_active' => true,
            'joined_at' => Date::now(),
            'email_verified_at' => Date::now(),
        ]);
        if ($asContractor) {
            $this->provisionContractorAction->execute($user, $businessName);
        }

        return $user;
    }
}
