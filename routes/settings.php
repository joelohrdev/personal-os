<?php

use App\Domains\Identity\Http\Controllers\HouseholdController;
use App\Domains\Identity\Http\Controllers\InvitationController;
use App\Domains\Identity\Http\Controllers\MemberController;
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

    Route::post('settings/household/invitations', [MemberController::class, 'invite'])->middleware('throttle:10,1')->name('household.invitations.store');
    Route::delete('settings/household/invitations/{invitation}', [MemberController::class, 'revoke'])->name('household.invitations.destroy');
    Route::patch('settings/household/members/{member}', [MemberController::class, 'update'])->name('household.members.update');
    Route::delete('settings/household/members/{member}', [MemberController::class, 'destroy'])->name('household.members.destroy');
    Route::post('settings/household/switch', [MemberController::class, 'switch'])->name('household.switch');

    Route::get('settings/data', [DataController::class, 'edit'])->name('data.edit');
    Route::post('settings/data/export', [DataController::class, 'export'])->middleware('throttle:5,60')->name('data.export');
    Route::post('settings/data/deletion', [DataController::class, 'scheduleDeletion'])->middleware('throttle:6,1')->name('data.deletion.store');
    Route::get('settings/ai', [AiSettingsController::class, 'edit'])->name('ai-settings.edit');
    Route::put('settings/ai', [AiSettingsController::class, 'update'])->name('ai-settings.update');
    Route::delete('settings/data/deletion', [DataController::class, 'cancelDeletion'])->name('data.deletion.destroy');
});

Route::middleware('throttle:20,1')->group(function () {
    Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('invitations/{token}', [InvitationController::class, 'accept'])->name('invitations.accept');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
