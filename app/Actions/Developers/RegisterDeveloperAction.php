<?php

declare(strict_types=1);

namespace App\Actions\Developers;

use App\Enums\Developers\DeveloperStatus;
use App\Models\Developers\DeveloperAccount;
use App\Models\Developers\DeveloperMember;
use App\Models\Platform\ApiTenant;
use App\Models\User;
use App\Support\LegalTerms;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns a new Estimate API account into a developer account: an invited email takes its invitation; anyone else
 * only once the program is open.
 */
final readonly class RegisterDeveloperAction
{
    public function __construct(private ReadProgramOpeningAction $opening) {}

    public function execute(User $owner, ApiTenant $tenant): DeveloperAccount
    {
        $invited = DeveloperAccount::query()->where('contact_email', $owner->email)->where('status', DeveloperStatus::Pending)->whereNull('api_tenant_id')->first();
        if (! $invited instanceof DeveloperAccount && ! $this->opening->execute()) {
            throw new RuntimeException('The developer program is open to invited developers for now.');
        }

        return DB::transaction(static function () use ($owner, $tenant, $invited): DeveloperAccount {
            $account = $invited ?? new DeveloperAccount(['name' => $tenant->name, 'slug' => Str::slug($tenant->name).'-'.Str::lower(Str::random(4)), 'contact_email' => (string) $owner->email]);
            $account->forceFill(['api_tenant_id' => $tenant->id, 'status' => DeveloperStatus::Active, 'terms_version' => LegalTerms::current(), 'terms_accepted_at' => now()])->save();
            DeveloperMember::query()->updateOrCreate(['developer_account_id' => $account->id, 'user_id' => $owner->id], ['role' => 'owner', 'accepted_at' => now()]);

            return $account;
        });
    }
}
