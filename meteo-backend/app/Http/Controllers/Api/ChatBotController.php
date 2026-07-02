<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatHistory;
use App\Services\OpenMeteoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatBotController extends Controller
{
    public function __construct(private OpenMeteoService $meteo) {}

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

        $weather  = $this->meteo->getCurrent($lat, $lon);
        $forecast = $this->meteo->getForecast($lat, $lon, 3);
        $response = $this->buildResponse($question, $weather, $forecast);

        ChatHistory::create([
            'user_id'  => $request->user()->id,
            'question' => $question,
            'response' => $response,
        ]);

        return response()->json(['response' => $response]);
    }

    private function buildResponse(string $q, array $w, array $f): string
    {
        $q   = mb_strtolower($q);
        $c   = $w['current'] ?? [];
        $d   = $f['daily']   ?? [];

        $temp     = $c['temperature_2m']        ?? '?';
        $feels    = $c['apparent_temperature']  ?? '?';
        $humidity = $c['relative_humidity_2m']  ?? '?';
        $wind     = $c['wind_speed_10m']        ?? '?';
        $precip   = $c['precipitation']         ?? '?';

        $maxTomorrow  = $d['temperature_2m_max'][1]              ?? '?';
        $minTomorrow  = $d['temperature_2m_min'][1]              ?? '?';
        $rainTomorrow = $d['precipitation_sum'][1]               ?? '?';
        $probTomorrow = $d['precipitation_probability_max'][1]   ?? null;

        // Température
        if ($this->match($q, ['température','temperature','chaud','froid','degré','combien'])) {
            return "🌡️ Actuellement **{$temp}°C** (ressenti {$feels}°C). "
                . ($temp > 30 ? "Il fait bien chaud !" : ($temp < 10 ? "Couvrez-vous !" : "Température agréable."));
        }

        // Humidité
        if ($this->match($q, ['humidité','humide','humid'])) {
            return "💧 L'humidité relative est de **{$humidity}%**. "
                . ($humidity > 80 ? "Air très humide." : ($humidity < 30 ? "Air très sec." : "Confort correct."));
        }

        // Vent
        if ($this->match($q, ['vent','wind','souffle','rafale'])) {
            $desc = $wind > 60 ? "⚠️ Vent fort !" : ($wind > 30 ? "Vent modéré." : "Vent faible.");
            return "💨 Vitesse du vent : **{$wind} km/h**. {$desc}";
        }

        // Pluie / précipitations
        if ($this->match($q, ['pluie','pleuvoir','précipitation','parapluie','rain'])) {
            $prob = $probTomorrow !== null ? " (probabilité {$probTomorrow}%)" : '';
            return "🌧️ Précipitations actuelles : **{$precip} mm**. "
                . "Demain : **{$rainTomorrow} mm**{$prob}.";
        }

        // Demain
        if ($this->match($q, ['demain','tomorrow','lendemain'])) {
            return "📅 Demain : max **{$maxTomorrow}°C**, min **{$minTomorrow}°C**, "
                . "précipitations **{$rainTomorrow} mm**"
                . ($probTomorrow !== null ? " (prob. {$probTomorrow}%)" : '') . ".";
        }

        // Alerte
        if ($this->match($q, ['alerte','danger','risque','attention'])) {
            $alerts = [];
            if ((float)$temp > 38)    $alerts[] = "🔥 Chaleur extrême ({$temp}°C)";
            if ((float)$wind > 60)    $alerts[] = "💨 Vent fort ({$wind} km/h)";
            if ($probTomorrow >= 80)  $alerts[] = "🌧️ Forte pluie demain ({$probTomorrow}%)";
            return $alerts
                ? "⚠️ Alertes actives :\n" . implode("\n", $alerts)
                : "✅ Aucune alerte météo en ce moment.";
        }

        // Général / météo
        if ($this->match($q, ['météo','meteo','temps','weather','conditions'])) {
            return "⛅ Météo actuelle : **{$temp}°C**, humidité **{$humidity}%**, "
                . "vent **{$wind} km/h**, précipitations **{$precip} mm**.";
        }

        return "Je suis spécialisé en météo 🌤️. Posez-moi des questions sur la température, "
             . "l'humidité, le vent, la pluie ou les prévisions de demain !";
    }

    private function match(string $text, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if (str_contains($text, $kw)) return true;
        }
        return false;
    }
}
