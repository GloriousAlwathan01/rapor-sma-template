<?php

use Illuminate\Support\Facades\Schedule;

/* Di hosting, jalankan "php artisan schedule:run" lewat cron setiap menit supaya cadangan harian dibuat. Paket Windows memakai Task Scheduler. */
Schedule::command('rapor:cadangan')->dailyAt('13:00');
