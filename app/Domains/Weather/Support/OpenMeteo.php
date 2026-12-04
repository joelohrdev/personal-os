<?php

namespace App\Domains\Weather\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Looks up places and forecasts from Open-Meteo, which needs no API key.
 */
class OpenMeteo
{
    /**
     * The best match for a city or postal code, or null when nothing matches.
     *
     * @return array{name: string, latitude: float, longitude: float}|null
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function findPlace(string $query): ?array
    {
        $place = Http::timeout(10)
            ->get('https://geocoding-api.open-meteo.com/v1/search', ['name' => $query, 'count' => 1, 'language' => 'en', 'format' => 'json'])
            ->throw()
            ->json('results.0');

        if (! is_array($place) || ! isset($place['latitude'], $place['longitude'], $place['name'])) {
            return null;
        }

        return [
            'name' => implode(', ', array_filter([$place['name'], $place['admin1'] ?? null])),
            'latitude' => round((float) $place['latitude'], 5),
            'longitude' => round((float) $place['longitude'], 5),
        ];
    }

    /**
     * Current conditions and the next seven days, in Fahrenheit and miles per hour.
     *
     * @return array{
     *     current: array{temperature: int, feels_like: int, code: int, is_day: bool, wind: int},
     *     days: list<array{date: string, code: int, high: int, low: int, precipitation_chance: int|null}>
     * }
     *
     * @throws ConnectionException
     * @throws RequestException
     */
    public function forecast(float $latitude, float $longitude, string $timezone): array
    {
        $data = Http::timeout(10)
            ->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,apparent_temperature,weather_code,is_day,wind_speed_10m',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                'temperature_unit' => 'fahrenheit',
                'wind_speed_unit' => 'mph',
                'timezone' => $timezone,
                'forecast_days' => 7,
            ])
            ->throw()
            ->json();

        $daily = $data['daily'];
        $days = [];

        foreach ($daily['time'] as $index => $date) {
            $days[] = [
                'date' => (string) $date,
                'code' => (int) $daily['weather_code'][$index],
                'high' => (int) round($daily['temperature_2m_max'][$index]),
                'low' => (int) round($daily['temperature_2m_min'][$index]),
                'precipitation_chance' => isset($daily['precipitation_probability_max'][$index]) ? (int) $daily['precipitation_probability_max'][$index] : null,
            ];
        }

        return [
            'current' => [
                'temperature' => (int) round($data['current']['temperature_2m']),
                'feels_like' => (int) round($data['current']['apparent_temperature']),
                'code' => (int) $data['current']['weather_code'],
                'is_day' => (bool) $data['current']['is_day'],
                'wind' => (int) round($data['current']['wind_speed_10m']),
            ],
            'days' => $days,
        ];
    }
}
