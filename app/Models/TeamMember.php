<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TeamRole;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class TeamMember extends AbstractModel
{
    use BelongsToCompany;
    use BelongsToUser;

    protected $fillable = [
        'company_id',
        'user_id',
        'role',
        'permissions_override',
        'is_active',
        'invited_by',
        'invited_at',
        'accepted_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isOwner(): bool
    {
        return $this->role === TeamRole::Owner;
    }

    public function hasPermission(string $permission): bool
    {
        $overrides = $this->permissions_override ?? [];
        if (isset($overrides[$permission])) {
            return (bool) $overrides[$permission];
        }

        return match ($permission) {
            'customers.manage' => $this->role->canManageCustomers(),
            'quotes.send' => $this->role->canSendQuotes(),
            'appointments.create' => $this->role->canCreateAppointments(),
            'analytics.view' => $this->role->canViewAnalytics(),
            'stripe.manage' => $this->role->canManageStripe(),
            'team.manage' => $this->role->canManageTeam(),
            'campaigns.send' => $this->role->canSendCampaigns(),
            default => false,
        };
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'role' => TeamRole::class,
            'permissions_override' => 'array',
            'is_active' => 'boolean',
            'invited_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
