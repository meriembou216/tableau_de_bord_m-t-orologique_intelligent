<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WeatherCache;
use App\Services\OpenMeteoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    public function __construct(private OpenMeteoService $meteo) {}

    public function current(Request $request): JsonResponse
    {
        ['lat' => $lat, 'lon' => $lon] = $this->coordinates($request);

        $data = $this->cached("current_{$lat}_{$lon}", 15, fn () =>
            $this->meteo->getCurrent($lat, $lon)
        );

        return response()->json($data);
    }

    public function forecast(Request $request): JsonResponse
    {
        ['lat' => $lat, 'lon' => $lon] = $this->coordinates($request);
        $days = min((int) $request->query('days', 7), 16);

        $data = $this->cached("forecast_{$lat}_{$lon}", 60, fn () =>
            $this->meteo->getForecast($lat, $lon, $days)
        );

        return response()->json($data);
    }

    public function history(Request $request): JsonResponse
    {
        ['lat' => $lat, 'lon' => $lon] = $this->coordinates($request);

        $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date'   => 'required|date_format:Y-m-d|after_or_equal:start_date',
        ]);

        $start = $request->query('start_date');
        $end   = $request->query('end_date');

        $data = $this->cached("history_{$lat}_{$lon}_{$start}_{$end}", 360, fn () =>
            $this->meteo->getHistory($lat, $lon, $start, $end)
        );

        return response()->json($data);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function coordinates(Request $request): array
    {
        $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        return [
            'lat' => round((float) $request->query('lat'), 4),
            'lon' => round((float) $request->query('lon'), 4),
        ];
    }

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
}
