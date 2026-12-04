<?php

namespace App\Domains\Weather\Queries;

use App\Domains\Identity\Models\Household;
use App\Domains\Weather\Support\OpenMeteo;
use Illuminate\Support\Facades\Cache;
use Throwable;

class HouseholdWeather
{
    private const int CACHE_MINUTES = 30;

    public function __construct(private OpenMeteo $openMeteo) {}

    /**
     * The household's weather, or null when it has no location or the forecast cannot be reached.
     *
     * @return array{
     *     place: string,
     *     current: array{temperature: int, feels_like: int, code: int, is_day: bool, wind: int},
     *     days: list<array{date: string, code: int, high: int, low: int, precipitation_chance: int|null}>
     * }|null
     */
    public function handle(Household $household, string $timezone): ?array
    {
        if ($household->weather_latitude === null || $household->weather_longitude === null || $household->weather_place === null) {
            return null;
        }

        $latitude = $household->weather_latitude;
        $longitude = $household->weather_longitude;

        try {
            $forecast = Cache::remember(
                "weather:{$latitude},{$longitude}:{$timezone}",
                now()->addMinutes(self::CACHE_MINUTES),
                fn (): array => $this->openMeteo->forecast($latitude, $longitude, $timezone),
            );
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        return ['place' => $household->weather_place, ...$forecast];
    }
}
