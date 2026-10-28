<?php

namespace App\Services\Llm;

use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiLlmClient implements LlmClient
{
    public function __construct(private readonly string $apiKey, private readonly FakeLlmClient $fallback) {}

    /** @param list<string> $comments */
    public function nameTheme(array $comments): string
    {
        try {
            $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
            $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])
                ->connectTimeout(3)
                ->timeout(12)
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                    [
                        'contents' => [[
                            'parts' => [[
                                'text' => "Name this cluster of fictional customer feedback in 2–5 concise words. Return only the label. Do not infer personal information.\n\n".implode("\n- ", $comments),
                            ]],
                        ]],
                        'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 24],
                    ],
                );

            $label = trim((string) $response->json('candidates.0.content.parts.0.text', ''));
            if ($response->successful() && $label !== '') {
                return mb_substr(trim($label, " \t\n\r\0\x0B\"'`"), 0, 60);
            }
        } catch (Throwable) {
            // A labeling service outage must never interrupt browsing or clustering.
        }

        return $this->fallback->nameTheme($comments);
    }
}
