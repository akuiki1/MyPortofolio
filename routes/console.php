<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
| Laravel 13 has no App\Console\Kernel — the scheduler is defined here (or in
| bootstrap/app.php). On the server this needs a single cron entry:
|
|   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
*/

// Database + storage/app/public are dumped to the `backup` disk every night.
Schedule::command('backup:clean')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('02:30');
