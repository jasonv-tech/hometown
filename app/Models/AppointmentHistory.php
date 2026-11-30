<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\BelongsToAppointment;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentHistory extends Model
{
    use BelongsToAppointment;

    protected $fillable = ['appointment_id', 'status', 'note', 'actor_id'];

    /** A change of status as the badges name it: "Scheduled → Completed". */
    public static function change(string|int|null $from, string|int|null $to): string
    {
        $label = fn (mixed $status): string => AppointmentStatus::fromStored($status)?->label() ?? Typed::string($status);

        return $label($from).' → '.$label($to);
    }

    /**
     * The note as people read it. Older rows wrote the stored keys ("Status changed
     * from scheduled to completed") and called Homie "AI assistant", as the rows
     * kept from then still do.
     */
    public function readableNote(): ?string
    {
        $note = (string) $this->note;
        if (preg_match('/^Status changed from (\S+) to (\S+)$/', $note, $m) === 1) {
            return self::change($m[1], $m[2]);
        }

        if (str_starts_with($note, 'Appointment created by AI assistant')) {
            return 'Booked by Homie for the customer'.substr($note, strlen('Appointment created by AI assistant'));
        }

        return $this->note;
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
