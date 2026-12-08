<?php

use App\Models\BusinessFile;
use Illuminate\Support\Facades\Storage;

if (! function_exists('business_image_url')) {
    function business_image_url(?BusinessFile $file, string $mode = 'preview'): ?string
    {
        if (! $file) {
            return null;
        }

        if ($mode === 'public') {
            if ($file->public_path && Storage::disk('public')->exists($file->public_path)) {
                return asset('storage/' . ltrim($file->public_path, '/'));
            }

            $sourceUrl = $file->visualMetadata()['source_url'] ?? null;
            if (is_string($sourceUrl) && str_starts_with($sourceUrl, 'https://')) {
                return $sourceUrl;
            }

            return null;
        }

        if (auth()->check() && $file->path && Storage::disk($file->disk)->exists($file->path)) {
            return route('files.show', $file);
        }

        if ($file->public_path && Storage::disk('public')->exists($file->public_path)) {
            return asset('storage/' . ltrim($file->public_path, '/'));
        }

        $sourceUrl = $file->visualMetadata()['source_url'] ?? null;
        if (is_string($sourceUrl) && str_starts_with($sourceUrl, 'https://')) {
            return $sourceUrl;
        }

        return null;
    }
}
