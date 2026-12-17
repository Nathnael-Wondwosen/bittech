<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Automatic expiry (php artisan bookings:expire, run by the scheduler)
    |--------------------------------------------------------------------------
    |
    | Pending requests are cancelled once their pickup date has passed without the office
    | confirming them.
    |
    | Confirmed bookings that were never handed over are cancelled as a no-show this many full
    | days after the pickup date (1 = the car is released two days after the pickup date, so the
    | office has the whole next day to record a late handover). Set BOOKING_NO_SHOW_DAYS=null to
    | never cancel confirmed bookings automatically.
    |
    | Cars that are out on rent are never touched: an overdue return needs a person.
    |
    */

    'no_show_after_days' => env('BOOKING_NO_SHOW_DAYS', 1),

];
