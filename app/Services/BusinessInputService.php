<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Http\Request;

class BusinessInputService
{
    public function attributesFromValidated(array $data): array
    {
        return [
            'name' => $data['name'] ?? null,
            'city' => $data['city'] ?? null,
            'selected_template' => $data['selected_template'] ?? null,
            'notes' => $data['notes'] ?? null,
            'facebook_url' => $data['facebook_url'] ?? null,
            'instagram_url' => $data['instagram_url'] ?? null,
            'twitter_url' => $data['twitter_url'] ?? null,
            'linkedin_url' => $data['linkedin_url'] ?? null,
            'youtube_url' => $data['youtube_url'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'google_business_url' => $data['google_business_url'] ?? null,
            'extra_links' => $this->normalizeExtraLinks($data['extra_links'] ?? null),
        ];
    }

    public function normalizeExtraLinks(mixed $value): array
    {
        if (is_array($value)) {
            return collect($value)
                ->map(fn ($line) => is_string($line) ? trim($line) : '')
                ->filter()
                ->values()
                ->all();
        }

        return collect(preg_split('/\r\n|\r|\n/', (string) $value))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }

    public function storeUploads(Business $business, Request $request): void
    {
        $map = [
            'pdfs' => 'pdf',
            'price_lists' => 'price_list',
            'photos' => 'photo',
        ];

        foreach ($map as $input => $category) {
            foreach ($request->file($input, []) as $uploaded) {
                $path = $uploaded->store('businesses/'.$business->id.'/'.$category, 'local');
                $business->files()->create([
                    'category' => $category,
                    'original_name' => $uploaded->getClientOriginalName(),
                    'disk' => 'local',
                    'path' => $path,
                    'mime' => $uploaded->getMimeType(),
                    'size' => $uploaded->getSize(),
                    'extraction_status' => 'pending',
                ]);
            }
        }
    }
}
