<?php

declare(strict_types=1);

namespace App\Models\Catalog;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * A pro proposes a service Hometown does not price yet; a reviewer who knows the trade sets its hours.
 *
 * @property int $id
 * @property string $public_id
 * @property int $requester_user_id
 * @property int|null $company_id
 * @property string $proposed_name
 * @property string $specialty_slug
 * @property string $unit
 * @property list<string> $regions
 * @property string $status
 * @property int|null $reviewer_id
 * @property int|null $created_subtype_id
 * @property list<int>|null $created_task_rate_ids
 */
class ServiceEnablementRequest extends Model
{
    use HasPublicId;

    public const string PUBLIC_ID_PREFIX = 'svc_';

    protected $fillable = ['public_id', 'requester_user_id', 'company_id', 'developer_account_id', 'proposed_name', 'specialty_slug', 'unit', 'regions', 'status', 'reviewer_id', 'created_subtype_id', 'created_task_rate_ids'];

    #[Override]
    protected function casts(): array
    {
        return ['regions' => 'array', 'created_task_rate_ids' => 'array'];
    }
}
