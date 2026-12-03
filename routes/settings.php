<?php

use App\Domains\Identity\Http\Controllers\HouseholdController;
use App\Domains\Intelligence\Http\Controllers\AiSettingsController;
use App\Domains\Privacy\Http\Controllers\DataController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');

    Route::get('settings/household', [HouseholdController::class, 'edit'])->name('household.edit');
    Route::patch('settings/households/{household}', [HouseholdController::class, 'update'])->name('household.update');

    Route::get('settings/data', [DataController::class, 'edit'])->name('data.edit');
    Route::post('settings/data/export', [DataController::class, 'export'])->middleware('throttle:5,60')->name('data.export');
    Route::post('settings/data/deletion', [DataController::class, 'scheduleDeletion'])->middleware('throttle:6,1')->name('data.deletion.store');
    Route::get('settings/ai', [AiSettingsController::class, 'edit'])->name('ai-settings.edit');
    Route::put('settings/ai', [AiSettingsController::class, 'update'])->name('ai-settings.update');
    Route::delete('settings/data/deletion', [DataController::class, 'cancelDeletion'])->name('data.deletion.destroy');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
