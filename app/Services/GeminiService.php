<?php

namespace App\Services;

use App\Exceptions\GeminiException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiService
{
    public function generateJson(string $prompt, array $images = [], bool $webSearch = false, ?string $model = null): array
    {
        $text = $this->generateText($prompt, $images, $webSearch, $model, true);

        try {
            return $this->decodeJson($text);
        } catch (GeminiException $e) {
            Log::warning('Gemini JSON decode failed on primary attempt, retrying with stronger fallback model.', [
                'preview' => mb_substr($text, 0, 500),
            ]);

            $fallbackModel = $model === 'gemini-flash-latest' ? 'gemini-3.8-flash' : 'gemini-flash-latest';
            $retryText = $this->generateText($prompt, $images, $webSearch, $fallbackModel, true);

            return $this->decodeJson($retryText);
        }
    }

    public function generateText(
        string $prompt,
        array $images = [],
        bool $webSearch = false,
        ?string $model = null,
        bool $jsonMode = false
    ): string {
        $key = config('services.gemini.key');
        if (! filled($key)) {
            throw new GeminiException('AI API key is missing. Add GEMINI_API_KEY to your environment variables.');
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

        $generationConfig = [
            'temperature' => 0.2,
            'maxOutputTokens' => 16384,
        ];

        if ($jsonMode && ! $webSearch) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => $parts,
            ]],
            'generationConfig' => $generationConfig,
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
            'gemini-flash-latest',
            'gemini-3.8-flash',
        ]));

        $lastResponse = null;
        $lastException = null;

        foreach ($modelsToTry as $targetModel) {
            $requestPayload = $payload;

            try {
                $response = $this->post($targetModel, $requestPayload);
            } catch (Throwable $e) {
                Log::warning("Gemini model {$targetModel} connection failed: " . $e->getMessage());
                $lastException = $e;
                continue;
            }

            if ($response->status() === 400 && ($webSearch || isset($requestPayload['generationConfig']['responseMimeType']))) {
                Log::warning('Gemini 400 response, retrying without tools/responseMimeType.', [
                    'model' => $targetModel,
                    'body' => $response->body(),
                ]);
                unset($requestPayload['tools'], $requestPayload['generationConfig']['responseMimeType']);
                try {
                    $response = $this->post($targetModel, $requestPayload);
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
            throw new GeminiException('AI connection failed: ' . $lastException->getMessage());
        }

        throw new GeminiException('AI returned an empty response. Please try again.');
    }

    public function describeImage(string $absolutePath, string $mime, string $instruction, bool $jsonMode = false): string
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
        ]], false, null, $jsonMode);
    }

    public function describePdf(string $absolutePath, string $instruction, bool $jsonMode = true): string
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
        ]], false, null, $jsonMode);
    }

    protected function post(string $model, array $payload): Response
    {
        $base = rtrim((string) config('services.gemini.base_url'), '/');
        $url = $base.'/models/'.$model.':generateContent';

        return Http::timeout(85)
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
            if (! empty($part['thought'])) {
                continue;
            }
            if (! empty($part['text'])) {
                $chunks[] = $part['text'];
            }
        }

        return trim(implode("\n", $chunks));
    }

    public function decodeJson(string $text): array
    {
        $clean = trim($text);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $clean, $matches)) {
            $clean = trim($matches[1]);
        } else {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
            $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
        }

        $decoded = json_decode($clean, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $slice = substr($clean, $start, $end - $start + 1);
            $decoded = json_decode($slice, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
            if (is_array($decoded)) {
                return $decoded;
            }

            // Repair trailing commas or raw control characters
            $repaired = preg_replace('/,\s*([}\]])/', '$1', $slice) ?? $slice;
            $repaired = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $repaired) ?? $repaired;
            $decoded = json_decode($repaired, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        Log::warning('Gemini JSON decode failed', [
            'length' => strlen($clean),
            'head' => mb_substr($clean, 0, 400),
            'tail' => mb_substr($clean, -400),
        ]);

        throw new GeminiException('AI did not return a valid website response. Please try generating again.');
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
            return new GeminiException('AI rejected the API key. Check GEMINI_API_KEY in your environment variables.');
        }

        if ($status === 429) {
            return new GeminiException('AI is rate-limited right now. Wait a moment and try again. Existing website data was not changed.');
        }

        return new GeminiException('AI service is temporarily unavailable (HTTP '.$status.'). Existing website data was not changed. '.$message);
    }
}
