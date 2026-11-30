<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessResource;
use App\Http\Resources\PublishedSiteResource;
use App\Models\Business;
use App\Models\PublishedSite;
use App\Services\PublishService;
use Illuminate\Http\Request;

class PublishController extends Controller
{
    public function store(Request $request, Business $business, PublishService $publisher)
    {
        abort_unless($business->user_id === $request->user()->id, 403);

        try {
            $published = $publisher->publish($business->fresh(['sections', 'photos']));
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $business = $business->fresh(['files', 'sections', 'publishedSite']);

        return (new BusinessResource($business))->additional([
            'message' => 'Website published at '.$published->public_url,
            'published_site' => new PublishedSiteResource($published),
        ]);
    }

    public function publicShow(string $slug)
    {
        $site = PublishedSite::where('slug', $slug)->firstOrFail();

        return new PublishedSiteResource($site);
    }
}
