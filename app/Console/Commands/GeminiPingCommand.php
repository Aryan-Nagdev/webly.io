<?php

namespace App\Console\Commands;

use App\Services\GeminiService;
use Illuminate\Console\Command;
use Throwable;

class GeminiPingCommand extends Command
{
    protected $signature = 'gemini:ping {--models : List supported models from the API} {--model= : Specific model to test} {--raw : Run raw verbose curl test}';

    protected $description = 'Send a tiny JSON request to Gemini using GEMINI_API_KEY from .env';

    public function handle(GeminiService $gemini): int
    {
        $key = config('services.gemini.key');
        if (! filled($key)) {
            $this->error('Gemini API key is missing.');
            return self::FAILURE;
        }

        if ($this->option('raw')) {
            $modelName = $this->option('model') ?: 'gemini-3.8-flash';
            $this->info("Running raw curl to {$modelName}...");
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$key}";
            $payload = json_encode([
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => 'Hello']],
                ]],
            ]);

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            $body = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            $this->line("HTTP Code: {$httpCode}");
            $this->line("Error: {$err}");
            $this->line("Body: {$body}");
            return $httpCode === 200 ? self::SUCCESS : self::FAILURE;
        }
        if ($this->option('models')) {
            $this->info('Querying available models...');
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(15)
                    ->acceptJson()
                    ->get('https://generativelanguage.googleapis.com/v1beta/models', ['key' => $key]);

                if ($response->failed()) {
                    $this->error('Failed to list models: HTTP ' . $response->status() . ' - ' . $response->body());
                    return self::FAILURE;
                }

                $models = $response->json('models', []);
                $this->info('Available models: ' . count($models));
                foreach ($models as $m) {
                    $name = str_replace('models/', '', $m['name'] ?? '');
                    $methods = implode(',', $m['supportedGenerationMethods'] ?? []);
                    if (str_contains($methods, 'generateContent')) {
                        $this->line(" - <info>{$name}</info> ({$methods})");
                    }
                }
                return self::SUCCESS;
            } catch (Throwable $e) {
                $this->error('Exception listing models: ' . $e->getMessage());
                return self::FAILURE;
            }
        }

        $modelName = $this->option('model') ?: config('services.gemini.model');
        $this->info("Calling Gemini model {$modelName}...");

        try {
            $json = $gemini->generateJson('Return JSON only: {"ok": true, "note": "ping"}. Do not invent anything else.', [], false, $modelName);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->line(json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
