<?php

namespace App\Services;

use App\Exceptions\GeminiException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    public function generateJson(string $prompt, array $images = [], bool $webSearch = false, ?string $model = null): array
    {
        $text = $this->generateText($prompt, $images, $webSearch, $model);

        return $this->decodeJson($text);
    }

    public function generateText(string $prompt, array $images = [], bool $webSearch = false, ?string $model = null): string
    {
        $key = config('services.gemini.key');
        if (! filled($key)) {
            throw new GeminiException('Gemini API key is missing. Add GEMINI_API_KEY to your .env file.');
        }

        $parts = [['text' => $prompt]];
        foreach ($images as $image) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $image['mime'],
                    'data' => $image['data'],
                ],
            ];
        }

        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => $parts,
            ]],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 8192,
            ],
        ];

        if ($webSearch) {
            $payload['tools'] = [['google_search' => (object) []]];
        }

        $primaryModel = $model ?: ($images
            ? config('services.gemini.vision_model', config('services.gemini.model', 'gemini-flash-lite-latest'))
            : config('services.gemini.model', 'gemini-flash-lite-latest'));

        $modelsToTry = array_unique(array_filter([
            $primaryModel,
            'gemini-flash-lite-latest',
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
            'gemini-3.8-flash',
        ]));

        $lastResponse = null;
        $lastException = null;

        foreach ($modelsToTry as $targetModel) {
            try {
                $response = $this->post($targetModel, $payload);
            } catch (Throwable $e) {
                Log::warning("Gemini model {$targetModel} connection failed: " . $e->getMessage());
                $lastException = $e;
                continue;
            }

            if ($webSearch && $response->status() === 400) {
                Log::warning('Gemini web search tool rejected, retrying without grounding.', [
                    'model' => $targetModel,
                    'body' => $response->body(),
                ]);
                unset($payload['tools']);
                try {
                    $response = $this->post($targetModel, $payload);
                } catch (Throwable $e) {
                    $lastException = $e;
                    continue;
                }
            }

            if ($response->successful()) {
                $text = $this->extractText($response->json());
                if ($text !== '') {
                    return $text;
                }
            }

            $lastResponse = $response;
            $status = $response->status();
            // If model not found (404), temporarily overloaded (503), or rate limited (429), try next fallback model
            if (in_array($status, [404, 429, 500, 503], true)) {
                Log::warning("Gemini model {$targetModel} returned HTTP {$status}, trying fallback model if available.", [
                    'body' => $response->body(),
                ]);
                continue;
            }

            // For client errors (e.g., 401/403 auth issues), fail immediately
            throw $this->unavailableException($response);
        }

        if ($lastResponse && $lastResponse->failed()) {
            throw $this->unavailableException($lastResponse);
        }

        if ($lastException) {
            throw new GeminiException('Gemini connection failed: ' . $lastException->getMessage());
        }

        throw new GeminiException('Gemini returned an empty response. Please try again.');
    }

    public function describeImage(string $absolutePath, string $mime, string $instruction): string
    {
        if (! file_exists($absolutePath) || ! is_file($absolutePath)) {
            throw new GeminiException('The uploaded image could not be read from disk.');
        }

        $bytes = file_get_contents($absolutePath);
        if ($bytes === false) {
            throw new GeminiException('The uploaded image could not be read from disk.');
        }

        return $this->generateText($instruction, [[
            'mime' => $mime ?: 'image/jpeg',
            'data' => base64_encode($bytes),
        ]]);
    }

    public function describePdf(string $absolutePath, string $instruction): string
    {
        if (! file_exists($absolutePath) || ! is_file($absolutePath)) {
            throw new GeminiException('The uploaded PDF could not be read from disk.');
        }

        $bytes = file_get_contents($absolutePath);
        if ($bytes === false) {
            throw new GeminiException('The uploaded PDF could not be read from disk.');
        }

        return $this->generateText($instruction, [[
            'mime' => 'application/pdf',
            'data' => base64_encode($bytes),
        ]]);
    }

    protected function post(string $model, array $payload): Response
    {
        $base = rtrim((string) config('services.gemini.base_url'), '/');
        $url = $base.'/models/'.$model.':generateContent';

        return Http::timeout(55)
            ->connectTimeout(15)
            ->withoutVerifying()
            ->acceptJson()
            ->withOptions([
                'curl' => [
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ],
            ])
            ->withQueryParameters(['key' => config('services.gemini.key')])
            ->post($url, $payload);
    }

    protected function extractText(?array $json): string
    {
        $parts = data_get($json, 'candidates.0.content.parts', []);
        $chunks = [];
        foreach ($parts as $part) {
            if (! empty($part['text'])) {
                $chunks[] = $part['text'];
            }
        }

        return trim(implode("\n", $chunks));
    }

    public function decodeJson(string $text): array
    {
        $clean = trim($text);
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;

        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');
        if ($start === false || $end === false || $end <= $start) {
            throw new GeminiException('Gemini did not return valid JSON. Please try generating again.');
        }

        $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);
        if (! is_array($decoded)) {
            throw new GeminiException('Gemini did not return valid JSON. Please try generating again.');
        }

        return $decoded;
    }

    protected function unavailableException(Response $response): GeminiException
    {
        $status = $response->status();
        $message = data_get($response->json(), 'error.message') ?: $response->body();

        Log::error('Gemini API request failed', [
            'status' => $status,
            'body' => $response->body(),
        ]);

        if ($status === 401 || $status === 403) {
            return new GeminiException('Gemini rejected the API key. Check GEMINI_API_KEY in your .env file.');
        }

        if ($status === 429) {
            return new GeminiException('Gemini is rate-limited right now. Wait a moment and try again. Existing website data was not changed.');
        }

        return new GeminiException('Gemini is unavailable (HTTP '.$status.'). Existing website data was not changed. '.$message);
    }
}
