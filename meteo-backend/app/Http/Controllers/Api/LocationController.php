<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OpenMeteoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(private OpenMeteoService $meteo) {}

    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'name'  => 'required|string|min:2|max:100',
            'count' => 'sometimes|integer|between:1,10',
        ]);

        $results = $this->meteo->searchLocations(
            $request->query('name'),
            (int) $request->query('count', 5),
        );

        return response()->json($results);
    }
}
