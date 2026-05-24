<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Check-in cutoff time
    |--------------------------------------------------------------------------
    |
    | Employees checking in after this time are marked as "late".
    | Format: H:i (24-hour).
    |
    */

    'check_in_cutoff' => env('ATTENDANCE_CHECK_IN_CUTOFF', '09:00'),

];
