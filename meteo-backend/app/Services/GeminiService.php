<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    private string $apiKey;
    private string $model;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey  = config('services.gemini.api_key');
        $this->model   = config('services.gemini.model', 'gemini-flash-latest');
        $this->baseUrl = 'https://generativelanguage.googleapis.com/v1beta/models';
    }

    /**
     * Envoie la question + le contexte météo à Gemini et renvoie la réponse texte.
     */
    public function ask(string $question, array $weather, array $forecast): string
    {
        if (empty($this->apiKey)) {
            return "⚠️ Le service IA n'est pas configuré (clé API manquante).";
        }

        $prompt = $this->buildPrompt($question, $weather, $forecast);

        try {
            $response = Http::timeout(20)
                ->withHeaders(['x-goog-api-key' => $this->apiKey])
                ->post("{$this->baseUrl}/{$this->model}:generateContent", [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature'     => 0.7,
                        'maxOutputTokens' => 1024,
                    ],
                ]);

            if ($response->failed()) {
                Log::error('Gemini API error', ['status' => $response->status(), 'body' => $response->body()]);

                if (config('app.debug')) {
                    $msg = $response->json('error.message', $response->body());
                    return "🔧 [DEBUG] Erreur Gemini {$response->status()} : {$msg}";
                }

                return "Désolé, je n'ai pas pu contacter l'assistant IA pour le moment.";
            }

            $finishReason = $response->json('candidates.0.finishReason');
            if ($finishReason === 'MAX_TOKENS') {
                Log::warning('Gemini response truncated (MAX_TOKENS)', ['question' => $question]);
            }

            $text = $response->json('candidates.0.content.parts.0.text');

            return $text ? trim($text) : "Je n'ai pas de réponse à te proposer pour cette question.";
        } catch (\Throwable $e) {
            Log::error('Gemini API exception', ['message' => $e->getMessage()]);

            if (config('app.debug')) {
                return "🔧 [DEBUG] Exception : {$e->getMessage()}";
            }

            return "Désolé, une erreur est survenue en contactant l'assistant IA.";
        }
    }

    private function buildPrompt(string $question, array $weather, array $forecast): string
    {
        $c = $weather['current'] ?? [];
        $d = $forecast['daily']  ?? [];

        if (empty($c) && empty($d)) {
            $context = "Les données météo en temps réel sont momentanément indisponibles (service externe injoignable).";
        } else {
            $context = sprintf(
                "Météo actuelle : température %s°C (ressenti %s°C), humidité %s%%, vent %s km/h, précipitations %s mm.\n"
                . "Prévisions demain : max %s°C, min %s°C, précipitations %s mm.",
                $c['temperature_2m']       ?? '?',
                $c['apparent_temperature'] ?? '?',
                $c['relative_humidity_2m'] ?? '?',
                $c['wind_speed_10m']       ?? '?',
                $c['precipitation']        ?? '?',
                $d['temperature_2m_max'][1] ?? '?',
                $d['temperature_2m_min'][1] ?? '?',
                $d['precipitation_sum'][1]  ?? '?',
            );
        }

        return <<<PROMPT
Tu es un assistant météo francophone, amical et concis (3-4 phrases maximum).
Utilise les données ci-dessous pour répondre à la question de l'utilisateur.
Si la question ne concerne pas la météo, réponds poliment que tu es spécialisé en météo.
Si les données météo sont indiquées comme indisponibles, dis-le clairement à l'utilisateur au lieu d'inventer des chiffres.

Données :
{$context}

Question de l'utilisateur : "{$question}"
PROMPT;
    }
}
