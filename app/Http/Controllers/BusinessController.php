<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Models\Business;
use App\Models\BusinessFile;
use App\Services\BusinessInputService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BusinessController extends Controller
{
    public function __construct(protected BusinessInputService $inputs) {}

    public function create(Request $request)
    {
        $templates = \App\Support\WebsiteTemplates::all();
        $selectedTemplate = $request->query('template');
        if ($selectedTemplate && ! \App\Support\WebsiteTemplates::get($selectedTemplate)) {
            $selectedTemplate = null;
        }

        return view('businesses.create', compact('templates', 'selectedTemplate'));
    }

    public function store(StoreBusinessRequest $request)
    {
        $business = $request->user()->businesses()->create(array_merge(
            $this->inputs->attributesFromValidated($request->validated()),
            ['status' => 'draft']
        ));

        $this->inputs->storeUploads($business, $request);

        // Automatically trigger initial collection from uploaded files and links
        try {
            app(\App\Services\InformationCollector::class)->collect($business);
            return redirect()->route('businesses.show', $business)
                ->with('status', 'Business details & files saved. Information analyzed and ready for website generation!');
        } catch (\Throwable $e) {
            return redirect()->route('businesses.show', $business)
                ->with('status', 'Business saved. You can now collect information and generate your website.');
        }
    }

    public function show(Request $request, Business $business)
    {
        $this->authorizeOwner($request, $business);
        $business->load(['files', 'sections', 'publishedSite']);

        return view('businesses.show', compact('business'));
    }

    public function updateDetails(Request $request, Business $business)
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
        ]);

        $business->update($data);

        if (array_key_exists('selected_template', $data)) {
            $tpl = \App\Support\WebsiteTemplates::get($data['selected_template'] ?: null);
            if ($tpl) {
                $business->update(['theme' => $tpl['theme']]);
            }
        }

        return back()->with('status', 'Business details updated.');
    }

    public function uploadFiles(Request $request, Business $business, \App\Services\InformationCollector $collector)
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

        try {
            $collector->collect($business->fresh(['files']));
            return back()->with('status', 'Files uploaded and extracted! Click Generate Website to include them.');
        } catch (\Throwable $e) {
            return back()->with('status', 'Files uploaded. Click Collect Information Now before generating.');
        }
    }

    public function decideFileRelevance(Request $request, Business $business, BusinessFile $file)
    {
        $this->authorizeOwner($request, $business);
        abort_unless($file->business_id === $business->id, 404);

        $data = $request->validate([
            'decision' => ['required', 'string', 'in:use,skip'],
        ]);

        $file->update(['user_decision' => $data['decision']]);

        $label = $data['decision'] === 'use'
            ? 'included in website generation'
            : 'skipped and excluded from generation';

        return back()->with('status', 'File "' . $file->original_name . '" marked as ' . $label . '.');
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

        return back()->with('status', 'File removed.');
    }

    public function destroy(Request $request, Business $business)
    {
        $this->authorizeOwner($request, $business);

        $name = $business->displayName();
        $slug = $business->public_slug;
        $files = $business->files()->get();

        foreach ($files as $file) {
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

        return redirect()->route('dashboard')
            ->with('status', 'Website "'.$name.'" and all of its content were permanently deleted.');
    }

    protected function authorizeOwner(Request $request, Business $business): void
    {
        abort_unless($business->user_id === $request->user()->id, 403);
    }
}
