<?php

declare(strict_types=1);

return [

    /*
    | Flip csp_enforced to true after the report-only window is clean
    | (no legitimate violations in logs for ~7 days). The middleware then
    | sends Content-Security-Policy instead of -Report-Only.
    */
    'csp_enforced' => env('SECURITY_CSP_ENFORCED', false),

];
