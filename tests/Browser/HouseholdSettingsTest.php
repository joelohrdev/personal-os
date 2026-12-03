<?php

use App\Domains\Identity\Models\Household;

test('the owner can rename the household from settings', function () {
    $household = Household::factory()->create();
    $this->actingAs($household->owner);

    visit('/settings/household')
        ->fill('name', 'Lake house')
        ->click('@update-household-button')
        ->assertSee('Household updated.')
        ->assertNoJavaScriptErrors();

    expect($household->refresh()->name)->toBe('Lake house');
});
