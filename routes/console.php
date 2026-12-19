<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| MINJU ISP Scheduler (driven by cPanel cron hitting artisan schedule:run)
|--------------------------------------------------------------------------
| cPanel Cron command (every 5 minutes):
| /usr/local/bin/php /home/USERNAME/public_html/minju/artisan schedule:run >> /dev/null 2>&1
*/

// Expiration + retry engine — every 5 minutes
Schedule::command('minju:process-expirations')->everyFiveMinutes();

// Router polling (online status, sessions) — every 5 minutes (offset in cron)
Schedule::command('minju:sync-router-status')->everyFiveMinutes();

// Queue worker fallback for shared hosting: process pending jobs in short bursts
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute();