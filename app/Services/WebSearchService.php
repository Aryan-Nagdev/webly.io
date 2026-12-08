<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WebSearchService
{
    public function __construct(protected GeminiService $gemini) {}

    public function searchBusiness(Business $business, array $fetchedLinks = []): array
    {
        $name = $business->name ?: 'Unknown business name';
        $city = $business->city ?: 'Unknown city';
        $knownUrls = collect($fetchedLinks)->pluck('url')->filter()->implode(', ');
        $cacheKey = 'web_search:' . sha1($name . '|' . $city . '|' . $knownUrls);

        if (! app()->runningUnitTests()) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && ($cached['ok'] ?? false)) {
                return $cached;
            }
        }

        $prompt = <<<PROMPT
Search the public web for this business and return JSON only.

Business name (may be missing): {$name}
City (may be missing): {$city}
Known URLs: {$knownUrls}

Return JSON:
{
  "found": true or false,
  "facts": [
    {"fact": "only a fact you found", "source_url": "https://...", "confidence": "high|medium|low"}
  ],
  "conflicts": ["describe contradictions between sources"],
  "notes": "what you could not verify"
}

Rules:
- Include only information you actually found on the public web.
- Never invent phone numbers, addresses, hours, reviews, or owners.
- If you cannot find the business, set found=false and facts=[].
PROMPT;

        try {
            $json = $this->gemini->generateJson($prompt, [], true);

            $result = [
                'ok' => true,
                'provider' => 'gemini_google_search',
                'result' => $json,
                'error' => null,
            ];

            if (! app()->runningUnitTests()) {
                Cache::put($cacheKey, $result, 1800);
            }

            return $result;
        } catch (Throwable $e) {
            Log::warning('Gemini web search failed; trying DuckDuckGo fallback.', [
                'error' => $e->getMessage(),
            ]);

            $fallback = $this->duckDuckGo($name, $city);
            if ($fallback['ok']) {
                $fallback['gemini_error'] = $e->getMessage();

                return $fallback;
            }

            return [
                'ok' => false,
                'provider' => 'none',
                'result' => null,
                'error' => 'Web search failed: '.$e->getMessage().($fallback['error'] ? ' Fallback: '.$fallback['error'] : ''),
            ];
        }
    }

    public function duckDuckGo(string $name, string $city): array
    {
        $query = trim($name.' '.$city);
        if ($query === '' || $query === 'Unknown business name Unknown city') {
            return [
                'ok' => false,
                'provider' => 'duckduckgo',
                'result' => null,
                'error' => 'Not enough business name/city information to search the web.',
            ];
        }

        try {
            $response = Http::timeout(12)
                ->acceptJson()
                ->get('https://api.duckduckgo.com/', [
                    'q' => $query,
                    'format' => 'json',
                    'no_html' => 1,
                    'skip_disambig' => 1,
                ]);

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'provider' => 'duckduckgo',
                    'result' => null,
                    'error' => 'DuckDuckGo returned HTTP '.$response->status().'.',
                ];
            }

            $data = $response->json();
            if (! is_array($data)) {
                return [
                    'ok' => false,
                    'provider' => 'duckduckgo',
                    'result' => null,
                    'error' => 'DuckDuckGo did not return JSON.',
                ];
            }

            $facts = [];
            $abstract = trim((string) ($data['AbstractText'] ?? ''));
            $abstractUrl = $data['AbstractURL'] ?? null;
            if ($abstract !== '') {
                $facts[] = [
                    'fact' => $abstract,
                    'source_url' => $abstractUrl,
                    'confidence' => 'medium',
                ];
            }

            foreach ($data['RelatedTopics'] ?? [] as $topic) {
                if (! is_array($topic) || empty($topic['Text'])) {
                    continue;
                }
                $facts[] = [
                    'fact' => $topic['Text'],
                    'source_url' => $topic['FirstURL'] ?? null,
                    'confidence' => 'low',
                ];
                if (count($facts) >= 8) {
                    break;
                }
            }

            return [
                'ok' => true,
                'provider' => 'duckduckgo',
                'result' => [
                    'found' => count($facts) > 0,
                    'facts' => $facts,
                    'conflicts' => [],
                    'notes' => count($facts) === 0
                        ? 'DuckDuckGo Instant Answer returned no verified facts for this query.'
                        : 'Facts came from DuckDuckGo Instant Answer, not from Gemini grounding.',
                    'heading' => $data['Heading'] ?? null,
                    'abstract_url' => $abstractUrl,
                ],
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'provider' => 'duckduckgo',
                'result' => null,
                'error' => 'DuckDuckGo search failed: '.$e->getMessage(),
            ];
        }
    }
}
