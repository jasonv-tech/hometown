<?php

declare(strict_types=1);

namespace App\Models\Developers;

use App\Enums\Developers\SubmissionStatus;
use App\Models\Concerns\BelongsToPlugin;
use App\Models\Store\Plugin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * One version of a developer's plugin sent for review, answered within ten business days.
 *
 * @property int $id
 * @property int $plugin_id
 * @property int $developer_account_id
 * @property string $version
 * @property string $kind
 * @property array<string, mixed> $manifest
 * @property SubmissionStatus $status
 * @property int|null $reviewer_id
 * @property array<string, bool>|null $checklist
 * @property Carbon|null $submitted_at
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $sla_due_at
 */
class PluginSubmission extends Model
{
    use BelongsToPlugin;

    protected $fillable = ['plugin_id', 'developer_account_id', 'version', 'kind', 'manifest', 'status', 'reviewer_id', 'checklist', 'submitted_at', 'reviewed_at', 'sla_due_at'];

    /** @return HasMany<PluginReviewNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(PluginReviewNote::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'manifest' => 'array', 'status' => SubmissionStatus::class, 'checklist' => 'array',
            'submitted_at' => 'datetime', 'reviewed_at' => 'datetime', 'sla_due_at' => 'datetime',
        ];
    }
}
