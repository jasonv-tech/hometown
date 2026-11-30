<?php

declare(strict_types=1);

namespace App\Actions\Developers;

use App\Actions\Platform\OpenBusinessAccountAction;
use App\Enums\Platform\ApiKeyEnvironment;
use App\Enums\Platform\BusinessScope;
use App\Models\AppCustomer;
use App\Models\AppJob;
use App\Models\Company;
use App\Models\Developers\DeveloperAccount;
use App\Models\User;
use App\Services\Platform\ApiKeyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A developer's sandbox: a pro and a company the marketplace never shows, a few made-up customers and jobs, and a
 * test business key. It lasts SANDBOX_ACCOUNT_DAYS and a renewal adds as many again while the account is active.
 */
final readonly class ProvisionSandboxAction
{
    private const array CUSTOMERS = [['Avery', 'Sample', '+15550100001'], ['Jordan', 'Example', '+15550100002'], ['Riley', 'Placeholder', '+15550100003']];

    public function __construct(private OpenBusinessAccountAction $account, private ApiKeyService $keys) {}

    /** @return array{user: User, company: Company, secret: string|null} the secret only when the sandbox is new */
    public function execute(DeveloperAccount $developer): array
    {
        $days = config()->integer('platform.developers.sandbox_days', 90);
        $existing = $developer->sandbox_user_id === null ? null : User::query()->find($developer->sandbox_user_id);
        if ($existing instanceof User && $existing->company instanceof Company) {
            $developer->forceFill(['sandbox_expires_at' => now()->addDays($days)->toDateString()])->save();

            return ['user' => $existing, 'company' => $existing->company, 'secret' => null];
        }

        return DB::transaction(function () use ($developer, $days): array {
            $user = User::query()->forceCreate([
                'first_name' => 'Sandbox', 'last_name' => (string) $developer->name, 'email' => 'sandbox+'.$developer->public_id.'@sandbox.myhomet.com',
                'password' => Hash::make(Str::random(40)), 'is_contractor' => true, 'active_profile' => 'contractor', 'is_active' => true,
            ]);
            $company = Company::query()->forceCreate(['owner_id' => $user->id, 'name' => $developer->name.' Sandbox', 'is_active' => true, 'is_sandbox' => true]);
            foreach (self::CUSTOMERS as $index => [$first, $last, $phone]) {
                $customer = AppCustomer::query()->create(['user_id' => $user->id, 'client_id' => (string) Str::uuid(), 'first_name' => $first, 'last_name' => $last, 'phone' => $phone, 'updated_at_ms' => now()->getTimestampMs()]);
                AppJob::query()->create(['user_id' => $user->id, 'client_id' => (string) Str::uuid(), 'app_customer_id' => $customer->id, 'status' => 'scheduled', 'service_title' => ['Fence repair', 'Interior painting', 'Gutter cleaning'][$index], 'scheduled_at' => now()->addDays($index + 2)->setTime(9, 0), 'duration_minutes' => 120, 'updated_at_ms' => now()->getTimestampMs()]);
            }

            $tenant = $this->account->execute($user, $company);
            [, $secret] = $this->keys->issue($tenant, ApiKeyEnvironment::Test, 'Sandbox', BusinessScope::values());
            $developer->forceFill(['sandbox_company_id' => $company->id, 'sandbox_user_id' => $user->id, 'sandbox_expires_at' => now()->addDays($days)->toDateString()])->save();

            return ['user' => $user, 'company' => $company, 'secret' => $secret];
        });
    }
}
