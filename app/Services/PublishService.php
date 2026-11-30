<?php

namespace App\Services;

use App\Models\Business;
use App\Models\PublishedSite;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    protected function copyPublicImages(Business $business, string $slug): void
    {
        foreach ($business->photos as $photo) {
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
