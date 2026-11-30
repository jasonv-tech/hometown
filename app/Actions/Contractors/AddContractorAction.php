<?php

declare(strict_types=1);

namespace App\Actions\Contractors;

use App\Actions\Entitlements\AdminPlan;
use App\Actions\Entitlements\FeatureSwitch;
use App\Models\Company;
use App\Models\User;
use App\Support\Phone;
use App\Support\Timezone;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * A pro the team signs up from the panel: the account and its business, the plan the team gives, and the panels and
 * features switched away from it. The pro gets the email that lets them set a password; approval stays its own step in the queue.
 */
final readonly class AddContractorAction
{
    public function __construct(
        private ProvisionContractorAction $provisionContractorAction,
        private AdminPlan $adminPlan,
        private FeatureSwitch $featureSwitch,
    ) {}

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone: ?string, business_name: string, plan: string}  $data
     * @param  list<string>  $off  the panels and features the plan brings that this account starts without
     * @param  list<string>  $on  those the plan leaves out that it starts with
     */
    public function execute(array $data, array $off, array $on, User $admin): Company
    {
        $pro = DB::transaction(function () use ($data, $off, $on, $admin): User {
            $pro = User::query()->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => strtolower(trim($data['email'])),
                'phone' => Phone::stored($data['phone'] ?? null),
                'password' => Hash::make(Str::random(40)),
                'language' => 'en',
                'timezone' => Timezone::DEFAULT,
                'is_contractor' => false,
                'is_active' => true,
                'joined_at' => Date::now(),
            ]);
            $this->adminPlan->set($pro, $data['plan'], $admin);
            foreach ($off as $feature) {
                $this->featureSwitch->set($pro, $feature, FeatureSwitch::OFF, $admin);
            }

            foreach ($on as $feature) {
                $this->featureSwitch->set($pro, $feature, FeatureSwitch::ON, $admin);
            }

            return $pro;
        });

        // After the commit: provisioning queues the emails to the pro and the team, which read the account back.
        $company = $this->provisionContractorAction->execute($pro, $data['business_name']);
        Password::sendResetLink(['email' => $pro->email]);

        return $company;
    }
}
