<?php

namespace App\Http\Controllers;

use App\Exceptions\GeminiException;
use App\Models\Business;
use App\Models\WebsiteSection;
use App\Services\HtmlSanitizer;
use App\Services\StockImageService;
use App\Services\WebsiteGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EditorController extends Controller
{
    public function show(Request $request, Business $business)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        $business->load(['sections', 'files', 'publishedSite']);

        if ($business->sections->isEmpty()) {
            return redirect()->route('businesses.show', $business)
                ->with('error', 'Generate the website before opening the editor.');
        }

        return view('editor.show', compact('business'));
    }

    public function preview(Request $request, Business $business)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        $business->load(['sections', 'files']);

        return view('sites.render', [
            'business' => $business,
            'theme' => $business->theme ?? [],
            'sections' => $business->sections,
            'mode' => 'preview',
        ]);
    }

    public function updateTheme(Request $request, Business $business)
    {
        abort_unless($business->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'primary' => ['required', 'string', 'max:25'],
            'secondary' => ['required', 'string', 'max:25'],
            'accent' => ['required', 'string', 'max:25'],
            'background' => ['required', 'string', 'max:25'],
            'text' => ['required', 'string', 'max:25'],
            'heading_color' => ['nullable', 'string', 'max:25'],
            'button_bg' => ['nullable', 'string', 'max:25'],
            'button_text' => ['nullable', 'string', 'max:25'],
            'section_bg' => ['nullable', 'string', 'max:25'],
            'gradient_start' => ['nullable', 'string', 'max:25'],
            'gradient_end' => ['nullable', 'string', 'max:25'],
            'font_heading' => ['nullable', 'string', 'max:50'],
            'font_body' => ['nullable', 'string', 'max:50'],
            'layout' => ['nullable', 'string', 'max:50'],
        ]);

        $theme = array_merge($business->theme ?? [], $data);
        $business->update(['theme' => $theme]);
        $business->revisions()->create([
            'action' => 'edit_theme',
            'payload' => $data,
        ]);

        return back()->with('status', 'Colors updated. Preview refreshed.');
    }

    public function updateSection(Request $request, Business $business, WebsiteSection $section, HtmlSanitizer $sanitizer)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        abort_unless($section->business_id === $business->id, 404);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:160'],
            'headline' => ['nullable', 'string', 'max:200'],
            'subheadline' => ['nullable', 'string', 'max:400'],
            'body' => ['nullable', 'string', 'max:20000'],
            'cta_text' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:300'],
            'hours' => ['nullable', 'string', 'max:300'],
            'is_enabled' => ['nullable', 'boolean'],
            'image_ids' => ['nullable', 'array'],
            'image_ids.*' => ['integer'],
            'items' => ['nullable', 'array'],
            'items.*.title' => ['nullable', 'string', 'max:160'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.price' => ['nullable', 'string', 'max:80'],
        ]);

        $allowedIds = $business->photos()->pluck('id')->all();
        $imageIds = array_values(array_intersect($data['image_ids'] ?? [], $allowedIds));

        $content = $section->content_json ?? [];
        $content['title'] = $data['title'] ?? $content['title'] ?? '';
        $content['headline'] = $data['headline'] ?? '';
        $content['subheadline'] = $data['subheadline'] ?? '';
        $content['body'] = $sanitizer->clean($data['body'] ?? '');
        $content['cta_text'] = $data['cta_text'] ?? '';
        $content['phone'] = $data['phone'] ?? '';
        $content['email'] = $data['email'] ?? '';
        $content['address'] = $data['address'] ?? '';
        $content['hours'] = $data['hours'] ?? '';
        $content['image_ids'] = $imageIds;
        $content['items'] = $data['items'] ?? ($content['items'] ?? []);

        $section->update([
            'title' => $data['title'] ?? $section->title,
            'is_enabled' => $request->boolean('is_enabled', $section->is_enabled),
            'content_json' => $content,
        ]);

        $business->revisions()->create([
            'website_section_id' => $section->id,
            'action' => 'edit_section',
            'payload' => ['key' => $section->key, 'content' => $content],
        ]);

        return back()->with('status', ucfirst($section->key).' section saved. Other sections were not changed.');
    }

    public function replaceImage(Request $request, Business $business)
    {
        abort_unless($business->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $uploaded = $data['photo'];
        $path = $uploaded->store('businesses/'.$business->id.'/photo', 'local');
        $file = $business->files()->create([
            'category' => 'photo',
            'original_name' => $uploaded->getClientOriginalName(),
            'disk' => 'local',
            'path' => $path,
            'mime' => $uploaded->getMimeType(),
            'size' => $uploaded->getSize(),
            'extraction_status' => 'pending',
        ]);

        return back()->with('status', 'Photo uploaded. Select it on a section to use it in the preview.');
    }

    public function storeSection(Request $request, Business $business)
    {
        abort_unless($business->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'key' => ['required', 'string', 'alpha_dash', 'max:50'],
            'title' => ['required', 'string', 'max:160'],
        ]);

        $maxOrder = $business->sections()->max('sort_order') ?? 0;
        $baseKey = $data['key'];
        $existing = $business->sections()->where('key', $baseKey)->first();

        if ($existing && ! $existing->is_enabled) {
            $existing->update([
                'title' => $data['title'],
                'is_enabled' => true,
                'sort_order' => $maxOrder + 1,
            ]);
            $section = $existing->fresh();
        } else {
            $targetKey = $baseKey;
            if ($existing) {
                $suffix = 2;
                while ($business->sections()->where('key', $targetKey = substr($baseKey, 0, 44).'-'.$suffix)->exists()) {
                    $suffix++;
                }
            }

            $section = $business->sections()->create([
                'key' => $targetKey,
                'title' => $data['title'],
                'is_enabled' => true,
                'sort_order' => $maxOrder + 1,
                'content_json' => [
                    'title' => $data['title'],
                    'headline' => $data['title'],
                    'subheadline' => '',
                    'body' => '',
                    'items' => [],
                    'image_ids' => [],
                ],
            ]);
        }

        $business->revisions()->create([
            'website_section_id' => $section->id,
            'action' => 'add_section',
            'payload' => ['key' => $section->key, 'title' => $section->title],
        ]);

        return back()->with('status', 'Section "'.$section->title.'" added to website.');
    }

    public function reorderSections(Request $request, Business $business)
    {
        abort_unless($business->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer'],
        ]);

        $sections = $business->sections()->get()->keyBy('id');

        DB::transaction(function () use ($business, $data, $sections) {
            $pos = 0;
            $seen = [];
            foreach ($data['order'] as $id) {
                $id = (int) $id;
                if ($sections->has($id) && ! isset($seen[$id])) {
                    $sections->get($id)->update(['sort_order' => $pos++]);
                    $seen[$id] = true;
                }
            }
            foreach ($sections as $id => $sec) {
                if (! isset($seen[$id])) {
                    $sec->update(['sort_order' => $pos++]);
                }
            }

            $business->revisions()->create([
                'action' => 'reorder_sections',
                'payload' => ['order' => array_keys($seen)],
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Section order saved.']);
        }

        return back()->with('status', 'Section order saved.');
    }

    public function destroySection(Request $request, Business $business, WebsiteSection $section)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        abort_unless($section->business_id === $business->id, 404);

        $key = $section->key;
        $title = $section->title;

        $business->revisions()->create([
            'action' => 'delete_section',
            'payload' => ['key' => $key, 'title' => $title, 'content' => $section->content_json],
        ]);

        $section->delete();

        return back()->with('status', 'Section "'.ucfirst($key).'" removed.');
    }

    public function regenerateSection(Request $request, Business $business, WebsiteSection $section, WebsiteGenerator $generator)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        abort_unless($section->business_id === $business->id, 404);
        set_time_limit(120);

        try {
            $generator->regenerateSection($business->fresh(['files', 'photos']), $section);
        } catch (GeminiException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', ucfirst($section->key).' was regenerated. Other sections were left unchanged.');
    }

    public function searchStockImages(Request $request, Business $business, StockImageService $stockImages)
    {
        abort_unless($business->user_id === $request->user()->id, 403);

        $query = trim((string) $request->query('q', $business->displayName()));
        $results = $stockImages->search($query, 8);

        return response()->json(['results' => $results]);
    }

    public function attachStockImage(Request $request, Business $business, StockImageService $stockImages)
    {
        abort_unless($business->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'url' => ['required', 'url', 'max:1000'],
            'title' => ['nullable', 'string', 'max:200'],
            'section_key' => ['nullable', 'string', 'max:40'],
        ]);

        $sectionKey = $data['section_key'] ?: 'home';
        $file = $stockImages->downloadToBusiness($business, $data['url'], $data['title'] ?? '', $sectionKey);

        if (! $file) {
            return back()->with('error', 'Could not download that image. Please try another one.');
        }

        $section = $business->sections()->where('key', $sectionKey)->first();
        if ($section) {
            $content = $section->content_json ?? [];
            $ids = is_array($content['image_ids'] ?? null) ? $content['image_ids'] : [];
            if ($sectionKey === 'home') {
                array_unshift($ids, $file->id);
            } else {
                $ids[] = $file->id;
            }
            $content['image_ids'] = array_values(array_unique(array_map('intval', $ids)));
            $section->update(['content_json' => $content, 'is_enabled' => true]);
        }

        return back()->with('status', 'Image added to your website and assigned to ' . ucfirst($sectionKey) . '!');
    }
}
