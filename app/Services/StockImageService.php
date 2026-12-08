<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessFile;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StockImageService
{
    public function __construct(protected GeminiService $gemini) {}

    public function search(string $query, int $limit = 8): array
    {
        $cleanQuery = trim(preg_replace('/\s+/', ' ', $query) ?? '');
        if ($cleanQuery === '') {
            return [];
        }

        $cacheKey = 'stock_search:' . sha1($cleanQuery . ':' . $limit);
        if (! app()->runningUnitTests()) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $responses = Http::pool(function (Pool $pool) use ($cleanQuery, $limit) {
            $headers = ['User-Agent' => 'WeblyStudio/1.0'];
            $pool->as('openverse')
                ->timeout(7)
                ->connectTimeout(4)
                ->withoutVerifying()
                ->withHeaders($headers)
                ->get('https://api.openverse.org/v1/images/', [
                    'q' => $cleanQuery,
                    'page_size' => min(18, max(8, $limit * 2)),
                    'mature' => 'false',
                ]);
            $pool->as('commons')
                ->timeout(7)
                ->connectTimeout(4)
                ->withoutVerifying()
                ->withHeaders($headers)
                ->get('https://commons.wikimedia.org/w/api.php', [
                    'action' => 'query',
                    'generator' => 'search',
                    'gsrnamespace' => 6,
                    'gsrsearch' => $cleanQuery,
                    'gsrlimit' => min(12, max(6, $limit * 2)),
                    'prop' => 'imageinfo',
                    'iiprop' => 'url|mime|size',
                    'iiurlwidth' => 1280,
                    'format' => 'json',
                ]);
        });

        $results = array_merge(
            $this->parseOpenverseResponse($responses['openverse'] ?? null),
            $this->parseCommonsResponse($responses['commons'] ?? null)
        );

        if (count($results) < $limit) {
            $results = array_merge($results, $this->searchWikipedia($cleanQuery, $limit - count($results)));
        }

        $seen = [];
        $unique = [];
        foreach ($results as $item) {
            $url = $item['url'] ?? '';
            if ($url === '' || isset($seen[$url])) {
                continue;
            }
            if ($this->isIrrelevantTitle((string) ($item['title'] ?? ''))) {
                continue;
            }
            $seen[$url] = true;
            $unique[] = $item;
            if (count($unique) >= $limit) {
                break;
            }
        }

        if (! empty($unique) && ! app()->runningUnitTests()) {
            Cache::put($cacheKey, $unique, 1800);
        }

        return $unique;
    }

    /**
     * Find real image candidates in parallel, validate image bytes, deduplicate by hash,
     * and verify matches with AI Vision in a single batch call before saving.
     */
    public function autoPopulateVerifiedForBusiness(Business $business, int $targetCount = 5, bool $allowInTests = false): int
    {
        if (! $allowInTests && app()->runningUnitTests()) {
            return 0;
        }

        $existingPhotos = $business->photos()->get();
        if ($existingPhotos->count() >= $targetCount) {
            return 0;
        }

        $existingHashes = [];
        $existingUrls = [];
        foreach ($existingPhotos as $p) {
            $meta = $p->visualMetadata();
            if (! empty($meta['image_hash'])) {
                $existingHashes[$meta['image_hash']] = true;
            }
            if (! empty($meta['source_url'])) {
                $existingUrls[$meta['source_url']] = true;
            }
        }

        $context = $this->buildBusinessContext($business);
        $candidates = $this->collectCandidateUrls($business, $context);

        $toDownload = [];
        foreach ($candidates as $item) {
            $url = $item['url'] ?? '';
            if ($url === '' || isset($existingUrls[$url]) || isset($toDownload[$url])) {
                continue;
            }
            $toDownload[$url] = (string) ($item['title'] ?? '');
            if (count($toDownload) >= 9) {
                break;
            }
        }

        if (empty($toDownload)) {
            return 0;
        }

        $downloadedPool = $this->downloadPool($toDownload, $existingHashes);
        if (empty($downloadedPool)) {
            return 0;
        }

        $needed = $targetCount - $existingPhotos->count();
        $batchToVerify = array_slice($downloadedPool, 0, 6);
        $verdicts = $this->verifyBatchWithVision($batchToVerify, $context);

        if ($verdicts === null) {
            // Clean fallback to individual verification if batch call format wasn't supported
            $added = 0;
            foreach ($batchToVerify as $cand) {
                if ($added >= $needed) {
                    break;
                }
                if ($this->verifyAndSaveSingle($business, $cand, $context)) {
                    $added++;
                }
            }

            return $added;
        }

        $added = 0;
        foreach ($batchToVerify as $idx => $cand) {
            if ($added >= $needed) {
                break;
            }
            $verdict = $verdicts[$idx] ?? null;
            if (! is_array($verdict) || ($verdict['verified_match'] ?? false) !== true) {
                continue;
            }
            if ($this->persistVerifiedImage($business, $cand, $verdict)) {
                $added++;
            }
        }

        return $added;
    }

    public function downloadAndVerifyForBusiness(
        Business $business,
        string $imageUrl,
        string $businessContext,
        string $fallbackTitle = ''
    ): ?BusinessFile {
        $downloaded = $this->downloadBytes($imageUrl);
        if (! $downloaded) {
            return null;
        }

        $cand = array_merge($downloaded, ['url' => $imageUrl, 'title' => $fallbackTitle]);
        return $this->verifyAndSaveSingle($business, $cand, $businessContext);
    }

    public function downloadToBusiness(
        Business $business,
        string $imageUrl,
        string $title = '',
        string $recommendedSection = 'gallery'
    ): ?BusinessFile {
        $downloaded = $this->downloadBytes($imageUrl);
        if (! $downloaded) {
            return null;
        }

        $filename = Str::slug(Str::limit($title ?: 'photo', 40, '')) ?: 'photo';
        $originalName = $filename . '-' . Str::lower(Str::random(4)) . '.' . $downloaded['ext'];
        $path = 'businesses/' . $business->id . '/photo/' . Str::uuid() . '.' . $downloaded['ext'];

        Storage::disk('local')->put($path, $downloaded['body']);

        $meta = [
            'caption' => $title ?: $business->displayName(),
            'description' => $title ?: 'Business visual',
            'detected_text' => '',
            'recommended_section' => $recommendedSection,
            'quality' => 'high',
            'orientation' => $downloaded['orientation'],
            'source_url' => $imageUrl,
            'image_hash' => $downloaded['hash'],
            'is_relevant' => true,
            'relevance_reason' => 'Selected by user',
        ];

        return $business->files()->create([
            'category' => 'photo',
            'original_name' => $originalName,
            'disk' => 'local',
            'path' => $path,
            'mime' => $downloaded['mime'],
            'size' => strlen($downloaded['body']),
            'extracted_text' => json_encode($meta),
            'extraction_status' => 'complete',
            'is_relevant' => true,
            'user_decision' => 'use',
        ]);
    }

    protected function verifyBatchWithVision(array $candidates, string $businessContext): ?array
    {
        try {
            $imagesPayload = [];
            foreach ($candidates as $cand) {
                $imagesPayload[] = [
                    'mime' => $cand['mime'],
                    'data' => base64_encode($cand['body']),
                ];
            }

            $count = count($candidates);
            $prompt = <<<PROMPT
You are verifying {$count} candidate images (indexed 0 to {$count}-1 in order) for this real business website:

Business Context:
{$businessContext}

Strict Verification Rules for EACH image index:
- Set verified_match = true ONLY if the image clearly and authentically matches this exact business, its real products/services, environment, or industry.
- Set verified_match = false if:
  * It is a random portrait/person/teacher/speaker unrelated to this business.
  * It belongs to a different industry (e.g., classroom photo for aerospace/real estate/restaurant).
  * It is a blurry graphic, meme, text slide, chart, map, or irrelevant logo/watermark.

Return JSON only:
{
  "verdicts": [
    {
      "index": 0,
      "verified_match": true,
      "reason": "short clear reason",
      "description": "factual description of what is in this photo",
      "recommended_section": "hero|about|services|products|projects|rooms|gallery"
    }
  ]
}
PROMPT;

            $decoded = $this->gemini->generateJson($prompt, $imagesPayload);
            if (! isset($decoded['verdicts']) || ! is_array($decoded['verdicts'])) {
                return null;
            }

            $byIndex = [];
            foreach ($decoded['verdicts'] as $row) {
                if (is_array($row) && isset($row['index'])) {
                    $byIndex[(int) $row['index']] = $row;
                }
            }

            return $byIndex;
        } catch (Throwable) {
            return null;
        }
    }

    protected function verifyAndSaveSingle(Business $business, array $cand, string $businessContext): ?BusinessFile
    {
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'verify_' . Str::random(10) . '.' . $cand['ext'];
        file_put_contents($tmpPath, $cand['body']);

        try {
            $prompt = <<<PROMPT
Verify whether this image authentically matches this real business before putting it on their public website.

Business Context:
{$businessContext}

Strict Verification Rules:
- Return verified_match = true ONLY if the image clearly and genuinely represents this exact business, its real products/services, environment, or industry.
- Return verified_match = false if it is an unrelated person/portrait, wrong industry, blurry slide, chart, map, or irrelevant logo.

Return JSON only:
{
  "verified_match": true,
  "reason": "short clear reason",
  "description": "factual description of what is in this photo",
  "recommended_section": "hero|about|services|products|projects|rooms|gallery"
}
PROMPT;

            $raw = $this->gemini->describeImage($tmpPath, $cand['mime'], $prompt, true);
            $verdict = $this->gemini->decodeJson($raw);

            if (($verdict['verified_match'] ?? false) !== true) {
                Log::info('Stock image rejected by AI Vision verification', [
                    'business' => $business->name,
                    'url' => $cand['url'],
                    'reason' => $verdict['reason'] ?? 'Unmatched',
                ]);
                return null;
            }

            return $this->persistVerifiedImage($business, $cand, $verdict);
        } catch (Throwable $e) {
            Log::warning('Image verification skipped due to error: ' . $e->getMessage(), ['url' => $cand['url']]);
            return null;
        } finally {
            @unlink($tmpPath);
        }
    }

    protected function persistVerifiedImage(Business $business, array $cand, array $verdict): ?BusinessFile
    {
        $section = (string) ($verdict['recommended_section'] ?? 'gallery');
        if (! in_array($section, ['hero', 'about', 'services', 'products', 'projects', 'rooms', 'gallery'], true)) {
            $section = 'gallery';
        }

        $description = trim((string) ($verdict['description'] ?? $cand['title'] ?? ''));
        $filename = Str::slug(Str::limit($description ?: ($business->name ?: 'photo'), 40, '')) ?: 'photo';
        $originalName = $filename . '-' . Str::lower(Str::random(4)) . '.' . $cand['ext'];
        $path = 'businesses/' . $business->id . '/photo/' . Str::uuid() . '.' . $cand['ext'];

        Storage::disk('local')->put($path, $cand['body']);

        $meta = [
            'caption' => $description ?: $business->displayName(),
            'description' => $description ?: 'Verified business photo',
            'detected_text' => '',
            'recommended_section' => $section,
            'quality' => 'high',
            'orientation' => $cand['orientation'],
            'source_url' => $cand['url'],
            'image_hash' => $cand['hash'],
            'is_relevant' => true,
            'relevance_reason' => (string) ($verdict['reason'] ?? 'Verified by AI Vision'),
        ];

        return $business->files()->create([
            'category' => 'photo',
            'original_name' => $originalName,
            'disk' => 'local',
            'path' => $path,
            'mime' => $cand['mime'],
            'size' => strlen($cand['body']),
            'extracted_text' => json_encode($meta),
            'extraction_status' => 'complete',
            'is_relevant' => true,
            'user_decision' => 'auto',
        ]);
    }

    protected function downloadPool(array $urlTitleMap, array &$seenHashes): array
    {
        $urls = array_keys($urlTitleMap);
        $responses = Http::pool(function (Pool $pool) use ($urls) {
            foreach ($urls as $i => $url) {
                $pool->as((string) $i)
                    ->timeout(8)
                    ->connectTimeout(4)
                    ->withHeaders(['User-Agent' => 'WeblyStudio/1.0'])
                    ->withoutVerifying()
                    ->get($url);
            }
        });

        $valid = [];
        foreach ($urls as $i => $url) {
            $res = $responses[(string) $i] ?? null;
            if ($res instanceof Throwable || ! $res || ! $res->successful()) {
                continue;
            }
            $validated = $this->validateImageBytes(
                $res->body(),
                (string) $res->header('Content-Type')
            );
            if (! $validated) {
                continue;
            }
            if (isset($seenHashes[$validated['hash']])) {
                continue;
            }
            $seenHashes[$validated['hash']] = true;
            $valid[] = array_merge($validated, [
                'url' => $url,
                'title' => $urlTitleMap[$url] ?? '',
            ]);
        }

        return $valid;
    }

    protected function collectCandidateUrls(Business $business, string $context): array
    {
        $candidates = [];

        // 1. Official website images scraped by LinkFetcher (highest accuracy)
        foreach ($business->collected_information['fetched_links'] ?? [] as $link) {
            foreach ($link['images'] ?? [] as $imgUrl) {
                $candidates[] = [
                    'url' => $imgUrl,
                    'title' => $link['title'] ?? $business->displayName(),
                ];
            }
        }

        // 2. AI-generated visual search queries based strictly on actual business context
        $queries = array_slice($this->generateVisualQueries($business, $context), 0, 3);
        foreach ($queries as $q) {
            $candidates = array_merge($candidates, $this->search($q, 4));
            if (count($candidates) >= 12) {
                break;
            }
        }

        return $candidates;
    }

    protected function generateVisualQueries(Business $business, string $context): array
    {
        try {
            $prompt = <<<PROMPT
Generate 3 concise, concrete 2-to-3-word stock photo search queries for this business so we can find high-quality real-world photographs.
Examples:
- Real estate company -> ["luxury modern villa", "modern living room", "luxury house exterior"]
- Space / rocket company -> ["space rocket launch", "satellite in orbit", "aerospace launch pad"]
- Restaurant -> ["indian restaurant food", "fine dining interior", "chef plated dish"]

Business Context:
{$context}

Return JSON only:
{"queries": ["query 1", "query 2", "query 3"]}
PROMPT;

            $json = $this->gemini->generateJson($prompt);
            $queries = array_values(array_filter(array_map(
                fn ($q) => is_string($q) ? trim($q) : '',
                $json['queries'] ?? []
            )));

            if (! empty($queries)) {
                return array_slice($queries, 0, 3);
            }
        } catch (Throwable) {
            // Fall back to deterministic keyword extraction
        }

        return $this->fallbackQueries($business);
    }

    protected function fallbackQueries(Business $business): array
    {
        $queries = [];
        $haystack = strtolower(
            ($business->name ?? '') . ' ' .
            ($business->notes ?? '') . ' ' .
            $business->files->where('category', '!=', 'photo')->pluck('extracted_text')->implode(' ')
        );

        $domainMap = [
            'spacex|space|satellite|rocket|aerospace|orbit|launch' => ['space rocket launch', 'orbital satellite earth', 'aerospace engineering'],
            'hotel|resort|suite|hospitality|villa' => ['luxury hotel suite interior', 'resort swimming pool', 'boutique hotel lobby'],
            'restaurant|cafe|dining|bistro|food|kitchen|coffee|menu' => ['gourmet restaurant food', 'artisan cafe dining', 'chef plated dish'],
            'clinic|hospital|medical|dental|doctor|health' => ['modern medical clinic', 'healthcare doctor consultation', 'wellness clinic interior'],
            'salon|spa|beauty|yoga|massage' => ['luxury spa wellness interior', 'beauty salon aesthetic', 'yoga retreat studio'],
            'gym|fitness|workout|athletic|sport' => ['modern fitness gym training', 'athlete gym interior', 'weightlifting workout'],
            'real estate|property|architecture|interior|apartment' => ['modern luxury architecture', 'contemporary interior design', 'modern house exterior'],
            'construction|builder|contractor|engineering' => ['modern building construction', 'architecture engineering site', 'commercial building'],
            'fashion|clothing|boutique|apparel|store' => ['fashion boutique showroom', 'modern retail store interior', 'minimalist apparel'],
            'coding|software|tech|saas|ai|developer' => ['modern technology workspace', 'software engineering office', 'digital innovation studio'],
        ];

        foreach ($domainMap as $pattern => $mappedQueries) {
            if (preg_match('/(' . $pattern . ')/i', $haystack)) {
                $queries = array_merge($queries, $mappedQueries);
                break;
            }
        }

        if ($business->name) {
            $queries[] = trim($business->name . ' ' . ($business->city ?: ''));
        }

        return array_values(array_unique(array_filter($queries)));
    }

    protected function buildBusinessContext(Business $business): string
    {
        $parts = array_filter([
            $business->name ? 'Business Name: ' . $business->name : null,
            $business->city ? 'Location: ' . $business->city : null,
            $business->notes ? 'Business Notes: ' . mb_substr($business->notes, 0, 800) : null,
            ! empty($business->collected_information['ai_summary']) ? 'Summary: ' . $business->collected_information['ai_summary'] : null,
        ]);

        $docSnippet = $business->files
            ->where('category', '!=', 'photo')
            ->pluck('extracted_text')
            ->filter()
            ->map(fn ($t) => mb_substr((string) $t, 0, 500))
            ->implode("\n");
        if ($docSnippet !== '') {
            $parts[] = 'Document Excerpts: ' . mb_substr($docSnippet, 0, 1000);
        }

        return implode("\n", $parts) ?: 'Business website';
    }

    protected function downloadBytes(string $imageUrl): ?array
    {
        try {
            $res = Http::timeout(10)
                ->connectTimeout(4)
                ->withHeaders(['User-Agent' => 'WeblyStudio/1.0'])
                ->withoutVerifying()
                ->get($imageUrl);

            if (! $res->successful()) {
                return null;
            }

            return $this->validateImageBytes($res->body(), (string) $res->header('Content-Type'));
        } catch (Throwable) {
            return null;
        }
    }

    protected function validateImageBytes(string $body, string $headerContentType = ''): ?array
    {
        $len = strlen($body);
        if ($len < 3000 || $len > 8 * 1024 * 1024) {
            return null;
        }

        $info = @getimagesizefromstring($body);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            return null;
        }

        // Reject tiny/icon images so cards & hero never look broken or pixelated
        if ($info[0] < 350 || $info[1] < 200) {
            return null;
        }

        $detectedMime = strtolower((string) ($info['mime'] ?? ''));
        $headerMime = strtolower(trim(explode(';', $headerContentType)[0]));
        $mime = $detectedMime ?: $headerMime;

        $extMap = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (! isset($extMap[$mime])) {
            return null;
        }

        $orientation = $info[0] > $info[1] ? 'landscape' : ($info[1] > $info[0] ? 'portrait' : 'square');

        return [
            'body' => $body,
            'mime' => $mime,
            'ext' => $extMap[$mime],
            'orientation' => $orientation,
            'hash' => sha1($body),
        ];
    }

    protected function isIrrelevantTitle(string $title): bool
    {
        if ($title === '') {
            return false;
        }

        return (bool) preg_match('/\b(logo|icon|flag|map|diagram|chart|graph|signature|seal|coat of arms|portrait|headshot|biography|screenshot)\b/i', $title);
    }

    protected function parseOpenverseResponse(mixed $res): array
    {
        if ($res instanceof Throwable || ! $res || ! $res->successful()) {
            return [];
        }

        $out = [];
        foreach ($res->json('results', []) as $row) {
            $url = $row['url'] ?? '';
            if (! is_string($url) || ! str_starts_with($url, 'https://')) {
                continue;
            }
            if (! preg_match('/\.(jpe?g|png|webp)(\?|$)/i', $url)) {
                continue;
            }
            $width = (int) ($row['width'] ?? 0);
            if ($width > 0 && $width < 500) {
                continue;
            }
            $out[] = [
                'url' => $url,
                'thumbnail' => $row['thumbnail'] ?? $url,
                'title' => trim((string) ($row['title'] ?? 'Photo')),
                'source' => 'openverse',
            ];
        }

        return $out;
    }

    protected function parseCommonsResponse(mixed $res): array
    {
        if ($res instanceof Throwable || ! $res || ! $res->successful()) {
            return [];
        }

        $out = [];
        foreach ($res->json('query.pages', []) as $page) {
            $info = $page['imageinfo'][0] ?? null;
            if (! is_array($info)) {
                continue;
            }
            $mime = strtolower((string) ($info['mime'] ?? ''));
            if (! in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true)) {
                continue;
            }
            if ((int) ($info['width'] ?? 0) < 650) {
                continue;
            }
            $url = $info['thumburl'] ?? $info['url'] ?? '';
            if (! is_string($url) || ! str_starts_with($url, 'https://')) {
                continue;
            }
            $title = preg_replace('/^File:/i', '', (string) ($page['title'] ?? 'Photo')) ?? 'Photo';
            $out[] = [
                'url' => $url,
                'thumbnail' => $url,
                'title' => trim($title),
                'source' => 'commons',
            ];
        }

        return $out;
    }

    protected function searchWikipedia(string $query, int $limit): array
    {
        try {
            $res = Http::timeout(7)
                ->connectTimeout(4)
                ->withHeaders(['User-Agent' => 'WeblyStudio/1.0'])
                ->withoutVerifying()
                ->get('https://en.wikipedia.org/w/api.php', [
                    'action' => 'query',
                    'generator' => 'search',
                    'gsrsearch' => $query,
                    'gsrlimit' => min(12, max(6, $limit * 2)),
                    'prop' => 'pageimages',
                    'pithumbsize' => 1200,
                    'format' => 'json',
                ]);

            if (! $res->successful()) {
                return [];
            }

            $out = [];
            foreach ($res->json('query.pages', []) as $page) {
                $url = $page['thumbnail']['source'] ?? '';
                if (! is_string($url) || ! str_starts_with($url, 'https://')) {
                    continue;
                }
                if (preg_match('/\.svg/i', $url)) {
                    continue;
                }
                $out[] = [
                    'url' => $url,
                    'thumbnail' => $url,
                    'title' => trim((string) ($page['title'] ?? 'Image')),
                    'source' => 'wikipedia',
                ];
            }

            return $out;
        } catch (Throwable) {
            return [];
        }
    }
}
