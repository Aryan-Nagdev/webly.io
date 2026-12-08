<?php

namespace App\Services;

use App\Exceptions\GeminiException;
use App\Models\Business;
use App\Models\WebsiteRevision;
use App\Models\WebsiteSection;
use Illuminate\Support\Facades\DB;
use Throwable;

class WebsiteGenerator
{
    public const SECTION_ORDER = [
        'home',
        'about',
        'rooms',
        'services',
        'products',
        'projects',
        'facilities',
        'why_choose_us',
        'gallery',
        'testimonials',
        'faqs',
        'location',
        'contact',
    ];

    public function __construct(
        protected GeminiService $gemini,
        protected HtmlSanitizer $sanitizer,
        protected PdfExtractor $pdfs,
        protected StockImageService $stockImages,
    ) {}

    public function generate(Business $business, bool $useVerifiedOnly = false): Business
    {
        $previousStatus = $business->status;
        $business->update(['status' => 'generating', 'generation_error' => null]);

        try {
            $this->ensureFilesAndPhotosReady($business);
            $business->refresh()->load(['sections', 'files', 'photos']);
            $payload = $this->requestSite($business, true);
            $this->persistGeneratedSite($business, $payload, 'generate');

            return $business->fresh(['sections', 'files']);
        } catch (Throwable $e) {
            $business->update([
                'status' => in_array($previousStatus, ['generated', 'published'], true) ? $previousStatus : 'collected',
                'generation_error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function regenerateSection(Business $business, WebsiteSection $section): WebsiteSection
    {
        $prompt = $this->sectionPrompt($business, $section);

        try {
            $payload = $this->gemini->generateJson($prompt);
        } catch (GeminiException $e) {
            $business->update(['generation_error' => $e->getMessage()]);
            throw $e;
        }

        $content = $this->normalizeSectionContent($this->extractSectionPayload($payload, $section->key));

        DB::transaction(function () use ($business, $section, $content) {
            WebsiteRevision::create([
                'business_id' => $business->id,
                'website_section_id' => $section->id,
                'action' => 'regenerate_section',
                'payload' => [
                    'key' => $section->key,
                    'before' => $section->content_json,
                ],
            ]);

            $section->update([
                'title' => $content['title'] ?? $section->title,
                'is_enabled' => array_key_exists('enabled', $content) ? (bool) $content['enabled'] : $section->is_enabled,
                'content_json' => $content,
            ]);
        });

        $business->update(['generation_error' => null, 'last_generated_at' => now()]);

        return $section->fresh();
    }

    protected function persistGeneratedSite(Business $business, array $payload, string $action): void
    {
        $rawTheme = is_array($payload['theme'] ?? null) ? $payload['theme'] : [];
        if ($tpl = $business->selectedTemplateConfig()) {
            $rawTheme = array_merge($rawTheme, $tpl['theme']);
        }

        $theme = $this->normalizeTheme($rawTheme);
        $incoming = $this->consolidateSections(
            collect($payload['sections'] ?? [])->keyBy(fn ($section) => $section['key'] ?? '')
        );

        DB::transaction(function () use ($business, $theme, $incoming, $action, $payload) {
            WebsiteRevision::create([
                'business_id' => $business->id,
                'action' => $action,
                'payload' => [
                    'theme' => $business->theme,
                    'sections' => $business->sections()->get(['key', 'content_json'])->toArray(),
                ],
            ]);

            $verifiedPhotos = $business->photos()
                ->where('is_relevant', true)
                ->where('user_decision', '!=', 'skip')
                ->get()
                ->filter(function ($p) {
                    $hasLocal = $p->path && \Illuminate\Support\Facades\Storage::disk($p->disk)->exists($p->path);
                    $hasPublic = $p->public_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($p->public_path);
                    $hasSource = ! empty($p->visualMetadata()['source_url']);

                    return $hasLocal || $hasPublic || $hasSource;
                })
                ->values();

            $validPhotoIds = $verifiedPhotos->pluck('id')->map(fn ($id) => (int) $id)->all();
            $usedInContentSections = [];

            $existingKeys = [];
            foreach (self::SECTION_ORDER as $index => $key) {
                $raw = $incoming->get($key);
                if (! is_array($raw)) {
                    continue;
                }

                $content = $this->normalizeSectionContent($raw);

                // Keep only existing/valid photo IDs (removes broken/missing references)
                $content['image_ids'] = array_values(array_unique(array_intersect(
                    $content['image_ids'] ?? [],
                    $validPhotoIds
                )));

                // Place AI-verified photos cleanly into matching sections without repeating duplicates across content sections
                if (empty($content['image_ids']) && $verifiedPhotos->isNotEmpty()) {
                    if ($key === 'home') {
                        $content['image_ids'] = $verifiedPhotos->take(4)->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                    } elseif ($key === 'gallery') {
                        $content['image_ids'] = $verifiedPhotos->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                    } else {
                        $matchedIds = $verifiedPhotos
                            ->filter(fn ($p) => ($p->visualMetadata()['recommended_section'] ?? '') === $key && ! in_array((int) $p->id, $usedInContentSections, true))
                            ->pluck('id')
                            ->map(fn ($id) => (int) $id)
                            ->values()
                            ->all();
                        if (! empty($matchedIds)) {
                            $content['image_ids'] = $matchedIds;
                        }
                    }
                }

                if (! in_array($key, ['home', 'gallery'], true)) {
                    $usedInContentSections = array_values(array_unique(array_merge($usedInContentSections, $content['image_ids'])));
                }

                $existingKeys[] = $key;

                WebsiteSection::updateOrCreate(
                    ['business_id' => $business->id, 'key' => $key],
                    [
                        'title' => $content['title'] ?? ucfirst($key),
                        'is_enabled' => (bool) ($raw['enabled'] ?? true),
                        'sort_order' => $index,
                        'content_json' => $content,
                    ]
                );
            }

            // Remove stale sections omitted after consolidation during regeneration
            if (! empty($existingKeys)) {
                $business->sections()->whereNotIn('key', $existingKeys)->delete();
            }

            $status = ($business->isPublished() || ($business->published_at !== null && filled($business->public_slug)))
                ? 'published'
                : 'generated';

            $business->update([
                'theme' => $theme,
                'questions' => [],
                'status' => $status,
                'last_generated_at' => now(),
                'generation_error' => null,
                'collected_information' => array_merge($business->collected_information ?? [], [
                    'ai_summary' => $payload['business_summary'] ?? null,
                    'verified_facts' => $payload['verified_facts'] ?? [],
                    'omitted_unverified' => $payload['omitted_unverified'] ?? [],
                ]),
            ]);
        });
    }

    /**
     * Filter out empty placeholder sections and merge redundant contact/location data
     * so generated sites feature 4-6 cohesive, rich sections instead of fragmented bloat.
     */
    protected function consolidateSections(\Illuminate\Support\Collection $incoming): \Illuminate\Support\Collection
    {
        $filtered = $incoming->filter(function ($raw, $key) {
            if (! is_array($raw)) {
                return false;
            }
            $enabled = (bool) ($raw['enabled'] ?? true);
            $hasItems = ! empty(array_filter($raw['items'] ?? [], fn ($i) => ! empty($i['title']) || ! empty($i['description'])));
            $hasImages = ! empty($raw['image_ids'] ?? []);
            $hasBody = filled(trim(strip_tags((string) ($raw['body'] ?? ''))));
            $hasMeta = filled($raw['phone'] ?? '') || filled($raw['email'] ?? '') || filled($raw['address'] ?? '') || filled($raw['hours'] ?? '');

            // Always keep home and contact if returned; otherwise keep only sections with real content
            if (in_array($key, ['home', 'contact'], true)) {
                return $enabled || $hasBody || $hasMeta || $hasItems;
            }

            if ($key === 'gallery' && ! $hasImages && ! $hasBody && ! $hasItems) {
                return false;
            }

            return $enabled && ($hasItems || $hasImages || $hasBody || $hasMeta);
        });

        // If more than 6 sections are enabled and both contact + location exist, fold location details into contact
        $enabledCount = $filtered->filter(fn ($s) => (bool) ($s['enabled'] ?? true))->count();
        if ($enabledCount > 6 && $filtered->has('contact') && $filtered->has('location')) {
            $contact = $filtered->get('contact');
            $location = $filtered->get('location');
            foreach (['address', 'hours', 'map_url'] as $field) {
                if (empty($contact[$field]) && ! empty($location[$field])) {
                    $contact[$field] = $location[$field];
                }
            }
            $filtered->put('contact', $contact);
            $filtered->forget('location');
        }

        return $filtered;
    }

    protected function requestSite(Business $business, bool $useVerifiedOnly = false): array
    {
        $collected = json_encode($business->collected_information, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $photos = $business->photos->map(function ($file) {
            $meta = $file->visualMetadata();
            return [
                'id' => $file->id,
                'name' => $file->original_name,
                'description' => $meta['description'] ?? $file->extracted_text,
                'detected_text' => $meta['detected_text'] ?? '',
                'recommended_section' => $meta['recommended_section'] ?? 'gallery',
                'orientation' => $meta['orientation'] ?? 'landscape',
            ];
        })->values()->all();
        $photoJson = json_encode($photos, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $answers = json_encode($business->answers ?: [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $mode = 'Always generate a complete, ready-to-publish website immediately (needs_user_input must be false, questions must be []). Use all available verified facts and omit unknown optional fields instead of asking questions.';

        $tpl = $business->selectedTemplateConfig();
        $templateInstruction = $tpl
            ? "\nSTRICT VISUAL TEMPLATE (MUST FOLLOW VISUAL STYLE ONLY):\nThe user chose the \"{$tpl['name']}\" visual template.\n- You MUST set business_category and theme.category to \"{$tpl['category']}\".\n- You MUST set theme.layout to \"{$tpl['layout']}\".\n- You MUST preserve the exact theme colors and fonts of this template.\n- IMPORTANT: Write 100% authentic copy about the ACTUAL business (its real name, notes, links, and uploaded PDFs). Do NOT invent unrelated copy from the template name (for example, never write 'Expert Faculty / Courses' if the business is a space, tech, or retail company).\n"
            : '';

        $uploadedDocsText = $business->files
            ->filter(fn ($f) => $f->category !== 'photo' && $f->user_decision !== 'skip' && filled($f->extracted_text))
            ->map(fn ($f) => "=== Document: {$f->original_name} ({$f->category}) ===\n" . mb_substr((string) $f->extracted_text, 0, 8000))
            ->implode("\n\n");
        $docsBlock = $uploadedDocsText !== ''
            ? "\nUPLOADED PDF & DOCUMENT CONTENT (CRITICAL — YOU MUST EXTRACT AND FEATURE THESE REAL OFFERINGS, DETAILS, PROJECTS, SPECS, PRICES, OR CREDENTIALS IN THE WEBSITE SECTIONS):\n" . mb_substr($uploadedDocsText, 0, 16000) . "\n"
            : '';

        $prompt = <<<PROMPT
You generate a complete, visually compelling, high-impact custom website for a real business based on verified information.
Write engaging, clear, professional copy (strong hero headline, persuasive subheadline, informative 2-3 sentence section body copy, and rich offering cards). Never write generic one-line filler when details exist in notes or uploaded PDFs.
{$templateInstruction}{$docsBlock}

Analyze the business and identify its business category: "hotel", "restaurant", "ngo", "healthcare", "retail", "construction", "services", or "general".
Different businesses must have distinctly tailored website designs, color palettes, typography, and section layouts:
- Hotel / Resort: Warm luxury tones (e.g. royal navy #0f172a, warm gold #b45309, champagne #fef3c7, ivory #f8fafc), rooms/suites with amenities and pricing, hotel facilities (spa, pool, dining), location. Layout: "hotel-luxury". Fonts: "Cinzel" or "Fraunces" / "Manrope".
- Restaurant: Warm appetizing colors (terracotta #b91c1c, deep wine, warm charcoal, gold), large food imagery, delicious menu items with real prices, location and hours. Layout: "restaurant-warm". Fonts: "Fraunces" or "Playfair Display" / "Manrope".
- NGO / Non-profit: Inspiring, trustworthy palette (forest green #047857, warm gold #d97706, clean slate #0f172a), mission statement, active projects with impact metrics, volunteer/donation activities. Layout: "ngo-impact". Fonts: "Plus Jakarta Sans" / "Inter".
- Medical / Clinic: Reassuring, clean healthcare colors (calming ocean/teal #0f766e, slate #1e293b, white #ffffff), clear medical services, verified credentials, patient appointment info. Layout: "medical-clean". Fonts: "Plus Jakarta Sans" / "Inter".
- Clothing / Retail: High-contrast editorial style (black #0a0a0a, ivory #fafaf9, rich amber/rose), product collections, photography focus. Layout: "fashion-minimal". Fonts: "Playfair Display" / "Inter".
- Construction / Contracting: Sturdy bold colors (safety amber/orange #c2410c, slate charcoal #1e293b, concrete gray), capabilities, completed project portfolio, why choose us. Layout: "industrial-bold". Fonts: "Outfit" / "Inter".
- Services / General: Polished professional modern design. Layout: "modern-split". Fonts: "Fraunces" / "Manrope".

Intelligently assign uploaded images to sections based on their visual content and recommended_section:
- Assign hotel room/suite photos to "rooms" or "products".
- Assign restaurant dishes/food to "products" (Menu) or "gallery".
- Assign exterior facade or most striking landscape photo to "home" (Hero).
- Assign NGO volunteer/fieldwork photos to "projects" or "gallery".
- Assign construction project photos to "projects" or "gallery".
- Never place images randomly or duplicate them needlessly across sections.
- Use only real photo IDs from the uploaded photo list.

Return JSON only with this shape:
{
  "needs_user_input": false,
  "questions": [{"field": "phone", "question": "...", "reason": "missing from sources"}],
  "business_summary": "one paragraph using only verified facts",
  "business_category": "hotel|restaurant|ngo|healthcare|retail|construction|services|general",
  "verified_facts": {"name": "", "city": "", "phone": "", "email": "", "address": "", "hours": "", "services": [], "products": []},
  "omitted_unverified": ["things you refused to invent"],
  "theme": {
    "category": "hotel|restaurant|ngo|healthcare|retail|construction|services|general",
    "primary": "#b91c1c",
    "secondary": "#1c1917",
    "accent": "#d97706",
    "background": "#fafaf9",
    "text": "#1c1917",
    "heading_color": "#1c1917",
    "button_bg": "#b91c1c",
    "button_text": "#ffffff",
    "section_bg": "#ffffff",
    "gradient_start": "#b91c1c",
    "gradient_end": "#1c1917",
    "font_heading": "Fraunces",
    "font_body": "Manrope",
    "layout": "restaurant-warm|hotel-luxury|ngo-impact|medical-clean|fashion-minimal|industrial-bold|modern-split"
  },
  "sections": [
    {
      "key": "home",
      "enabled": true,
      "title": "Home",
      "headline": "",
      "subheadline": "",
      "body": "",
      "items": [],
      "image_ids": [],
      "cta_text": "",
      "phone": "",
      "email": "",
      "address": "",
      "hours": "",
      "map_url": ""
    },
    {
      "key": "about",
      "enabled": true,
      "title": "About Us",
      "headline": "",
      "subheadline": "",
      "body": "",
      "items": [],
      "image_ids": []
    },
    {
      "key": "rooms",
      "enabled": false,
      "title": "Rooms & Suites",
      "headline": "Luxury Accommodations",
      "subheadline": "Thoughtfully appointed rooms and suites designed for supreme comfort",
      "body": "",
      "items": [{"title": "Room / Suite Name", "description": "Bed type, amenities, city view", "price": "₹... / night"}],
      "image_ids": []
    },
    {
      "key": "facilities",
      "enabled": false,
      "title": "Amenities & Facilities",
      "headline": "World-Class Amenities",
      "subheadline": "",
      "body": "",
      "items": [{"title": "Facility Name (e.g. Swimming Pool, Spa, Fitness Center)", "description": ""}],
      "image_ids": []
    },
    {
      "key": "projects",
      "enabled": false,
      "title": "Projects & Initiatives",
      "headline": "Our Work & Impact",
      "subheadline": "",
      "body": "",
      "items": [{"title": "Project Name", "description": "Key milestone or impact metric", "price": "Completed / Ongoing"}],
      "image_ids": []
    },
    {
      "key": "services",
      "enabled": false,
      "title": "Services",
      "headline": "",
      "subheadline": "",
      "body": "",
      "items": [{"title": "", "description": "", "price": ""}],
      "image_ids": []
    },
    {
      "key": "products",
      "enabled": false,
      "title": "Menu or Products",
      "headline": "",
      "subheadline": "",
      "body": "",
      "items": [{"title": "Item name", "description": "", "price": "₹..."}],
      "image_ids": []
    },
    {
      "key": "gallery",
      "enabled": false,
      "title": "Gallery",
      "headline": "",
      "subheadline": "",
      "body": "",
      "items": [],
      "image_ids": []
    },
    {
      "key": "why_choose_us",
      "enabled": false,
      "title": "Why Choose Us",
      "headline": "",
      "subheadline": "",
      "body": "",
      "items": [{"title": "Verified strength", "description": ""}],
      "image_ids": []
    },
    {
      "key": "testimonials",
      "enabled": false,
      "title": "Testimonials",
      "headline": "",
      "subheadline": "",
      "body": "",
      "items": [{"title": "Customer Name / Source", "description": "Verified quote or review"}],
      "image_ids": []
    },
    {
      "key": "faqs",
      "enabled": false,
      "title": "Frequently Asked Questions",
      "headline": "Frequently Asked Questions",
      "subheadline": "Helpful answers to common inquiries",
      "body": "",
      "items": [
        {"title": "Question relevant to this business?", "description": "Clear, factual answer based on verified facts."}
      ],
      "image_ids": []
    },
    {
      "key": "location",
      "enabled": false,
      "title": "Visit Us",
      "headline": "",
      "subheadline": "",
      "body": "",
      "items": [],
      "address": "",
      "hours": "",
      "map_url": ""
    },
    {
      "key": "contact",
      "enabled": true,
      "title": "Contact",
      "headline": "",
      "subheadline": "",
      "body": "",
      "cta_text": "Get in touch",
      "phone": "",
      "email": "",
      "address": "",
      "hours": "",
      "map_url": ""
    }
  ]
}

Rules:
- Never invent phone numbers, emails, addresses, prices, hours, owners, awards, or claims that are not in the source material.
- If a critical fact is missing or sources conflict, set needs_user_input=true and ask targeted questions. Do not guess.
- If instructed to use verified facts only, set needs_user_input=false, omit unknown fields, and never invent them.
- IMPORTANT SECTION QUALITY & CONSOLIDATION RULES:
  * Generate 4 to 6 substantial, meaningful sections total (for example: home, about, primary offerings such as services/products/rooms/projects, optional gallery if photos exist, and contact).
  * Combine related information into one rich section rather than splitting it across many thin sections:
    - Put address, opening hours, phone, email, and directions directly inside "contact" instead of creating a separate "location" section (only enable "location" for multi-branch directories).
    - Fold verified key highlights, awards, or reasons to choose you directly into "about" (in rich body copy or items) rather than adding separate "why_choose_us" or "faqs" sections unless extensive factual FAQs/testimonials exist.
    - Enable "gallery" ONLY when real uploaded photos exist (`image_ids` must be non-empty).
    - For hotels/resorts: focus on "home", "about", "rooms" (can mention facilities in descriptions), "facilities" only if rich separate amenities list exists, optional "gallery", and "contact".
    - For restaurants: focus on "home", "about", "products" (Menu with verified dishes & prices), optional "gallery" with real food photos, and "contact" (including address and hours).
    - For NGOs: focus on "home", "about" (including mission/impact), "projects", optional "gallery", and "contact".
    - For clinics, retail, construction, or services: focus on "home", "about", primary offering ("services", "products", or "projects"), optional "gallery", and "contact".
  * NEVER enable empty or filler sections.
- Use only uploaded photo IDs from the photo list whose description genuinely matches that section. If no confirmed uploaded photo matches a section (or the photo list is empty), set "image_ids": []. Never invent image URLs or force unrelated photos onto cards.
- body may contain simple safe HTML: p, ul, li, strong, em.
- User-provided answers override older conflicting sources.

Mode: {$mode}

User answers:
{$answers}

Uploaded photos:
{$photoJson}

Collected information:
{$collected}
PROMPT;

        return $this->gemini->generateJson($prompt);
    }

    protected function sectionPrompt(Business $business, WebsiteSection $section): string
    {
        $collected = json_encode($business->collected_information, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $current = json_encode($section->content_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $photos = json_encode($business->photos()->get(['id', 'original_name'])->toArray());
        $key = $section->key;

        return <<<PROMPT
Regenerate ONLY the "{$key}" section of this business website.

Return JSON only:
{
  "section": {
    "key": "{$key}",
    "enabled": true,
    "title": "",
    "headline": "",
    "subheadline": "",
    "body": "",
    "items": [{"title": "", "description": "", "price": ""}],
    "image_ids": [],
    "cta_text": "",
    "phone": "",
    "email": "",
    "address": "",
    "hours": "",
    "map_url": ""
  }
}

Rules:
- Do not invent business details.
- Use only collected information and the current section as context.
- Use only real photo IDs.
- Keep the same section key.

Current section:
{$current}

Photos:
{$photos}

Collected information:
{$collected}
PROMPT;
    }

    protected function extractSectionPayload(array $payload, string $key): array
    {
        if (isset($payload['section']) && is_array($payload['section'])) {
            return $payload['section'];
        }

        foreach ($payload['sections'] ?? [] as $section) {
            if (is_array($section) && ($section['key'] ?? null) === $key) {
                return $section;
            }
        }

        return $payload;
    }

    protected function normalizeTheme(array $theme): array
    {
        $primary = $theme['primary'] ?? '#0f766e';
        $secondary = $theme['secondary'] ?? '#0f172a';
        $accent = $theme['accent'] ?? '#f59e0b';
        $background = $theme['background'] ?? '#f8fafc';
        $text = $theme['text'] ?? '#0f172a';

        return [
            'category' => $theme['category'] ?? 'general',
            'primary' => $primary,
            'secondary' => $secondary,
            'accent' => $accent,
            'background' => $background,
            'text' => $text,
            'heading_color' => $theme['heading_color'] ?? $secondary,
            'button_bg' => $theme['button_bg'] ?? $primary,
            'button_text' => $theme['button_text'] ?? '#ffffff',
            'section_bg' => $theme['section_bg'] ?? '#ffffff',
            'gradient_start' => $theme['gradient_start'] ?? $primary,
            'gradient_end' => $theme['gradient_end'] ?? $secondary,
            'font_heading' => $theme['font_heading'] ?? 'Fraunces',
            'font_body' => $theme['font_body'] ?? 'Manrope',
            'layout' => $theme['layout'] ?? 'modern-split',
        ];
    }

    protected function normalizeSectionContent(array $raw): array
    {
        $items = [];
        foreach ($raw['items'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $items[] = [
                'title' => $item['title'] ?? '',
                'description' => $item['description'] ?? '',
                'price' => $item['price'] ?? '',
            ];
        }

        $imageIds = [];
        foreach ($raw['image_ids'] ?? [] as $id) {
            if (is_numeric($id)) {
                $imageIds[] = (int) $id;
            }
        }

        return [
            'title' => $raw['title'] ?? '',
            'enabled' => (bool) ($raw['enabled'] ?? true),
            'headline' => $raw['headline'] ?? '',
            'subheadline' => $raw['subheadline'] ?? '',
            'body' => $this->sanitizer->clean($raw['body'] ?? ''),
            'items' => $items,
            'image_ids' => $imageIds,
            'cta_text' => $raw['cta_text'] ?? '',
            'phone' => $raw['phone'] ?? '',
            'email' => $raw['email'] ?? '',
            'address' => $raw['address'] ?? '',
            'hours' => $raw['hours'] ?? '',
            'map_url' => $raw['map_url'] ?? '',
        ];
    }

    protected function ensureFilesAndPhotosReady(Business $business): void
    {
        foreach ($business->files as $file) {
            if ($file->category === 'photo' || $file->user_decision === 'skip') {
                continue;
            }
            if (filled($file->extracted_text) && $file->extraction_status === 'complete') {
                continue;
            }

            $path = $file->absolutePath();
            if (($file->mime === 'application/pdf') || str_ends_with(strtolower($file->original_name), '.pdf')) {
                $parsed = $this->pdfs->extract($path);
                if ($parsed['ok'] && trim($parsed['text']) !== '') {
                    $file->update([
                        'extracted_text' => "[Document: {$file->original_name}]\n" . mb_substr($parsed['text'], 0, 20000),
                        'extraction_status' => 'complete',
                        'extraction_error' => null,
                        'is_relevant' => true,
                        'user_decision' => 'auto',
                    ]);
                }
            } elseif (in_array($file->mime, ['text/plain', 'text/csv'], true) || preg_match('/\.(txt|csv)$/i', $file->original_name)) {
                if (\Illuminate\Support\Facades\Storage::disk($file->disk)->exists($file->path)) {
                    $text = (string) \Illuminate\Support\Facades\Storage::disk($file->disk)->get($file->path);
                    $file->update([
                        'extracted_text' => mb_substr($text, 0, 20000),
                        'extraction_status' => 'complete',
                        'extraction_error' => null,
                        'is_relevant' => true,
                        'user_decision' => 'auto',
                    ]);
                }
            }
        }

        if ($business->photos()->count() === 0) {
            $this->stockImages->autoPopulateVerifiedForBusiness($business, 5);
        }
    }
}
