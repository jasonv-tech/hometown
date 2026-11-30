<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\SendAppointmentReminders;
use Illuminate\Console\Command;

class DispatchAppointmentReminders extends Command
{
    protected $signature = 'appointments:reminders {type=all : Type of reminder (day_before, hour_before, review_reminder, morning_agenda, all)}';

    protected $description = 'Dispatch appointment reminder jobs to the queue';

    public function handle(): int
    {
        $type = $this->argument('type');

        if ($type === 'all') {
            $this->info('Dispatching all appointment reminder jobs...');

            dispatch(new SendAppointmentReminders('day_before'));
            $this->line('  ✓ Day-before reminders dispatched');

            dispatch(new SendAppointmentReminders('hour_before'));
            $this->line('  ✓ Hour-before reminders dispatched');

            dispatch(new SendAppointmentReminders('review_reminder'));
            $this->line('  ✓ Review reminders dispatched');

            dispatch(new SendAppointmentReminders('morning_agenda'));
            $this->line('  ✓ Morning agenda dispatched');

            $this->info('All reminder jobs dispatched to the queue.');
        } else {
            $validTypes = ['day_before', 'hour_before', 'review_reminder', 'morning_agenda'];

            if (! in_array($type, $validTypes, true)) {
                $this->error("Invalid type: {$type}. Valid types are: ".implode(', ', $validTypes));

                return 1;
            }

            dispatch(new SendAppointmentReminders($type));
            $this->info("Dispatched {$type} reminder job to the queue.");
        }

        return 0;
    }
}
