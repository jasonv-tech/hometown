<?php

declare(strict_types=1);

namespace App\Models\Platform;

use App\Models\TaskRate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A tenant's own numbers for one task Hometown already prices, in one environment: the hourly rate, the
 * hours, or both. A null column keeps Hometown's value; a row never adds a task.
 *
 * @property int $api_tenant_id
 * @property string $environment
 * @property int $task_rate_id
 * @property float|null $hourly_rate
 * @property float|null $setup_hours
 * @property float|null $hours_per_unit
 * @property float|null $min_hours
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ApiTenantTaskRate extends Model
{
    use BelongsToApiTenant;

    /** The columns a row may lay over the task's own. */
    public const array HOURS = ['setup_hours', 'hours_per_unit', 'min_hours'];

    protected $fillable = ['api_tenant_id', 'environment', 'task_rate_id', 'hourly_rate', 'setup_hours', 'hours_per_unit', 'min_hours'];

    /** @return BelongsTo<TaskRate, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(TaskRate::class, 'task_rate_id');
    }

    #[Override]
    protected function casts(): array
    {
        return ['hourly_rate' => 'float', 'setup_hours' => 'float', 'hours_per_unit' => 'float', 'min_hours' => 'float'];
    }
}
