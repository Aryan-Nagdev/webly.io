<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class LinkFetcher
{
    public function fetchMany(array $labeledUrls): array
    {
        if (empty($labeledUrls)) {
            return [];
        }

        $results = [];
        $pending = [];

        foreach ($labeledUrls as $label => $url) {
            $cleanUrl = trim((string) $url);
            if ($cleanUrl === '') {
                $results[$label] = array_merge($this->failure($cleanUrl, 'Empty URL.'), ['label' => $label]);
                continue;
            }
            if (! preg_match('#^https?://#i', $cleanUrl)) {
                $results[$label] = array_merge($this->failure($cleanUrl, 'Only public http and https URLs can be fetched.'), ['label' => $label]);
                continue;
            }
            if (! $this->isPublicUrl($cleanUrl)) {
                $results[$label] = array_merge($this->failure($cleanUrl, 'This URL points to a private or local address and was blocked.'), ['label' => $label]);
                continue;
            }

            if (! app()->runningUnitTests()) {
                $cached = Cache::get('link_fetch:' . sha1($cleanUrl));
                if (is_array($cached)) {
                    $results[$label] = array_merge($cached, ['label' => $label]);
                    continue;
                }
            }

            $pending[$label] = $cleanUrl;
        }

        if (! empty($pending)) {
            $responses = Http::pool(function (Pool $pool) use ($pending) {
                $headers = [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ];
                foreach ($pending as $label => $url) {
                    $pool->as((string) $label)
                        ->timeout(7)
                        ->connectTimeout(4)
                        ->withoutVerifying()
                        ->withOptions(['allow_redirects' => ['max' => 4]])
                        ->withHeaders($headers)
                        ->get($url);
                }
            });

            foreach ($pending as $label => $url) {
                $res = $responses[(string) $label] ?? null;
                if ($res instanceof Throwable || ! $res) {
                    $msg = $res instanceof Throwable ? $res->getMessage() : 'Request timed out.';
                    $results[$label] = array_merge($this->failure($url, 'Could not fetch this link: ' . $msg), ['label' => $label]);
                    continue;
                }

                $parsed = $this->parseResponse($url, $res);
                $results[$label] = array_merge($parsed, ['label' => $label]);
                if ($parsed['ok'] && ! app()->runningUnitTests()) {
                    Cache::put('link_fetch:' . sha1($url), $parsed, 900);
                }
            }
        }

        // Preserve original label ordering
        $ordered = [];
        foreach ($labeledUrls as $label => $url) {
            if (isset($results[$label])) {
                $ordered[] = $results[$label];
            }
        }

        return $ordered;
    }

    public function fetch(string $url): array
    {
        $url = trim($url);
        if ($url === '') {
            return $this->failure($url, 'Empty URL.');
        }

        if (! preg_match('#^https?://#i', $url)) {
            return $this->failure($url, 'Only public http and https URLs can be fetched.');
        }

        if (! $this->isPublicUrl($url)) {
            return $this->failure($url, 'This URL points to a private or local address and was blocked.');
        }

        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withoutVerifying()
                ->withOptions([
                    'allow_redirects' => ['max' => 5],
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    ],
                ])
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.9',
                    'Sec-Ch-Ua' => '"Chromium";v="124", "Google Chrome";v="124"',
                    'Sec-Ch-Ua-Mobile' => '?0',
                    'Sec-Ch-Ua-Platform' => '"Windows"',
                    'Sec-Fetch-Dest' => 'document',
                    'Sec-Fetch-Mode' => 'navigate',
                    'Sec-Fetch-Site' => 'none',
                    'Sec-Fetch-User' => '?1',
                    'Upgrade-Insecure-Requests' => '1',
                ])
                ->get($url);

            return $this->parseResponse($url, $response);
        } catch (Throwable $e) {
            return $this->failure($url, 'Could not fetch this link: '.$e->getMessage());
        }
    }

    protected function parseResponse(string $url, \Illuminate\Http\Client\Response $response): array
    {
        if ($response->failed()) {
            $status = $response->status();
            $host = parse_url($url, PHP_URL_HOST) ?: 'website';
            if ($status === 403) {
                return $this->failure($url, "Direct scraping blocked by {$host} security policy (HTTP 403). Web research will gather public facts.");
            }
            if ($status === 401 || $status === 999) {
                return $this->failure($url, "Platform {$host} requires sign-in to view full profile. Web research will gather public facts.");
            }
            if ($status === 404) {
                return $this->failure($url, "Page not found at {$url} (HTTP 404). Please verify the link.");
            }

            return $this->failure($url, "The page returned HTTP {$status}.");
        }

        $finalUrl = (string) $response->effectiveUri();
        if ($finalUrl && ! $this->isPublicUrl($finalUrl)) {
            return $this->failure($url, 'The redirected URL is not publicly accessible.');
        }

        $body = $response->body();
        if (strlen($body) > 1_500_000) {
            $body = substr($body, 0, 1_500_000);
        }

        return [
            'ok' => true,
            'url' => $url,
            'final_url' => $finalUrl ?: $url,
            'title' => $this->extractTitle($body),
            'description' => $this->extractMeta($body, 'description'),
            'json_ld' => $this->extractJsonLd($body),
            'images' => $this->extractImages($body, $finalUrl ?: $url),
            'text' => $this->extractVisibleText($body),
            'error' => null,
        ];
    }

    public function isPublicUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower($parts['host']);
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        if (str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        $resolved = @gethostbyname($host);
        if (filter_var($resolved, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($resolved, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        // If host cannot be resolved right now (e.g. offline or sandboxed environment), validate domain shape
        return str_contains($host, '.') && ! str_ends_with($host, '.local') && ! str_ends_with($host, '.internal');
    }

    protected function extractJsonLd(string $html): array
    {
        if (! preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches)) {
            return [];
        }

        $blocks = [];
        foreach ($matches[1] as $raw) {
            $decoded = json_decode(html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            if (is_array($decoded)) {
                $blocks[] = $decoded;
            }
        }

        return $blocks;
    }

    protected function extractTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $match)) {
            return html_entity_decode(trim(strip_tags($match[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $this->extractMeta($html, 'og:title');
    }

    protected function extractMeta(string $html, string $name): ?string
    {
        $patterns = [
            '/<meta[^>]+(?:name|property)=["\']'.preg_quote($name, '/').'["\'][^>]+content=["\']([^"\']+)["\']/i',
            '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:name|property)=["\']'.preg_quote($name, '/').'["\']/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $match)) {
                return html_entity_decode(trim($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return null;
    }

    protected function extractVisibleText(string $html): string
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $html) ?? $html;
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $html) ?? $html;
        $html = preg_replace('/<noscript\b[^>]*>.*?<\/noscript>/is', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return Str::limit(trim($text), 8000, '…');
    }

    protected function extractImages(string $html, string $baseUrl): array
    {
        $found = [];
        foreach (['og:image', 'twitter:image'] as $metaName) {
            $img = $this->extractMeta($html, $metaName);
            if ($img) {
                $found[] = $img;
            }
        }

        if (preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $matches)) {
            foreach (array_slice($matches[1], 0, 12) as $src) {
                $found[] = $src;
            }
        }

        $parsedBase = parse_url($baseUrl);
        $origin = ($parsedBase['scheme'] ?? 'https') . '://' . ($parsedBase['host'] ?? '');
        $out = [];
        foreach ($found as $raw) {
            $raw = html_entity_decode(trim($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($raw === '' || str_starts_with($raw, 'data:')) {
                continue;
            }
            if (str_starts_with($raw, '//')) {
                $raw = 'https:' . $raw;
            } elseif (str_starts_with($raw, '/') && $origin !== '://') {
                $raw = $origin . $raw;
            }
            if (! str_starts_with($raw, 'https://') || preg_match('/\.(svg|ico)(\?|$)/i', $raw)) {
                continue;
            }
            if (preg_match('/(logo|favicon|icon|avatar|pixel|tracker|badge)/i', $raw)) {
                continue;
            }
            if (! in_array($raw, $out, true) && $this->isPublicUrl($raw)) {
                $out[] = $raw;
            }
            if (count($out) >= 6) {
                break;
            }
        }

        return $out;
    }

    protected function failure(string $url, string $error): array
    {
        return [
            'ok' => false,
            'url' => $url,
            'final_url' => null,
            'title' => null,
            'description' => null,
            'json_ld' => [],
            'text' => '',
            'error' => $error,
        ];
    }
}
