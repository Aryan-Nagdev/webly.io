<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GeminiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessFileResource;
use App\Http\Resources\BusinessResource;
use App\Http\Resources\WebsiteSectionResource;
use App\Models\Business;
use App\Models\WebsiteSection;
use App\Services\HtmlSanitizer;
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
            return response()->json([
                'message' => 'Generate the website before opening the editor.',
            ], 422);
        }

        return new BusinessResource($business);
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

        return response()->json([
            'message' => 'Colors updated.',
            'theme' => $business->theme,
        ]);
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
        $content['headline'] = $data['headline'] ?? ($content['headline'] ?? '');
        $content['subheadline'] = $data['subheadline'] ?? ($content['subheadline'] ?? '');
        $content['body'] = $sanitizer->clean($data['body'] ?? ($content['body'] ?? ''));
        $content['cta_text'] = $data['cta_text'] ?? ($content['cta_text'] ?? '');
        $content['phone'] = $data['phone'] ?? ($content['phone'] ?? '');
        $content['email'] = $data['email'] ?? ($content['email'] ?? '');
        $content['address'] = $data['address'] ?? ($content['address'] ?? '');
        $content['hours'] = $data['hours'] ?? ($content['hours'] ?? '');
        if (array_key_exists('image_ids', $data)) {
            $content['image_ids'] = $imageIds;
        }
        if (array_key_exists('items', $data)) {
            $content['items'] = $data['items'];
        }

        $section->update([
            'title' => $data['title'] ?? $section->title,
            'is_enabled' => array_key_exists('is_enabled', $data)
                ? $request->boolean('is_enabled')
                : $section->is_enabled,
            'content_json' => $content,
        ]);

        $business->revisions()->create([
            'website_section_id' => $section->id,
            'action' => 'edit_section',
            'payload' => ['key' => $section->key, 'content' => $content],
        ]);

        return (new WebsiteSectionResource($section->fresh()))
            ->additional(['message' => ucfirst($section->key).' section saved. Other sections were not changed.']);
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

        return (new BusinessFileResource($file))
            ->additional(['message' => 'Photo uploaded. Select it on a section to use it in the preview.']);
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

        return (new WebsiteSectionResource($section))
            ->additional(['message' => 'Section "'.$section->title.'" added to website.']);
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

        return WebsiteSectionResource::collection($business->sections()->get())
            ->additional(['message' => 'Section order saved.']);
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

        return response()->json(['message' => 'Section "'.ucfirst($key).'" removed.']);
    }

    public function regenerateSection(Request $request, Business $business, WebsiteSection $section, WebsiteGenerator $generator)
    {
        abort_unless($business->user_id === $request->user()->id, 403);
        abort_unless($section->business_id === $business->id, 404);
        set_time_limit(120);

        try {
            $updated = $generator->regenerateSection($business->fresh(['files', 'photos']), $section);
        } catch (GeminiException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'existing_data_preserved' => true,
            ], 503);
        }

        return (new WebsiteSectionResource($updated))
            ->additional(['message' => ucfirst($section->key).' was regenerated. Other sections were left unchanged.']);
    }
}
