<?php

declare(strict_types=1);

return [
    /*
    | Who is told when something needs a person: failed jobs today, more in B5.
    | Empty means the alert only reaches the `ops` log.
    */
    'alert_email' => env('OPS_ALERT_EMAIL'),
];
