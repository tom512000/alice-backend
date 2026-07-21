<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client minimal pour l'API Gemini (Google AI Studio) — un seul point d'entrée
 * (generateContent) réutilisé par les différentes fonctionnalités IA du DPI.
 * Pas de SDK officiel PHP mature pour Gemini : appel REST direct via
 * symfony/http-client, déjà une dépendance du projet.
 */
class GeminiClient
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $geminiApiKey,
        private readonly string $geminiModel = 'gemini-flash-lite-latest',
    ) {}

    /**
     * @param array<string, mixed>|null $responseSchema Schéma JSON (format Gemini) pour contraindre la sortie ;
     *   quand fourni, la réponse est un JSON valide respectant ce schéma.
     * @throws \RuntimeException si l'appel échoue ou si la clé API n'est pas configurée
     */
    public function generate(string $prompt, ?string $systemInstruction = null, ?array $responseSchema = null): string
    {
        if ($this->geminiApiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY non configurée.');
        }

        $body = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
        ];

        if ($systemInstruction !== null) {
            $body['systemInstruction'] = ['parts' => [['text' => $systemInstruction]]];
        }

        $generationConfig = [];
        if ($responseSchema !== null) {
            $generationConfig['responseMimeType'] = 'application/json';
            $generationConfig['responseSchema'] = $responseSchema;
        }
        if ($generationConfig !== []) {
            $body['generationConfig'] = $generationConfig;
        }

        $response = $this->httpClient->request(
            'POST',
            sprintf(self::ENDPOINT, $this->geminiModel, $this->geminiApiKey),
            ['json' => $body, 'timeout' => 25]
        );

        $data = $response->toArray(false);

        if (isset($data['error'])) {
            throw new \RuntimeException('Erreur API Gemini : ' . ($data['error']['message'] ?? 'inconnue'));
        }

        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($text === null) {
            throw new \RuntimeException('Réponse Gemini vide ou inattendue.');
        }

        return $text;
    }
}
