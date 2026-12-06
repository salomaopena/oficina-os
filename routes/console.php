<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// O servidor chama "schedule:run" a cada minuto (veja deploy/crontab.txt); o Laravel decide o que vence.
Schedule::command('oficina:backup')->dailyAt('02:00')->withoutOverlapping();
