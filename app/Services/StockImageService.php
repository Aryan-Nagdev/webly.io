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
    public function search(string $query, int $limit = 8): array
    {
        $cleanQuery = trim(preg_replace('/\s+/', ' ', $query) ?? '');
        if ($cleanQuery === '') {
            return [];
        }

        $results = $this->searchOpenverse($cleanQuery, $limit);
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

    public function autoPopulateForBusiness(Business $business, int $targetCount = 6): int
    {
        if (app()->runningUnitTests()) {
            return 0;
        }

        if ($business->photos()->count() >= $targetCount) {
            return 0;
        }

        $queries = $this->buildSearchQueries($business);
        $candidates = [];
        foreach ($queries as $q) {
            $candidates = array_merge($candidates, $this->search($q, 6));
            if (count($candidates) >= $targetCount * 2) {
                break;
            }
        }

        $seen = [];
        $added = 0;
        $needed = $targetCount - $business->photos()->count();
        foreach ($candidates as $idx => $item) {
            if ($added >= $needed) {
                break;
            }
            $url = $item['url'] ?? '';
            if ($url === '' || isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $section = $idx === 0 ? 'hero' : ($idx === 1 ? 'about' : ($idx <= 3 ? 'projects' : 'gallery'));
            $saved = $this->downloadToBusiness(
                $business,
                $url,
                $item['title'] ?? $business->displayName(),
                $section
            );
            if ($saved) {
                $added++;
            }
        }

        return $added;
    }

    public function downloadToBusiness(
        Business $business,
        string $imageUrl,
        string $title = '',
        string $recommendedSection = 'gallery'
    ): ?BusinessFile {
        try {
            $res = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'WeblyStudio/1.0'])
                ->withoutVerifying()
                ->get($imageUrl);

            if (! $res->successful()) {
                return null;
            }

            $body = $res->body();
            if (strlen($body) < 2500 || strlen($body) > 8 * 1024 * 1024) {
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

            $ext = $extMap[$contentType];
            $filename = Str::slug(Str::limit($title ?: 'photo', 40, '')) ?: 'photo';
            $originalName = $filename . '-' . Str::lower(Str::random(4)) . '.' . $ext;
            $path = 'businesses/' . $business->id . '/photo/' . Str::uuid() . '.' . $ext;

            Storage::disk('local')->put($path, $body);

            $meta = [
                'caption' => $title ?: $business->displayName(),
                'description' => $title ?: 'Business visual',
                'detected_text' => '',
                'recommended_section' => $recommendedSection,
                'quality' => 'high',
                'orientation' => 'landscape',
                'is_relevant' => true,
                'relevance_reason' => 'Matched visual photo',
            ];

            return $business->files()->create([
                'category' => 'photo',
                'original_name' => $originalName,
                'disk' => 'local',
                'path' => $path,
                'mime' => $contentType,
                'size' => strlen($body),
                'extracted_text' => json_encode($meta),
                'extraction_status' => 'complete',
                'is_relevant' => true,
                'user_decision' => 'auto',
            ]);
        } catch (Throwable $e) {
            Log::warning('Stock image download failed: ' . $e->getMessage(), ['url' => $imageUrl]);
            return null;
        }
    }

    protected function buildSearchQueries(Business $business): array
    {
        $queries = [];
        $tpl = $business->selectedTemplateConfig();
        $haystack = strtolower(
            ($business->name ?? '') . ' ' .
            ($business->notes ?? '') . ' ' .
            $business->files->pluck('extracted_text')->implode(' ')
        );

        // Domain-specific visual keyword matching for sharp accuracy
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
            'ngo|charity|foundation|community|education|school|academy|coding|software|tech|saas' => ['modern technology workspace', 'software engineering team', 'digital innovation studio'],
        ];

        foreach ($domainMap as $pattern => $mappedQueries) {
            if (preg_match('/\b(' . $pattern . ')\b/i', $haystack)) {
                $queries = array_merge($queries, $mappedQueries);
                break;
            }
        }

        if ($business->notes) {
            $cleanNotes = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $business->notes) ?? '';
            $stopWords = ['with', 'from', 'that', 'this', 'your', 'have', 'company', 'business', 'best', 'services', 'located'];
            $words = array_values(array_filter(explode(' ', strtolower($cleanNotes)), function ($w) use ($stopWords) {
                return strlen($w) >= 4 && ! in_array($w, $stopWords, true);
            }));
            if (count($words) >= 2) {
                $queries[] = implode(' ', array_slice($words, 0, 3));
            }
        }

        if ($tpl) {
            $queries[] = str_replace(['&', ','], ' ', $tpl['tagline']);
        }

        if ($business->name) {
            $queries[] = $business->name . ($tpl ? ' ' . $tpl['category'] : '');
        }

        return array_values(array_unique(array_filter($queries))) ?: ['modern workspace architecture'];
    }

    protected function isIrrelevantTitle(string $title): bool
    {
        if ($title === '') {
            return false;
        }

        return (bool) preg_match('/\b(logo|icon|flag|map|diagram|chart|graph|signature|seal|coat of arms|portrait|headshot|bezos|musk|biography|screenshot)\b/i', $title);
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
