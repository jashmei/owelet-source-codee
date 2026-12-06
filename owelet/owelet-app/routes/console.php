<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Phase 3 - automatic daily SMS reminders (off unless SMS_AUTO_REMIND=true and an SMS driver is set).
Schedule::command('reminders:send')->dailyAt(config('sms.auto.send_time', '09:00'))
    ->when(fn () => (bool) config('sms.auto.enabled'))->withoutOverlapping();

// Phone alerts for overdue utang: checked every hour, sent once per owner per day (see config/push.php).
Schedule::command('push:overdue')->hourly()->withoutOverlapping();
