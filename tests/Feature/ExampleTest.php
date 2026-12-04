<?php

use App\Domains\Identity\Models\Household;

test('the home page shows nothing about the app: guests go to sign in, members go to Today', function () {
    $this->get(route('home'))->assertRedirect('/dashboard');
    $this->followingRedirects()->get(route('home'))->assertDontSee('welcome')->assertSee('auth/login');

    $owner = Household::factory()->create()->owner;
    $this->actingAs($owner)->followingRedirects()->get(route('home'))->assertSee('dashboard');
});
