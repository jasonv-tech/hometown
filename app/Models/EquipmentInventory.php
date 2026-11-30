<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Override;

class EquipmentInventory extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        // A vehicle or a tool
        'type',
        'vehicle_type',
        'vehicle_year',
        'vehicle_make',
        'vehicle_model',
        'tool_name',
        'tool_category',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'vehicle_year' => 'integer',
        ];
    }
}
