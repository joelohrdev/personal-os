<?php

use App\Models\User;
use Carbon\CarbonImmutable;

test('local date follows the user timezone across midnight and DST', function (?string $timezone, string $instant, string $expected) {
    $user = User::factory()->create(['timezone' => $timezone]);

    expect($user->refresh()->localDate(CarbonImmutable::parse($instant)))->toBe($expected);
})->with([
    'default timezone, winter' => [null, '2026-12-04 05:59:00 UTC', '2026-12-03'],
    'default timezone, summer' => [null, '2026-07-04 05:00:00 UTC', '2026-07-04'],
    'user timezone ahead of UTC' => ['Asia/Tokyo', '2026-12-03 15:00:00 UTC', '2026-12-04'],
]);

test('local date defaults to the current instant', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-04 03:00:00 UTC'));

    expect(User::factory()->create()->localDate())->toBe('2026-12-03');
});
