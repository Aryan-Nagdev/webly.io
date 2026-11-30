<?php

use App\Models\BusinessFile;

if (! function_exists('business_image_url')) {
    function business_image_url(?BusinessFile $file, string $mode = 'preview'): ?string
    {
        if (! $file) {
            return null;
        }

        if ($mode === 'public' && $file->public_path) {
            return asset('storage/' . ltrim($file->public_path, '/'));
        }

        if (auth()->check()) {
            return route('files.show', $file);
        }

        if ($file->public_path) {
            return asset('storage/' . ltrim($file->public_path, '/'));
        }

        return null;
    }
}
