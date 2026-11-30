<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAddresses;
use App\Models\Concerns\HasMedia;
use App\Models\Concerns\HasMetas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Override;

class Project extends Model
{
    use HasAddresses;
    use HasMedia;
    use HasMetas;

    protected $fillable = [
        'contact_name', 'contact_phone', 'contact_email', 'title', 'description',
        'budget', 'price', 'status', 'is_active', 'start_at', 'nr_of_proposals',
    ];

    /** @return MorphOne<ChatThread, $this> */
    public function thread(): MorphOne
    {
        return $this->morphOne(ChatThread::class, 'origin');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'price' => 'decimal:4',
            'start_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
