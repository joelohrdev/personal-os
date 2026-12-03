<?php

use App\Domains\Family\Http\Controllers\FamilyMemberController;
use App\Domains\Inbox\Http\Controllers\InboxController;
use App\Domains\Tasks\Http\Controllers\TaskController;
use App\Domains\Tasks\Http\Controllers\TaskStateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('family', FamilyMemberController::class)
        ->parameters(['family' => 'member'])
        ->only(['index', 'store', 'show', 'update', 'destroy']);

    Route::get('inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('inbox', [InboxController::class, 'store'])->name('inbox.store');
    Route::post('inbox/{item}/process', [InboxController::class, 'process'])->name('inbox.process');

    Route::resource('tasks', TaskController::class)->only(['index', 'store', 'show', 'update']);
    Route::post('tasks/{task}/completion', [TaskStateController::class, 'complete'])->name('tasks.complete');
    Route::delete('tasks/{task}/completion', [TaskStateController::class, 'reopen'])->name('tasks.reopen');
    Route::post('tasks/{task}/archive', [TaskStateController::class, 'archive'])->name('tasks.archive');
});
