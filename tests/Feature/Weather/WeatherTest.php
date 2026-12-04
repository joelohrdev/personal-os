<?php

use App\Domains\Identity\Models\Household;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->household = Household::factory()->create(['name' => 'Home']);
    $this->owner = $this->household->owner;
});

function openMeteoForecast(): array
{
    return [
        'current' => ['temperature_2m' => 41.6, 'apparent_temperature' => 35.2, 'weather_code' => 2, 'is_day' => 1, 'wind_speed_10m' => 9.4],
        'daily' => [
            'time' => ['2026-12-04', '2026-12-05'],
            'weather_code' => [2, 61],
            'temperature_2m_max' => [44.4, 39.5],
            'temperature_2m_min' => [30.1, 28.9],
            'precipitation_probability_max' => [5, 80],
        ],
    ];
}

test('a city or ZIP code is looked up and saved as the weather location, and clearing it removes it', function () {
    Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(['results' => [
        ['name' => 'Naperville', 'admin1' => 'Illinois', 'latitude' => 41.785861, 'longitude' => -88.147293],
    ]])]);

    $this->actingAs($this->owner)
        ->patch(route('household.update', $this->household), ['name' => 'Home', 'weather_location' => '60540'])
        ->assertSessionHasNoErrors();

    expect($this->household->refresh()->only('weather_place', 'weather_latitude', 'weather_longitude'))
        ->toBe(['weather_place' => 'Naperville, Illinois', 'weather_latitude' => 41.78586, 'weather_longitude' => -88.14729]);

    $this->patch(route('household.update', $this->household), ['name' => 'Home', 'weather_location' => 'Naperville, Illinois'])->assertSessionHasNoErrors();
    Http::assertSentCount(1);

    $this->patch(route('household.update', $this->household), ['name' => 'Home', 'weather_location' => '']);

    expect($this->household->refresh()->weather_place)->toBeNull()
        ->and($this->household->weather_latitude)->toBeNull();
});

test('a place that cannot be found or looked up is a validation error and keeps the old location', function (Closure $response) {
    $this->household->update(['weather_place' => 'Chicago, Illinois', 'weather_latitude' => 41.85, 'weather_longitude' => -87.65]);
    Http::fake(['geocoding-api.open-meteo.com/*' => $response()]);

    $this->actingAs($this->owner)
        ->patch(route('household.update', $this->household), ['name' => 'Home', 'weather_location' => 'Nowhereville'])
        ->assertSessionHasErrors('weather_location');

    expect($this->household->refresh()->weather_place)->toBe('Chicago, Illinois');
})->with([
    'no match' => [fn () => fn () => Http::response(['generationtime_ms' => 0.1])],
    'service down' => [fn () => fn () => Http::response('', 503)],
]);

test('Today shows the current weather and the next days in the user\'s time zone', function () {
    $this->household->update(['weather_place' => 'Chicago, Illinois', 'weather_latitude' => 41.85, 'weather_longitude' => -87.65]);
    $this->owner->update(['timezone' => 'America/Chicago']);
    Http::fake(['api.open-meteo.com/*' => Http::response(openMeteoForecast())]);

    $this->actingAs($this->owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hasWeatherLocation', true)
            ->missing('weather')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('weather.place', 'Chicago, Illinois')
                ->where('weather.current', ['temperature' => 42, 'feels_like' => 35, 'code' => 2, 'is_day' => true, 'wind' => 9])
                ->where('weather.days.1', ['date' => '2026-12-05', 'code' => 61, 'high' => 40, 'low' => 29, 'precipitation_chance' => 80])));

    Http::assertSent(fn ($request) => $request['timezone'] === 'America/Chicago' && $request['temperature_unit'] === 'fahrenheit' && (int) $request['forecast_days'] === 7);
});

test('Today has no weather without a location, and none when the forecast cannot be reached', function () {
    Http::fake(['api.open-meteo.com/*' => Http::response('', 500)]);

    $this->actingAs($this->owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hasWeatherLocation', false)
            ->loadDeferredProps(fn (Assert $reload) => $reload->where('weather', null)));

    $this->household->update(['weather_place' => 'Chicago, Illinois', 'weather_latitude' => 41.85, 'weather_longitude' => -87.65]);

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hasWeatherLocation', true)
            ->loadDeferredProps(fn (Assert $reload) => $reload->where('weather', null)));
});
