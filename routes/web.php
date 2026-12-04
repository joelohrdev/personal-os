<?php

use App\Domains\Today\Http\Controllers\TodayController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', TodayController::class)->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/app.php';
