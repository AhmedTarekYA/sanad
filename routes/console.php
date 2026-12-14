<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('whatsapp:send-due-broadcasts')->everyMinute()->withoutOverlapping();

Schedule::command('queue:work database --queue=whatsapp-ai --max-time=55 --sleep=1 --tries=1 --timeout=120')
    ->everyMinute()->withoutOverlapping(5);
