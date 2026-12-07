<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// O servidor chama "schedule:run" a cada minuto (veja deploy/crontab.txt); o Laravel decide o que vence.
Schedule::command('oficina:backup')->dailyAt('02:00')->withoutOverlapping();

// Uma vez por semana, a cópia mais recente é RESTAURADA num banco descartável para provar que serve.
Schedule::command('oficina:backup-conferir')->weeklyOn(0, '03:30')->withoutOverlapping();

// De manhã, antes de a oficina abrir: quem tem horário hoje ou amanhã, e quem está há tempo sem voltar.
Schedule::command('oficina:lembretes')->dailyAt('08:00')->withoutOverlapping();

// Só o servidor de demonstração é zerado (e o próprio comando se recusa a rodar em outro).
Schedule::command('oficina:reiniciar-demo')->dailyAt('04:00')->when(fn () => config('oficina.demo'));
