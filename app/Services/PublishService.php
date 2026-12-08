<?php

namespace App\Services;

use App\Models\Business;
use App\Models\PublishedSite;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class PublishService
{
    public function publish(Business $business): PublishedSite
    {
        if ($business->sections()->where('is_enabled', true)->count() === 0) {
            throw new \RuntimeException('Generate a website before publishing.');
        }

        $slug = $business->public_slug ?: $this->uniqueSlug($business);
        $this->copyPublicImages($business, $slug);

        $snapshot = [
            'name' => $business->displayName(),
            'city' => $business->city,
            'theme' => $business->theme,
            'social' => $business->socialLinks(),
            'sections' => $business->sections()->get()->map(function ($section) {
                return [
                    'key' => $section->key,
                    'title' => $section->title,
                    'is_enabled' => $section->is_enabled,
                    'sort_order' => $section->sort_order,
                    'content_json' => $section->content_json,
                ];
            })->all(),
        ];

        $baseUrl = rtrim(config('app.public_url') ?: config('app.url') ?: url('/'), '/');
        $url = $baseUrl . '/sites/' . $slug;

        $existing = PublishedSite::where('business_id', $business->id)->first();
        if (config('services.netlify.token')) {
            $netlifyUrl = $this->deployToNetlify($business, $slug, $snapshot, $existing);
            if ($netlifyUrl) {
                $url = $netlifyUrl;
            }
        }

        $published = PublishedSite::updateOrCreate(
            ['business_id' => $business->id],
            [
                'slug' => $slug,
                'public_url' => $url,
                'snapshot' => $snapshot,
                'published_at' => now(),
            ]
        );

        $business->update([
            'public_slug' => $slug,
            'published_url' => $url,
            'published_at' => now(),
            'status' => 'published',
        ]);

        $business->revisions()->create([
            'action' => 'publish',
            'payload' => ['slug' => $slug, 'url' => $url],
        ]);

        return $published;
    }

    protected function uniqueSlug(Business $business): string
    {
        $base = Str::slug($business->name ?: 'site');
        if ($base === '') {
            $base = 'site';
        }

        // Try clean slug first (e.g. /sites/taj-hotel or /sites/royal-spice)
        if (! PublishedSite::where('slug', $base)->where('business_id', '!=', $business->id)->exists()
            && ! Business::where('public_slug', $base)->where('id', '!=', $business->id)->exists()) {
            return $base;
        }

        // If base is already taken, try base-city (e.g. /sites/taj-hotel-mumbai)
        if ($business->city) {
            $withCity = Str::slug($business->name . ' ' . $business->city);
            if (! PublishedSite::where('slug', $withCity)->where('business_id', '!=', $business->id)->exists()
                && ! Business::where('public_slug', $withCity)->where('id', '!=', $business->id)->exists()) {
                return $withCity;
            }
        }

        // Otherwise append a collision-free suffix
        do {
            $slug = $base . '-' . Str::lower(Str::random(6));
        } while (PublishedSite::where('slug', $slug)->where('business_id', '!=', $business->id)->exists()
            || Business::where('public_slug', $slug)->where('id', '!=', $business->id)->exists());

        return $slug;
    }

    protected function deployToNetlify(Business $business, string $slug, array &$snapshot, ?PublishedSite $existing): ?string
    {
        $token = config('services.netlify.token');
        if (! $token) {
            return null;
        }

        $freshBusiness = $business->fresh(['sections', 'files', 'photos']);
        $html = view('sites.render', [
            'business' => $freshBusiness,
            'theme' => $snapshot['theme'] ?? $freshBusiness->theme ?? [],
            'sections' => $freshBusiness->sections,
            'mode' => 'public',
            'snapshot' => $snapshot,
        ])->render();

        $cssUrl = asset('css/site.css');
        $storageBase = rtrim(asset('storage'), '/') . '/';
        $html = str_replace(
            [$cssUrl, '/css/site.css', $storageBase, '/storage/'],
            ['css/site.css', 'css/site.css', 'storage/', 'storage/'],
            $html
        );
        $html = preg_replace('#https?://[^/"\']+/((?:css/site\.css)|(?:storage/published/[^"\']+))#i', '$1', $html) ?? $html;

        $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'netlify_' . $slug . '_' . Str::random(6) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Failed to create deployment archive.');
        }

        $zip->addFromString('index.html', $html);

        $siteCssPath = public_path('css/site.css');
        if (is_file($siteCssPath)) {
            $zip->addFile($siteCssPath, 'css/site.css');
        }

        $publicDisk = Storage::disk('public');
        foreach ($publicDisk->files('published/' . $slug) as $storageFile) {
            $fullPath = $publicDisk->path($storageFile);
            if (is_file($fullPath)) {
                $zip->addFile($fullPath, 'storage/' . str_replace('\\', '/', $storageFile));
            }
        }
        $zip->close();

        try {
            $siteId = $existing?->snapshot['netlify_site_id'] ?? null;
            if (! $siteId) {
                $siteId = $this->createNetlifySite($token, $slug);
            }

            $deployRes = Http::withToken($token)
                ->timeout(60)
                ->withBody(file_get_contents($zipPath), 'application/zip')
                ->post("https://api.netlify.com/api/v1/sites/{$siteId}/deploys");

            if ($deployRes->status() === 404) {
                $siteId = $this->createNetlifySite($token, $slug);
                $deployRes = Http::withToken($token)
                    ->timeout(60)
                    ->withBody(file_get_contents($zipPath), 'application/zip')
                    ->post("https://api.netlify.com/api/v1/sites/{$siteId}/deploys");
            }

            if (! $deployRes->successful()) {
                throw new \RuntimeException('Netlify deploy failed: ' . $deployRes->body());
            }

            $snapshot['netlify_site_id'] = $siteId;

            return $deployRes->json('ssl_url') ?: $deployRes->json('url');
        } finally {
            @unlink($zipPath);
        }
    }

    protected function createNetlifySite(string $token, string $slug): string
    {
        $siteRes = Http::withToken($token)
            ->timeout(30)
            ->post('https://api.netlify.com/api/v1/sites', [
                'name' => Str::limit($slug . '-' . Str::lower(Str::random(4)), 60, ''),
            ]);

        if (! $siteRes->successful()) {
            $siteRes = Http::withToken($token)
                ->timeout(30)
                ->post('https://api.netlify.com/api/v1/sites', []);
        }

        if (! $siteRes->successful()) {
            throw new \RuntimeException('Netlify site creation failed: ' . $siteRes->body());
        }

        return (string) $siteRes->json('id');
    }

    protected function copyPublicImages(Business $business, string $slug): void
    {
        foreach ($business->photos as $photo) {
            if (! Storage::disk($photo->disk)->exists($photo->path)) {
                $sourceUrl = $photo->visualMetadata()['source_url'] ?? null;
                if (is_string($sourceUrl) && str_starts_with($sourceUrl, 'https://')) {
                    try {
                        $res = Http::timeout(12)->withHeaders(['User-Agent' => 'WeblyStudio/1.0'])->withoutVerifying()->get($sourceUrl);
                        if ($res->successful() && @getimagesizefromstring($res->body())) {
                            Storage::disk($photo->disk)->put($photo->path, $res->body());
                        }
                    } catch (\Throwable) {
                        // Fall through to skip if unreachable
                    }
                }
            }

            if (! Storage::disk($photo->disk)->exists($photo->path)) {
                continue;
            }

            $extension = pathinfo($photo->original_name, PATHINFO_EXTENSION) ?: 'jpg';
            $publicPath = 'published/'.$slug.'/'.$photo->id.'.'.$extension;
            Storage::disk('public')->put($publicPath, Storage::disk($photo->disk)->get($photo->path));
            $photo->update(['public_path' => $publicPath]);
        }
    }
}
