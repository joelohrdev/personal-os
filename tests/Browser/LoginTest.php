<?php

use App\Domains\Identity\Models\Household;

test('a user can log in and reach the dashboard', function (string $device) {
    $user = Household::factory()->create()->owner;

    $page = visit('/login');

    if ($device === 'mobile') {
        $page = $page->on()->mobile();
    }

    $page->fill('email', $user->email)
        ->fill('password', 'password')
        ->click('@login-button')
        ->assertPathIs('/dashboard')
        ->assertNoJavaScriptErrors();

    $this->assertAuthenticatedAs($user);
})->with(['desktop', 'mobile']);
