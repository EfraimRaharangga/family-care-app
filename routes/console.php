<?php

declare(strict_types=1);

/**
 * Purpose: Console Routes & Single cPanel Cron Scheduler Entrypoint (`schedule:run`).
 * Domain Context: Because budget cPanel shared hosting does not support persistent
 *                 Supervisor workers, a single `* * * * * php artisan schedule:run`
 *                 cron job drains the MySQL database queue and prunes expired caches.
 * Key Dependencies: `Illuminate\Support\Facades\Schedule`.
 */

use Illuminate\Support\Facades\Schedule;

Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();
