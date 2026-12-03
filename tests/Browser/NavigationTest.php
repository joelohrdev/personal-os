<?php

use App\Domains\Identity\Models\Household;

test('the command palette navigates with the keyboard', function () {
    $this->actingAs(Household::factory()->create()->owner);

    visit('/dashboard')
        ->click('@command-palette-button')
        ->fill('command', 'household')
        ->keys('[name=command]', 'Enter')
        ->assertPathIs('/settings/household')
        ->assertNoJavaScriptErrors();
});

test('small screens get a bottom navigation bar', function () {
    $this->actingAs(Household::factory()->create()->owner);

    visit('/dashboard')
        ->on()->mobile()
        ->click('nav[aria-label=Primary] >> text=Settings')
        ->assertPathIs('/settings/profile')
        ->assertNoJavaScriptErrors();
});
