<?php

use App\Domains\Documents\Actions\ScheduleDocumentReminders;
use App\Domains\Finance\Actions\ScheduleBillReminders;
use App\Domains\Household\Actions\ScheduleRenewalReminders;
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

Schedule::call(fn () => app(ScheduleRenewalReminders::class)->handleAll())
    ->name('renewals:schedule-reminders')
    ->dailyAt('03:00')
    ->withoutOverlapping();

Schedule::call(fn () => app(ScheduleDocumentReminders::class)->handleAll())
    ->name('documents:schedule-reminders')
    ->dailyAt('03:05')
    ->withoutOverlapping();

Schedule::call(fn () => app(ScheduleBillReminders::class)->handleAll())
    ->name('bills:schedule-reminders')
    ->dailyAt('03:10')
    ->withoutOverlapping();
