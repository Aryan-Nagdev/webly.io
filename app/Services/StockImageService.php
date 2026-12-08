<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessFile;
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

        $results = $this->searchOpenverse($cleanQuery, $limit);
        if (count($results) < $limit) {
            $commons = $this->searchWikimediaCommons($cleanQuery, $limit - count($results));
            $results = array_values(array_merge($results, $commons));
        }
        if (count($results) < $limit) {
            $wiki = $this->searchWikipedia($cleanQuery, $limit - count($results));
            $results = array_values(array_merge($results, $wiki));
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

        return $unique;
    }

    /**
     * Find real image candidates for the business and strictly verify every candidate
     * with AI Vision before attaching it. Any mismatched/fake/unrelated image is rejected.
     */
    public function autoPopulateVerifiedForBusiness(Business $business, int $targetCount = 4, bool $allowInTests = false): int
    {
        if (! $allowInTests && app()->runningUnitTests()) {
            return 0;
        }

        if ($business->photos()->count() >= $targetCount) {
            return 0;
        }

        $context = $this->buildBusinessContext($business);
        $candidates = $this->collectCandidateUrls($business, $context);

        $seen = [];
        $added = 0;
        $checked = 0;
        $needed = $targetCount - $business->photos()->count();

        foreach ($candidates as $item) {
            if ($added >= $needed || $checked >= 12) {
                break;
            }

            $url = $item['url'] ?? '';
            if ($url === '' || isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $checked++;

            $saved = $this->downloadAndVerifyForBusiness($business, $url, $context, (string) ($item['title'] ?? ''));
            if ($saved) {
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

        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'verify_' . Str::random(10) . '.' . $downloaded['ext'];
        file_put_contents($tmpPath, $downloaded['body']);

        try {
            $prompt = <<<PROMPT
Verify whether this image authentically matches this real business before putting it on their public website.

Business Context:
{$businessContext}

Strict Verification Rules:
- Return verified_match = true ONLY if the image clearly and genuinely represents this exact business, its real products/services, environment, or industry.
- Return verified_match = false if:
  * It is a random portrait/person/teacher/speaker unrelated to this business.
  * It belongs to a different industry (e.g., classroom/education photo for an aerospace/restaurant/hotel company).
  * It is a blurry graphic, meme, text slide, chart, map, or irrelevant logo/watermark.

Return JSON only:
{
  "verified_match": true,
  "reason": "short clear reason",
  "description": "factual description of what is in this photo",
  "recommended_section": "hero|about|services|products|projects|rooms|gallery"
}
PROMPT;

            $raw = $this->gemini->describeImage($tmpPath, $downloaded['mime'], $prompt, true);
            $verdict = $this->gemini->decodeJson($raw);

            if (($verdict['verified_match'] ?? false) !== true) {
                Log::info('Stock image rejected by AI Vision verification', [
                    'business' => $business->name,
                    'url' => $imageUrl,
                    'reason' => $verdict['reason'] ?? 'Unmatched',
                ]);
                return null;
            }

            $section = (string) ($verdict['recommended_section'] ?? 'gallery');
            if (! in_array($section, ['hero', 'about', 'services', 'products', 'projects', 'rooms', 'gallery'], true)) {
                $section = 'gallery';
            }

            $description = trim((string) ($verdict['description'] ?? $fallbackTitle));
            $filename = Str::slug(Str::limit($description ?: ($business->name ?: 'photo'), 40, '')) ?: 'photo';
            $originalName = $filename . '-' . Str::lower(Str::random(4)) . '.' . $downloaded['ext'];
            $path = 'businesses/' . $business->id . '/photo/' . Str::uuid() . '.' . $downloaded['ext'];

            Storage::disk('local')->put($path, $downloaded['body']);

            $meta = [
                'caption' => $description ?: $business->displayName(),
                'description' => $description ?: 'Verified business photo',
                'detected_text' => '',
                'recommended_section' => $section,
                'quality' => 'high',
                'orientation' => 'landscape',
                'is_relevant' => true,
                'relevance_reason' => (string) ($verdict['reason'] ?? 'Verified by AI Vision'),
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
                'user_decision' => 'auto',
            ]);
        } catch (Throwable $e) {
            Log::warning('Image verification skipped due to error: ' . $e->getMessage(), ['url' => $imageUrl]);
            return null;
        } finally {
            @unlink($tmpPath);
        }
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
            'orientation' => 'landscape',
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

        // 2. AI-generated visual search queries based strictly on actual business context (never template tagline)
        $queries = $this->generateVisualQueries($business, $context);
        foreach ($queries as $q) {
            $candidates = array_merge($candidates, $this->search($q, 4));
            if (count($candidates) >= 14) {
                break;
            }
        }

        return $candidates;
    }

    protected function generateVisualQueries(Business $business, string $context): array
    {
        try {
            $prompt = <<<PROMPT
Generate 4 concise, concrete 2-to-3-word stock photo search queries for this business so we can find high-quality real-world photographs.
Examples:
- Real estate company -> ["luxury modern villa", "modern living room", "luxury house exterior", "modern apartment building"]
- Space / rocket company -> ["space rocket launch", "satellite in orbit", "aerospace launch pad", "spacecraft capsule"]
- Restaurant -> ["indian restaurant food", "fine dining interior", "chef plated dish", "restaurant table"]

Business Context:
{$context}

Return JSON only:
{"queries": ["query 1", "query 2", "query 3", "query 4"]}
PROMPT;

            $json = $this->gemini->generateJson($prompt);
            $queries = array_values(array_filter(array_map(
                fn ($q) => is_string($q) ? trim($q) : '',
                $json['queries'] ?? []
            )));

            if (! empty($queries)) {
                return array_slice($queries, 0, 4);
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
            $res = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'WeblyStudio/1.0'])
                ->withoutVerifying()
                ->get($imageUrl);

            if (! $res->successful()) {
                return null;
            }

            $body = $res->body();
            if (strlen($body) < 3000 || strlen($body) > 8 * 1024 * 1024) {
                return null;
            }

            $contentType = strtolower(trim(explode(';', (string) $res->header('Content-Type'))[0]));
            $extMap = [
                'image/jpeg' => 'jpg',
                'image/jpg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            if (! isset($extMap[$contentType])) {
                return null;
            }

            return [
                'body' => $body,
                'mime' => $contentType,
                'ext' => $extMap[$contentType],
            ];
        } catch (Throwable) {
            return null;
        }
    }

    protected function isIrrelevantTitle(string $title): bool
    {
        if ($title === '') {
            return false;
        }

        return (bool) preg_match('/\b(logo|icon|flag|map|diagram|chart|graph|signature|seal|coat of arms|portrait|headshot|biography|screenshot)\b/i', $title);
    }

    protected function searchOpenverse(string $query, int $limit): array
    {
        try {
            $res = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'WeblyStudio/1.0'])
                ->withoutVerifying()
                ->get('https://api.openverse.org/v1/images/', [
                    'q' => $query,
                    'page_size' => min(18, max(8, $limit * 2)),
                    'mature' => 'false',
                ]);

            if (! $res->successful()) {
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
        } catch (Throwable) {
            return [];
        }
    }

    protected function searchWikimediaCommons(string $query, int $limit): array
    {
        try {
            $res = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'WeblyStudio/1.0'])
                ->withoutVerifying()
                ->get('https://commons.wikimedia.org/w/api.php', [
                    'action' => 'query',
                    'generator' => 'search',
                    'gsrnamespace' => 6,
                    'gsrsearch' => $query,
                    'gsrlimit' => min(12, max(6, $limit * 2)),
                    'prop' => 'imageinfo',
                    'iiprop' => 'url|mime|size',
                    'iiurlwidth' => 1280,
                    'format' => 'json',
                ]);

            if (! $res->successful()) {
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
        } catch (Throwable) {
            return [];
        }
    }

    protected function searchWikipedia(string $query, int $limit): array
    {
        try {
            $res = Http::timeout(10)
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
