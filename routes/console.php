<?php

use Illuminate\Foundation\Inspiring;
use App\Models\ScheduledTask;
use App\Services\HomeCurationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Home automática: solo mientras el admin la tenga encendida (ScheduleController).
 * Apagada (booted = false) no se ejecuta nunca. Requiere el scheduler: schedule:work en local, cron en producción.
 */
Schedule::call(fn (HomeCurationService $home) => $home->automatic())
    ->name('home-works-automatic')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->when(fn () => ScheduledTask::isBooted(ScheduledTask::HOME_WORKS));
