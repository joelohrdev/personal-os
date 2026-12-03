<?php

use App\Domains\Family\Http\Controllers\FamilyMemberController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('family', FamilyMemberController::class)
        ->parameters(['family' => 'member'])
        ->only(['index', 'store', 'show', 'update', 'destroy']);
});
