<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSubject;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class CrmNote extends AbstractModel
{
    use HasSubject;

    protected $table = 'crm_notes';

    protected $fillable = [
        'author_user_id',
        'subject_type', 'subject_id',
        'body',
        'pinned',
    ];

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
        ];
    }
}
