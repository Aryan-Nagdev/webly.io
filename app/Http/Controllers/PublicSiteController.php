<?php

namespace App\Http\Controllers;

use App\Models\PublishedSite;
use App\Models\WebsiteSection;

class PublicSiteController extends Controller
{
    public function show(string $slug)
    {
        $site = PublishedSite::where('slug', $slug)->firstOrFail();
        $business = $site->business()->with(['sections', 'files'])->firstOrFail();

        $snapshot = $site->snapshot ?? [];
        // Isolate published site: render from published snapshot if present so draft edits do not alter live site
        if (! empty($snapshot['sections']) && is_array($snapshot['sections'])) {
            $sections = collect($snapshot['sections'])->map(function ($sec) {
                return new WebsiteSection([
                    'key' => $sec['key'] ?? '',
                    'title' => $sec['title'] ?? '',
                    'is_enabled' => (bool) ($sec['is_enabled'] ?? true),
                    'sort_order' => $sec['sort_order'] ?? 0,
                    'content_json' => $sec['content_json'] ?? [],
                ]);
            });
        } else {
            $sections = $business->sections;
        }

        return view('sites.render', [
            'business' => $business,
            'theme' => $snapshot['theme'] ?? $business->theme ?? [],
            'sections' => $sections,
            'mode' => 'public',
            'snapshot' => $snapshot,
        ]);
    }
}
