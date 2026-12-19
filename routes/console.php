<?php

use Illuminate\Support\Facades\Schedule;

// Settle bKash payments whose customers never returned to the site.
// Requires the scheduler cron in production: * * * * * php artisan schedule:run
// The overlap lock expires after 10 minutes, so a killed run cannot block the job for a day.
Schedule::command('bkash:reconcile')->everyFiveMinutes()->withoutOverlapping(10);
