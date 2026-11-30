<?php

declare(strict_types=1);

return [
    'appointment_status' => [
        'SCHEDULED' => 'scheduled',
        'ON_ROUTE' => 'on_route',
        'ARRIVED' => 'arrived',
        'IN_PROGRESS' => 'in_progress',
        'COMPLETED' => 'completed',
        'CANCELLED' => 'cancelled',
        'RESCHEDULED' => 'rescheduled',
    ],

    // Statuses that hand the calendar slot back.

    'appointment_frees_slot' => [
        'cancelled',
        'completed',
        'work_complete',
        'declined',
    ],
];
