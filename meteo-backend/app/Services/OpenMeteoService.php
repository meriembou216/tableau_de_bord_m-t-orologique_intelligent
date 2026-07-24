<?php

namespace App\Services;

use App\Models\WeatherCache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenMeteoService
{
    private string $baseUrl;
    private string $archiveUrl;
    private string $geoUrl;

    public function __construct()
    {
        $this->baseUrl    = config('services.open_meteo.base_url', 'https://api.open-meteo.com/v1');
        $this->archiveUrl = config('services.open_meteo.archive_url', 'https://archive-api.open-meteo.com/v1');
        $this->geoUrl     = config('services.open_meteo.geo_url', 'https://geocoding-api.open-meteo.com/v1');
    }

    public function getCurrent(float $lat, float $lon): array
    {
        [$lat, $lon] = [round($lat, 4), round($lon, 4)];

        return $this->cached("current_{$lat}_{$lon}", 15, function () use ($lat, $lon) {
            $response = Http::timeout(8)->get("{$this->baseUrl}/forecast", [
                'latitude'  => $lat,
                'longitude' => $lon,
                'current'   => implode(',', [
                    'temperature_2m',
                    'relative_humidity_2m',
                    'apparent_temperature',
                    'precipitation',
                    'wind_speed_10m',
                    'wind_direction_10m',
                    'weathercode',
                    'is_day',
                ]),
                'timezone' => 'auto',
            ]);

            $this->assertSuccess($response);

            return $response->json();
        });
    }

    public function getForecast(float $lat, float $lon, int $days = 7): array
    {
        [$lat, $lon] = [round($lat, 4), round($lon, 4)];

        return $this->cached("forecast_{$lat}_{$lon}", 60, function () use ($lat, $lon, $days) {
            $response = Http::timeout(8)->get("{$this->baseUrl}/forecast", [
                'latitude'      => $lat,
                'longitude'     => $lon,
                'daily'         => implode(',', [
                    'temperature_2m_max',
                    'temperature_2m_min',
                    'precipitation_sum',
                    'windspeed_10m_max',
                    'weathercode',
                    'precipitation_probability_max',
                ]),
                'forecast_days' => $days,
                'timezone'      => 'auto',
            ]);

            $this->assertSuccess($response);

            return $response->json();
        });
    }

    public function getHistory(float $lat, float $lon, string $startDate, string $endDate): array
    {
        $response = Http::get("{$this->archiveUrl}/archive", [
            'latitude'   => $lat,
            'longitude'  => $lon,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'daily'      => implode(',', [
                'temperature_2m_max',
                'temperature_2m_min',
                'temperature_2m_mean',
                'precipitation_sum',
                'windspeed_10m_max',
                'weathercode',
            ]),
            'timezone' => 'auto',
        ]);

        $this->assertSuccess($response);

        return $response->json();
    }

    public function searchLocations(string $name, int $count = 5): array
    {
        $response = Http::get("{$this->geoUrl}/search", [
            'name'     => $name,
            'count'    => $count,
            'language' => 'fr',
            'format'   => 'json',
        ]);

        $this->assertSuccess($response);

        return $response->json('results', []);
    }

    /**
     * Récupère depuis le cache partagé (weather_cache) si valide, sinon exécute
     * $fetch et met le résultat en cache. Garantit que dashboard et chatbot
     * voient toujours la même donnée pour une même position.
     */
    private function cached(string $key, int $ttlMinutes, callable $fetch): array
    {
        $cache = WeatherCache::where('type', $key)
            ->where('expires_at', '>', now())
            ->first();

        if ($cache) {
            return $cache->data;
        }

        $data = $fetch();

        WeatherCache::updateOrCreate(
            ['type' => $key],
            [
                'data'       => $data,
                'cached_at'  => now(),
                'expires_at' => now()->addMinutes($ttlMinutes),
            ]
        );

        return $data;
    }

    private function assertSuccess(\Illuminate\Http\Client\Response $response): void
    {
        if ($response->failed()) {
            throw new RuntimeException(
                'Erreur Open-Meteo : ' . $response->status() . ' — ' . $response->body()
            );
        }
    }
}
