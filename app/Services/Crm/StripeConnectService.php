<?php

declare(strict_types=1);

namespace App\Services\Crm;

use App\Models\Company;
use App\Models\StripeAccount;
use App\Support\Typed;
use Stripe\Account;
use Stripe\OAuth;
use Stripe\Stripe;

class StripeConnectService
{
    public function __construct()
    {
        Stripe::setApiKey(Typed::string(config('stripe.platform_secret')));
    }

    public function handleOAuthReturn(string $code, Company $company): StripeAccount
    {
        $response = OAuth::token([
            'grant_type' => 'authorization_code',
            'code' => $code,
        ]);

        StripeAccount::updateOrCreate(
            ['company_id' => $company->id],
            [
                'account_id' => Typed::string($response->toArray()['stripe_user_id'] ?? null),
                'connect_type' => config('stripe.connect.type', 'standard'),
                'onboarding_completed_at' => now(),
                'disconnected_at' => null,
            ],
        );

        // What the account can do is Stripe's to say: a new account often cannot take charges yet.
        return $this->syncAccount($company);
    }

    public function syncAccount(Company $company): StripeAccount
    {
        $stripeAccount = StripeAccount::where('company_id', $company->id)->firstOrFail();

        $account = Account::retrieve($stripeAccount->account_id);

        $stripeAccount->update([
            'charges_enabled' => $account->charges_enabled,
            'payouts_enabled' => $account->payouts_enabled,
            'details_submitted' => $account->details_submitted,
            'requirements' => $account->requirements?->toArray(),
            'last_synced_at' => now(),
        ]);

        return $stripeAccount->refresh();
    }
}
