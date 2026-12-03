<?php

use App\Domains\Reminders\Actions\DispatchDueReminders;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('queue:prune-failed --hours=720')->daily();

Schedule::call(fn () => app(DispatchDueReminders::class)->handle())
    ->name('reminders:dispatch')
    ->everyMinute()
    ->withoutOverlapping();
