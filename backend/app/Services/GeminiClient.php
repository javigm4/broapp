<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around Gemini's generateContent REST endpoint. Asks for
 * strict JSON output (responseMimeType) so callers never have to strip
 * markdown code fences out of the response themselves.
 */
class GeminiClient
{
    /** @return array<string, mixed>|null Decoded JSON, or null on any failure (network, non-200, malformed JSON). */
    public function generateJson(string $prompt): ?array
    {
        $key = config('services.gemini.key');
        $model = config('services.gemini.model');

        if (blank($key)) {
            Log::warning('GeminiClient: GEMINI_API_KEY not set, skipping call.');

            return null;
        }

        try {
            $response = Http::timeout(30)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$key}",
                [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.9,
                    ],
                ]
            );
        } catch (\Throwable $exception) {
            Log::warning('GeminiClient: request failed.', ['error' => $exception->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('GeminiClient: non-200 response.', ['status' => $response->status(), 'body' => $response->body()]);

            return null;
        }

        $text = $response->json('candidates.0.content.parts.0.text');

        if (! is_string($text)) {
            Log::warning('GeminiClient: unexpected response shape.', ['body' => $response->json()]);

            return null;
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            Log::warning('GeminiClient: response text was not valid JSON.', ['text' => $text]);

            return null;
        }

        return $decoded;
    }
}
