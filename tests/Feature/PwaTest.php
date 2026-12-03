<?php

use App\Domains\Identity\Models\Household;

test('pages link the web app manifest, which points at real icons', function () {
    $owner = Household::factory()->create()->owner;

    $this->actingAs($owner)->get(route('dashboard'))->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false);

    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest['display'])->toBe('standalone')
        ->and(collect($manifest['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512');

    foreach ($manifest['icons'] as $icon) {
        [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
        expect("{$width}x{$height}")->toBe($icon['sizes']);
    }
});

test('the service worker never stores responses', function () {
    $worker = (string) file_get_contents(public_path('sw.js'));

    expect($worker)->not->toContain('cache.put')
        ->not->toContain('caches.open')
        ->not->toContain('.addAll(');
});
