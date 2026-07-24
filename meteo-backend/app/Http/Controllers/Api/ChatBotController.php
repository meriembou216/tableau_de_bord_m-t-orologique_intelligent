<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatHistory;
use App\Services\GeminiService;
use App\Services\OpenMeteoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatBotController extends Controller
{
    public function __construct(
        private OpenMeteoService $meteo,
        private GeminiService $gemini,
    ) {}

    public function reply(Request $request): JsonResponse
    {
        $request->validate([
            'question' => 'required|string|max:500',
            'lat'      => 'nullable|numeric',
            'lon'      => 'nullable|numeric',
        ]);

        $question = trim($request->input('question'));
        $lat      = $request->input('lat', 36.8065);
        $lon      = $request->input('lon', 10.1815);

        try {
            $weather = $this->meteo->getCurrent($lat, $lon);
        } catch (\Throwable $e) {
            report($e);
            $weather = [];
        }

        try {
            $forecast = $this->meteo->getForecast($lat, $lon, 3);
        } catch (\Throwable $e) {
            report($e);
            $forecast = [];
        }

        $response = $this->gemini->ask($question, $weather, $forecast);

        ChatHistory::create([
            'user_id'  => $request->user()->id,
            'question' => $question,
            'response' => $response,
        ]);

        return response()->json(['response' => $response]);
    }

}
