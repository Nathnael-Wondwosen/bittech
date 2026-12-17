<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled jobs, for servers whose cron runs `php artisan schedule:run` every minute (VPS).
| On shared cPanel hosting the cron job calls the command directly instead: see DEPLOYMENT.md,
| "Scheduled jobs". Either way the command keeps its own quiet hours, so nobody is texted at night.
*/

// Release cars held by unconfirmed requests and no-shows. Hourly, so a missed run catches up.
Schedule::command('bookings:expire')
    ->hourly()
    ->withoutOverlapping();
