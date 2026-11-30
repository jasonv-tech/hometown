<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToAppointment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppProjectStep extends Model
{
    use BelongsToAppointment;

    protected $fillable = ['project_id', 'position', 'title', 'status', 'appointment_id'];

    /** @return BelongsTo<AppProject, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(AppProject::class, 'project_id');
    }
}
