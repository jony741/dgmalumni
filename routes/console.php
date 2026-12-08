<?php

use Illuminate\Support\Facades\Schedule;

// Settle bKash payments whose customers never returned to the site.
// Requires the scheduler cron in production: * * * * * php artisan schedule:run
Schedule::command('bkash:reconcile')->everyFiveMinutes()->withoutOverlapping();
