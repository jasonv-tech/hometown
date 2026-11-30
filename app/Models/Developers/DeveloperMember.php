<?php

declare(strict_types=1);

namespace App\Models\Developers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Override;

/**
 * A person working in a developer account: its owner, an admin or a member.
 *
 * @property int $developer_account_id
 * @property int $user_id
 * @property string $role
 * @property Carbon|null $accepted_at
 */
class DeveloperMember extends Model
{
    protected $fillable = ['developer_account_id', 'user_id', 'role', 'accepted_at'];

    #[Override]
    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }
}
