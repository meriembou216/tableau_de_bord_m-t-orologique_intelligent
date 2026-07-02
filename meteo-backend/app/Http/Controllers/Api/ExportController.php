<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OpenMeteoService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(private OpenMeteoService $meteo) {}

    public function csv(Request $request): StreamedResponse
    {
        $request->validate([
            'lat'        => 'required|numeric|between:-90,90',
            'lon'        => 'required|numeric|between:-180,180',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date'   => 'required|date_format:Y-m-d|after_or_equal:start_date',
        ]);

        $lat   = (float) $request->query('lat');
        $lon   = (float) $request->query('lon');
        $start = $request->query('start_date');
        $end   = $request->query('end_date');

        $data  = $this->meteo->getHistory($lat, $lon, $start, $end);
        $daily = $data['daily'] ?? [];

        $filename = "meteo_{$lat}_{$lon}_{$start}_{$end}.csv";

        return response()->streamDownload(function () use ($daily) {
            $handle = fopen('php://output', 'w');

            // En-têtes CSV
            fputcsv($handle, [
                'Date',
                'Temp. Max (°C)',
                'Temp. Min (°C)',
                'Temp. Moy (°C)',
                'Précipitations (mm)',
                'Vent max (km/h)',
            ]);

            $count = count($daily['time'] ?? []);
            for ($i = 0; $i < $count; $i++) {
                fputcsv($handle, [
                    $daily['time'][$i]                ?? '',
                    $daily['temperature_2m_max'][$i]  ?? '',
                    $daily['temperature_2m_min'][$i]  ?? '',
                    $daily['temperature_2m_mean'][$i] ?? '',
                    $daily['precipitation_sum'][$i]   ?? '',
                    $daily['windspeed_10m_max'][$i]   ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
