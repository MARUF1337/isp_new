<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| MINJU ISP Scheduler (driven by cPanel cron hitting artisan schedule:run)
|--------------------------------------------------------------------------
| cPanel Cron command (every minute):
| /usr/local/bin/php /home/USERNAME/public_html/minju/artisan schedule:run >> /dev/null 2>&1
*/

// Expiration + retry engine — every minute
Schedule::command('minju:process-expirations')->everyMinute()->withoutOverlapping(10);

// Router polling (online status, sessions) — every 5 minutes
Schedule::command('minju:sync-router-status')->everyFiveMinutes();

// ONU re-check (Telnet CLI discovery per OLT) — every 15 minutes
Schedule::command('minju:sync-onus')->everyFifteenMinutes()->withoutOverlapping(15);

// Queue worker fallback for shared hosting: process pending jobs in short bursts
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute();
