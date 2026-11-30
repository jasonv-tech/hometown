<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToRep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class CallIntakeEvent extends Model
{
    use BelongsToRep;

    public const string TYPE_LOOKUP = 'lookup';

    public const string TYPE_QUOTE = 'quote';

    public const string TYPE_VALIDATE_SLOT = 'validate_slot';

    public const string TYPE_COPILOT_QUERY = 'copilot_query';

    public const string TYPE_COMMIT = 'commit';

    public const string TYPE_DRAFT_SAVE = 'draft_save';

    public const string TYPE_DRAFT_DISCARD = 'draft_discard';

    public const string TYPE_CLAIM = 'claim';

    public $timestamps = false;

    protected $fillable = [
        'call_draft_id',
        'rep_user_id',
        'event_type',
        'payload',
        'duration_ms',
        'created_at',
    ];

    /** @return BelongsTo<CallDraft, $this> */
    public function draft(): BelongsTo
    {
        return $this->belongsTo(CallDraft::class, 'call_draft_id');
    }

    /** @param  array<string, mixed>  $payload */
    public static function record(string $type, int $repId, ?int $draftId = null, array $payload = [], ?int $durationMs = null): self
    {
        return self::create([
            'call_draft_id' => $draftId,
            'rep_user_id' => $repId,
            'event_type' => $type,
            'payload' => $payload,
            'duration_ms' => $durationMs,
            'created_at' => now(),
        ]);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
