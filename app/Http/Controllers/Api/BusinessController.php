<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBusinessRequest;
use App\Http\Resources\BusinessFileResource;
use App\Http\Resources\BusinessResource;
use App\Models\Business;
use App\Models\BusinessFile;
use App\Services\BusinessInputService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BusinessController extends Controller
{
    public function __construct(protected BusinessInputService $inputs) {}

    public function index(Request $request)
    {
        $businesses = $request->user()
            ->businesses()
            ->withCount(['files', 'sections'])
            ->latest()
            ->get();

        return BusinessResource::collection($businesses);
    }

    public function store(StoreBusinessRequest $request)
    {
        $business = $request->user()->businesses()->create(array_merge(
            $this->inputs->attributesFromValidated($request->validated()),
            ['status' => 'draft']
        ));

        $this->inputs->storeUploads($business, $request);
        $business->load(['files', 'sections']);

        return (new BusinessResource($business))
            ->additional(['message' => 'Business saved. Collect public information next, then generate the website.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Business $business)
    {
        $this->authorizeOwner($request, $business);
        $business->load(['files', 'sections', 'publishedSite']);

        return new BusinessResource($business);
    }

    public function update(Request $request, Business $business)
    {
        $this->authorizeOwner($request, $business);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:120'],
            'selected_template' => ['nullable', 'string', 'in:' . implode(',', \App\Support\WebsiteTemplates::keys())],
            'notes' => ['nullable', 'string', 'max:5000'],
            'facebook_url' => ['nullable', 'url', 'max:500'],
            'instagram_url' => ['nullable', 'url', 'max:500'],
            'twitter_url' => ['nullable', 'url', 'max:500'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'youtube_url' => ['nullable', 'url', 'max:500'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'google_business_url' => ['nullable', 'url', 'max:500'],
            'extra_links' => ['nullable'],
            'extra_links.*' => ['nullable', 'url', 'max:500'],
        ]);

        if (array_key_exists('extra_links', $data)) {
            $data['extra_links'] = $this->inputs->normalizeExtraLinks($data['extra_links']);
        }

        $business->update($data);
        $business->load(['files', 'sections']);

        return (new BusinessResource($business))
            ->additional(['message' => 'Business details updated. Re-collect information if you added new links.']);
    }

    public function uploadFiles(Request $request, Business $business)
    {
        $this->authorizeOwner($request, $business);

        $request->validate([
            'pdfs' => ['nullable', 'array', 'max:8'],
            'pdfs.*' => ['file', 'mimes:pdf', 'max:10240'],
            'price_lists' => ['nullable', 'array', 'max:8'],
            'price_lists.*' => ['file', 'mimes:pdf,txt,csv,jpg,jpeg,png,webp', 'max:10240'],
            'photos' => ['nullable', 'array', 'max:16'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $this->inputs->storeUploads($business, $request);

        return BusinessFileResource::collection($business->files()->latest()->get())
            ->additional(['message' => 'Files uploaded. Collect information again to extract text from the new files.']);
    }

    public function destroyFile(Request $request, Business $business, BusinessFile $file)
    {
        $this->authorizeOwner($request, $business);
        abort_unless($file->business_id === $business->id, 404);

        Storage::disk($file->disk)->delete($file->path);
        if ($file->public_path) {
            Storage::disk('public')->delete($file->public_path);
        }
        $file->delete();

        return response()->json(['message' => 'File removed.']);
    }

    public function decideFileRelevance(Request $request, Business $business, BusinessFile $file)
    {
        $this->authorizeOwner($request, $business);
        abort_unless($file->business_id === $business->id, 404);

        $data = $request->validate([
            'decision' => ['required', 'string', 'in:use,skip'],
        ]);

        $file->update(['user_decision' => $data['decision']]);

        return new BusinessFileResource($file->fresh());
    }

    public function destroy(Request $request, Business $business)
    {
        $this->authorizeOwner($request, $business);

        $slug = $business->public_slug;
        foreach ($business->files()->get() as $file) {
            Storage::disk($file->disk)->delete($file->path);
            if ($file->public_path) {
                Storage::disk('public')->delete($file->public_path);
            }
        }
        Storage::disk('local')->deleteDirectory('businesses/'.$business->id);
        if ($slug) {
            Storage::disk('public')->deleteDirectory('published/'.$slug);
        }

        DB::transaction(function () use ($business) {
            $business->publishedSite()->delete();
            $business->revisions()->delete();
            $business->sections()->delete();
            $business->files()->delete();
            $business->delete();
        });

        return response()->json(['message' => 'Website deleted permanently.']);
    }

    protected function authorizeOwner(Request $request, Business $business): void
    {
        abort_unless($business->user_id === $request->user()->id, 403);
    }
}
