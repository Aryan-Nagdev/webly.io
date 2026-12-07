@extends('layouts.app')
@section('title', 'Editor · ' . $business->displayName())

@section('head')
<style>
body.app-body { overflow: hidden; }
.app-shell { overflow: hidden; }
.app-main { overflow: hidden; display: flex; flex-direction: column; }
@media (max-width: 1024px) {
    body.app-body, .app-shell, .app-main { overflow: auto !important; height: auto !important; }
}
</style>
@endsection

@section('content')
@php
    $theme = $business->theme ?? [];
    $currentLayout = $theme['layout'] ?? 'modern-split';
    $currentFontHeading = $theme['font_heading'] ?? 'Fraunces';
    $currentFontBody = $theme['font_body'] ?? 'Manrope';
@endphp

<div class="editor-layout" style="height: 100vh; overflow: hidden;">

    {{-- ═══ LEFT PANEL ═══ --}}
    <div class="editor-panel">

        {{-- Header --}}
        <div class="editor-panel-header">
            <a class="editor-back" href="{{ route('businesses.show', $business) }}" title="Back to AI review & overview">
                <i class="bi bi-arrow-left" style="font-size: 0.8rem;"></i>
            </a>
            <div class="editor-biz-name">{{ $business->displayName() }}</div>
            <span class="status-badge {{ $business->status }}" style="font-size: 0.62rem; padding: 0.16rem 0.5rem;">
                {{ str_replace('_', ' ', $business->status) }}
            </span>
        </div>

        {{-- 5 Organized Tabs --}}
        <div class="editor-tabs">
            <button class="editor-tab active" onclick="switchTab('design')" id="tab-design" type="button">
                <i class="bi bi-palette2"></i> Design
            </button>
            <button class="editor-tab" onclick="switchTab('sections')" id="tab-sections" type="button">
                <i class="bi bi-layers"></i> Sections
            </button>
            <button class="editor-tab" onclick="switchTab('content')" id="tab-content" type="button">
                <i class="bi bi-type"></i> Content
            </button>
            <button class="editor-tab" onclick="switchTab('images')" id="tab-images" type="button">
                <i class="bi bi-images"></i> Images
            </button>
            <button class="editor-tab" onclick="switchTab('publish')" id="tab-publish" type="button">
                <i class="bi bi-send"></i> Publish
            </button>
        </div>

        {{-- Tab Content --}}
        <div class="editor-tab-content" id="editor-tab-content">

            {{-- ── TAB 1: DESIGN (Themes, Layouts, Fonts & 11 Colors) ── --}}
            <div class="editor-tab-pane active" id="pane-design">
                <div style="margin-bottom: 1.25rem;">
                    <div class="section-label-heading">Ready-Made Color Themes</div>
                    <div class="preset-grid">
                        @php
                        $themePresets = [
                            'royal_luxury' => ['label' => 'Royal Luxury', 'colors' => ['#0f172a', '#b45309']],
                            'warm_gourmet' => ['label' => 'Warm Gourmet', 'colors' => ['#b91c1c', '#d97706']],
                            'emerald_impact' => ['label' => 'Emerald Impact', 'colors' => ['#047857', '#d97706']],
                            'ocean_wellness' => ['label' => 'Ocean Wellness', 'colors' => ['#0f766e', '#0284c7']],
                            'midnight_luxe' => ['label' => 'Midnight Luxe', 'colors' => ['#18181b', '#e11d48']],
                            'sunset_glow' => ['label' => 'Sunset Glow', 'colors' => ['#ea580c', '#1e1b4b']],
                            'industrial_bold' => ['label' => 'Industrial Bold', 'colors' => ['#1e293b', '#c2410c']],
                            'editorial_ivory' => ['label' => 'Editorial Dark', 'colors' => ['#0f172a', '#6366f1']],
                        ];
                        @endphp
                        @foreach($themePresets as $key => $preset)
                            <button class="preset-btn" type="button" onclick="applyThemePreset('{{ $key }}')">
                                <div class="preset-swatch">
                                    <div class="preset-dot" style="background: {{ $preset['colors'][0] }};"></div>
                                    <div class="preset-dot" style="background: {{ $preset['colors'][1] }};"></div>
                                </div>
                                <span>{{ $preset['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <hr class="divider">

                <form method="POST" action="{{ route('editor.theme', $business) }}" id="themeForm">
                    @csrf @method('PUT')

                    {{-- Layout & Typography --}}
                    <div class="section-label-heading">Layout &amp; Typography</div>
                    <div class="editor-field">
                        <label for="layoutSelect">Website Layout Style</label>
                        <select class="add-section-select" name="layout" id="layoutSelect" style="margin-bottom: 0;"
                                onchange="updateLiveLayout(this.value)">
                            @foreach([
                                'hotel-luxury' => 'Hotel Luxury (Grand Frame & Stays)',
                                'restaurant-warm' => 'Restaurant Warm (Searchable Menu & Dining)',
                                'ngo-impact' => 'NGO Impact (Initiatives & Community)',
                                'medical-clean' => 'Medical Clean (Clinical Care & Services)',
                                'fashion-minimal' => 'Fashion Editorial (Minimal Sharp Lookbook)',
                                'industrial-bold' => 'Industrial Bold (Construction & Projects)',
                                'saas-dark' => 'Nebula Tech (SaaS & AI Startups)',
                                'education-academy' => 'Scholar Academy (Coaching & Courses)',
                                'creative-portfolio' => 'Studio Prism (Creators & Agencies)',
                                'salon-spa' => 'Serene Botanica (Salons & Spas)',
                                'fitness-energy' => 'Pulse Athletics (Gyms & Sports)',
                                'real-estate' => 'Horizon Estates (Real Estate & Interiors)',
                                'modern-split' => 'Modern Split (Clean Services & Agency)',
                            ] as $val => $label)
                                <option value="{{ $val }}" @selected($currentLayout === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; margin-bottom: 1.1rem;">
                        <div class="editor-field" style="margin-bottom: 0;">
                            <label for="fontHeadingSelect">Heading Font</label>
                            <select class="add-section-select" name="font_heading" id="fontHeadingSelect" style="margin-bottom: 0;"
                                    onchange="updateLivePreview('--font-heading', '\'' + this.value + '\', Georgia, serif')">
                                @foreach(['Fraunces', 'Cinzel', 'Playfair Display', 'Cormorant Garamond', 'Outfit', 'Space Grotesk', 'Plus Jakarta Sans', 'Inter'] as $font)
                                    <option value="{{ $font }}" @selected($currentFontHeading === $font)>{{ $font }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="editor-field" style="margin-bottom: 0;">
                            <label for="fontBodySelect">Body Font</label>
                            <select class="add-section-select" name="font_body" id="fontBodySelect" style="margin-bottom: 0;"
                                    onchange="updateLivePreview('--font-body', '\'' + this.value + '\', system-ui, sans-serif')">
                                @foreach(['Manrope', 'Inter', 'Plus Jakarta Sans', 'DM Sans'] as $font)
                                    <option value="{{ $font }}" @selected($currentFontBody === $font)>{{ $font }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <hr class="divider">

                    {{-- 11 Color Controls --}}
                    @php
                        $colorFields = [
                            'primary' => ['label' => 'Primary Brand', 'default' => '#0f766e', 'css' => '--primary'],
                            'secondary' => ['label' => 'Secondary', 'default' => '#0f172a', 'css' => '--secondary'],
                            'accent' => ['label' => 'Accent Highlight', 'default' => '#f59e0b', 'css' => '--accent'],
                            'background' => ['label' => 'Page Background', 'default' => '#f8fafc', 'css' => '--background'],
                            'section_bg' => ['label' => 'Card / Section BG', 'default' => '#ffffff', 'css' => '--section-bg'],
                            'heading_color' => ['label' => 'Headings Color', 'default' => '#0f172a', 'css' => '--heading-color'],
                            'text' => ['label' => 'Body Text Color', 'default' => '#1e293b', 'css' => '--text'],
                            'button_bg' => ['label' => 'Button BG', 'default' => '#0f766e', 'css' => '--button-bg'],
                            'button_text' => ['label' => 'Button Text', 'default' => '#ffffff', 'css' => '--button-text'],
                            'gradient_start' => ['label' => 'Hero Gradient Start', 'default' => '#0f766e', 'css' => '--gradient-start'],
                            'gradient_end' => ['label' => 'Hero Gradient End', 'default' => '#0f172a', 'css' => '--gradient-end'],
                        ];
                    @endphp

                    <div class="section-label-heading">Custom Colors (HEX)</div>
                    <div class="color-grid">
                        @foreach ($colorFields as $key => $conf)
                            @php $val = $theme[$key] ?? $conf['default']; @endphp
                            <div class="color-field-wrap">
                                <div class="color-field-label">{{ $conf['label'] }}</div>
                                <div class="color-field-row">
                                    <input class="color-swatch" type="color" id="picker_{{ $key }}" value="{{ $val }}"
                                           oninput="syncColor('{{ $key }}', this.value, '{{ $conf['css'] }}')">
                                    <input class="color-hex-input" type="text" id="hex_{{ $key }}" name="{{ $key }}"
                                           value="{{ $val }}" maxlength="7"
                                           oninput="syncColor('{{ $key }}', this.value, '{{ $conf['css'] }}')">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div style="margin-top: 1.15rem; display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                        <span style="font-size: 0.72rem; color: rgba(255,255,255,0.4);">
                            <i class="bi bi-eye"></i> Updates live preview
                        </span>
                        <button class="btn-primary" type="submit" style="font-size: 0.82rem; padding: 0.55rem 1.15rem;">
                            <i class="bi bi-check2"></i> Save Design
                        </button>
                    </div>
                </form>
            </div>

            {{-- ── TAB 2: SECTIONS (Add, Remove, Regenerate, Overview) ── --}}
            <div class="editor-tab-pane" id="pane-sections">
                <div class="section-label-heading">Add New Section</div>
                <form method="POST" action="{{ route('editor.sections.store', $business) }}" style="margin-bottom: 1.25rem;">
                    @csrf
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <div>
                            <label class="form-label">Section Type</label>
                            <select class="add-section-select" name="key" id="sectionKeySelect"
                                    onchange="document.getElementById('sectionTitleInput').value = this.options[this.selectedIndex].text;">
                                <option value="about">About Us</option>
                                <option value="rooms">Rooms &amp; Suites</option>
                                <option value="services">Services</option>
                                <option value="products">Products / Menu</option>
                                <option value="projects">Projects &amp; Portfolio</option>
                                <option value="facilities">Amenities &amp; Facilities</option>
                                <option value="gallery">Gallery</option>
                                <option value="why_choose_us">Why Choose Us</option>
                                <option value="testimonials">Testimonials</option>
                                <option value="faqs">FAQs</option>
                                <option value="location">Location / Hours</option>
                                <option value="contact">Contact &amp; Inquiry</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label">Display Title</label>
                            <input class="add-section-select" name="title" id="sectionTitleInput" value="About Us" required>
                        </div>
                    </div>
                    <button class="btn-primary" type="submit" style="width: 100%; justify-content: center; font-size: 0.82rem; padding: 0.55rem;">
                        <i class="bi bi-plus-lg"></i> Add Section to Website
                    </button>
                </form>

                <hr class="divider">

                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                    <div class="section-label-heading" style="margin-bottom: 0;">Manage &amp; Reorder Sections (<span id="sectionsCountBadge">{{ $business->sections->count() }}</span>)</div>
                    <span id="reorderStatusBadge" style="font-size: 0.7rem; color: #34d399; display: none; font-weight: 600;">
                        <i class="bi bi-check2"></i> Order saved
                    </span>
                </div>
                <p style="font-size: 0.74rem; color: rgba(255,255,255,0.42); margin-bottom: 0.85rem; line-height: 1.5;">
                    Drag and drop cards (or use arrows) to reorder sections, edit content, generate section copy with AI, or remove sections.
                </p>

                <div id="sortableSectionsList">
                    @foreach ($business->sections as $section)
                        <div class="section-item" draggable="true" data-section-id="{{ $section->id }}" data-section-key="{{ $section->key }}" style="padding: 0.85rem; cursor: grab;">
                            <div style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.65rem;">
                                <i class="bi bi-grip-vertical section-drag" title="Drag to reorder"></i>
                                <span style="width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; background: {{ $section->is_enabled ? '#34d399' : '#ef4444' }};"></span>
                                <div class="section-name">{{ $section->title ?: ucfirst(str_replace('_', ' ', $section->key)) }}</div>
                                <span class="section-key-badge">{{ $section->is_enabled ? 'Visible' : 'Hidden' }}</span>
                                <button type="button" class="editor-mini-btn" style="padding: 0.2rem 0.4rem; background: rgba(255,255,255,0.04); border-color: rgba(255,255,255,0.08); color: rgba(255,255,255,0.6);"
                                        onclick="moveSectionOrder({{ $section->id }}, -1)" title="Move up">
                                    <i class="bi bi-chevron-up"></i>
                                </button>
                                <button type="button" class="editor-mini-btn" style="padding: 0.2rem 0.4rem; background: rgba(255,255,255,0.04); border-color: rgba(255,255,255,0.08); color: rgba(255,255,255,0.6);"
                                        onclick="moveSectionOrder({{ $section->id }}, 1)" title="Move down">
                                    <i class="bi bi-chevron-down"></i>
                                </button>
                            </div>
                            <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                <button type="button" class="editor-mini-btn regen" style="flex: 1; justify-content: center;"
                                        onclick="openSectionInContent({{ $section->id }}, '{{ $section->key }}')">
                                    <i class="bi bi-pencil"></i> Edit Content
                                </button>
                                <form method="POST" action="{{ route('editor.sections.regenerate', [$business, $section]) }}"
                                      data-ai-wait="Generating fresh content for {{ $section->key }} with AI…">
                                    @csrf
                                    <button class="editor-mini-btn regen" type="submit" title="Generate section content using AI">
                                        <i class="bi bi-stars"></i> AI Write
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('editor.sections.destroy', [$business, $section]) }}"
                                      onsubmit="return confirm('Remove the &quot;{{ addslashes($section->title ?: $section->key) }}&quot; section from this website?');">
                                    @csrf @method('DELETE')
                                    <button class="editor-mini-btn del" type="submit" title="Delete section">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ── TAB 3: CONTENT (Edit Headings, Paragraphs, Items & Business Info) ── --}}
            <div class="editor-tab-pane" id="pane-content">
                <div class="section-label-heading">Edit Section Content ({{ $business->sections->count() }})</div>
                <p style="font-size: 0.74rem; color: rgba(255,255,255,0.4); margin-bottom: 0.85rem;">
                    Click a section to expand its headings, body text, items, and contact details. Headlines preview immediately as you type.
                </p>

                @foreach ($business->sections as $section)
                    <div class="section-item" id="section-item-{{ $section->id }}">
                        <div class="section-item-header" onclick="toggleSectionEdit({{ $section->id }})">
                            <span style="width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; background: {{ $section->is_enabled ? '#34d399' : '#64748b' }};"></span>
                            <div class="section-name">{{ $section->title ?: ucfirst(str_replace('_', ' ', $section->key)) }}</div>
                            <span class="section-key-badge">{{ $section->key }}</span>
                            <i class="bi bi-chevron-down" style="font-size: 0.7rem; color: rgba(255,255,255,0.35); transition: transform 0.2s;" id="chevron-{{ $section->id }}"></i>
                        </div>

                        <div class="section-item-body" style="display: none;" id="section-body-{{ $section->id }}">
                            <form method="POST" action="{{ route('editor.sections.update', [$business, $section]) }}">
                                @csrf @method('PUT')

                                <div style="margin: 0.65rem 0 0.85rem;">
                                    <input type="hidden" name="is_enabled" value="0">
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="is_enabled" value="1"
                                               {{ $section->is_enabled ? 'checked' : '' }}
                                               onchange="this.form.submit()">
                                        <div class="toggle-track"></div>
                                        <span>Visible on website</span>
                                    </label>
                                </div>

                                <div class="editor-field">
                                    <label>Navigation Title</label>
                                    <input class="editor-input" name="title" value="{{ $section->content('title', $section->title) }}" placeholder="Section nav title">
                                </div>
                                <div class="editor-field">
                                    <label>Main Headline</label>
                                    <input class="editor-input" name="headline" value="{{ $section->content('headline') }}" placeholder="Section headline"
                                           oninput="updateLiveSectionText('{{ $section->key }}', 'headline', this.value)">
                                </div>
                                <div class="editor-field">
                                    <label>Subheadline</label>
                                    <input class="editor-input" name="subheadline" value="{{ $section->content('subheadline') }}" placeholder="Supporting subtitle"
                                           oninput="updateLiveSectionText('{{ $section->key }}', 'subheadline', this.value)">
                                </div>
                                <div class="editor-field">
                                    <label>Body / Paragraph</label>
                                    <textarea class="editor-input" name="body" rows="3"
                                              oninput="updateLiveSectionText('{{ $section->key }}', 'body', this.value)">{{ $section->content('body') }}</textarea>
                                </div>

                                @if ($section->key === 'contact' || $section->key === 'location')
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                        <div class="editor-field">
                                            <label>Phone</label>
                                            <input class="editor-input" name="phone" value="{{ $section->content('phone') }}" placeholder="+91 ...">
                                        </div>
                                        <div class="editor-field">
                                            <label>Email</label>
                                            <input class="editor-input" type="email" name="email" value="{{ $section->content('email') }}" placeholder="info@...">
                                        </div>
                                    </div>
                                    <div class="editor-field">
                                        <label>Address</label>
                                        <input class="editor-input" name="address" value="{{ $section->content('address') }}" placeholder="Full address">
                                    </div>
                                    <div class="editor-field">
                                        <label>Operating Hours</label>
                                        <input class="editor-input" name="hours" value="{{ $section->content('hours') }}" placeholder="Mon–Sun 9am–10pm">
                                    </div>
                                @endif

                                <div class="editor-field">
                                    <label>Button / CTA Text</label>
                                    <input class="editor-input" name="cta_text" value="{{ $section->content('cta_text') }}" placeholder="Action button label">
                                </div>

                                {{-- Structured Items --}}
                                @php $items = $section->content('items', []); @endphp
                                @if (count($items) > 0 || in_array($section->key, ['products', 'services', 'why_choose_us', 'testimonials', 'rooms', 'facilities', 'projects', 'faqs']))
                                    <div style="margin-bottom: 0.85rem;">
                                        <div class="section-label-heading">Items ({{ count($items) }})</div>
                                        @foreach ($items as $i => $item)
                                            <div class="item-entry">
                                                <div class="editor-field" style="margin-bottom: 0.35rem;">
                                                    <label>Title</label>
                                                    <input class="editor-input" name="items[{{ $i }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Item title">
                                                </div>
                                                <div class="editor-field" style="margin-bottom: 0.35rem;">
                                                    <label>Description</label>
                                                    <input class="editor-input" name="items[{{ $i }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description">
                                                </div>
                                                <div class="editor-field" style="margin-bottom: 0;">
                                                    <label>Price / Badge</label>
                                                    <input class="editor-input" name="items[{{ $i }}][price]" value="{{ $item['price'] ?? '' }}" placeholder="₹...">
                                                </div>
                                            </div>
                                        @endforeach
                                        <div class="item-entry" style="border-color: rgba(99,102,241,0.25); background: rgba(99,102,241,0.05);">
                                            <div style="font-size: 0.7rem; font-weight: 700; color: var(--brand-light); margin-bottom: 0.45rem; letter-spacing: 0.04em; text-transform: uppercase;">
                                                + Add new item
                                            </div>
                                            <div class="editor-field" style="margin-bottom: 0.35rem;">
                                                <label>Title</label>
                                                <input class="editor-input" name="items[{{ count($items) }}][title]" placeholder="New item title">
                                            </div>
                                            <div class="editor-field" style="margin-bottom: 0.35rem;">
                                                <label>Description</label>
                                                <input class="editor-input" name="items[{{ count($items) }}][description]" placeholder="Item details">
                                            </div>
                                            <div class="editor-field" style="margin-bottom: 0;">
                                                <label>Price / Badge</label>
                                                <input class="editor-input" name="items[{{ count($items) }}][price]" placeholder="₹...">
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- Photo Assignment --}}
                                @if ($business->photos->isNotEmpty())
                                    <div style="margin-bottom: 0.85rem;">
                                        <div class="section-label-heading">Section Photos</div>
                                        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.4rem;">
                                            @foreach ($business->photos as $photo)
                                                <label style="cursor: pointer; position: relative; border-radius: 7px; overflow: hidden; aspect-ratio: 1; border: 2px solid {{ in_array($photo->id, $section->content('image_ids', [])) ? 'var(--brand)' : 'rgba(255,255,255,0.08)' }};"
                                                       title="{{ $photo->original_name }}">
                                                    <input type="checkbox" name="image_ids[]" value="{{ $photo->id }}"
                                                           @checked(in_array($photo->id, $section->content('image_ids', [])))
                                                           style="position: absolute; top: 4px; left: 4px; z-index: 2; accent-color: var(--brand);">
                                                    <img src="{{ route('files.show', $photo) }}" alt="{{ $photo->original_name }}" style="width: 100%; height: 100%; object-fit: cover;">
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <button class="btn-primary" type="submit" style="width: 100%; justify-content: center; font-size: 0.82rem; padding: 0.55rem;">
                                    <i class="bi bi-check2"></i> Save {{ ucfirst(str_replace('_', ' ', $section->key)) }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach

                <hr class="divider">

                {{-- Core Business Information Form --}}
                <div class="section-label-heading">Core Business Information</div>
                <form method="POST" action="{{ route('businesses.update', $business) }}" class="section-item" style="padding: 0.9rem;">
                    @csrf @method('PUT')
                    <div class="editor-field">
                        <label>Business Name</label>
                        <input class="editor-input" name="name" value="{{ old('name', $business->name) }}" placeholder="Business name">
                    </div>
                    <div class="editor-field">
                        <label>City</label>
                        <input class="editor-input" name="city" value="{{ old('city', $business->city) }}" placeholder="City">
                    </div>
                    <div class="editor-field">
                        <label>Notes &amp; Verified Highlights</label>
                        <textarea class="editor-input" name="notes" rows="3">{{ old('notes', $business->notes) }}</textarea>
                    </div>
                    <button class="btn-secondary" type="submit" style="width: 100%; justify-content: center; font-size: 0.8rem; padding: 0.5rem;">
                        <i class="bi bi-check2"></i> Update Business Info
                    </button>
                </form>
            </div>

            {{-- ── TAB 4: IMAGES ── --}}
            <div class="editor-tab-pane" id="pane-images">
                <div class="section-label-heading">Find Real Images Online</div>
                <div style="margin-bottom: 1.25rem; padding: 0.85rem; background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.2); border-radius: var(--radius);">
                    <div style="display: flex; gap: 0.45rem; margin-bottom: 0.55rem;">
                        <input class="editor-input" id="stockImageQuery" type="text" value="{{ $business->displayName() }}" placeholder="Search images (e.g. satellite, cafe, interior)">
                        <button type="button" class="btn-primary" style="padding: 0.45rem 0.85rem; font-size: 0.78rem; flex-shrink: 0;" onclick="searchStockImages()">
                            <i class="bi bi-search"></i> Find
                        </button>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.55rem;">
                        <label style="font-size: 0.72rem; color: rgba(255,255,255,0.55); white-space: nowrap;">Add to:</label>
                        <select class="add-section-select" id="stockTargetSection" style="margin-bottom: 0; font-size: 0.75rem; padding: 0.3rem 0.5rem;">
                            <option value="home">Hero Banner</option>
                            <option value="about">About Section</option>
                            <option value="gallery">Gallery Switcher</option>
                            <option value="projects">Projects</option>
                            <option value="rooms">Rooms</option>
                        </select>
                    </div>
                    <div id="stockImageResults" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;"></div>
                </div>

                <hr class="divider">
                <div class="section-label-heading">Upload Photo</div>
                <form method="POST" action="{{ route('editor.photos', $business) }}" enctype="multipart/form-data"
                      style="margin-bottom: 1.5rem;">
                    @csrf
                    <div class="upload-zone" style="margin-bottom: 0.65rem;">
                        <div class="upload-zone-icon">📸</div>
                        <div class="upload-zone-label">Click or drop photo here</div>
                        <div class="upload-zone-desc">JPEG, PNG, WebP (Max 5MB)</div>
                        <input type="file" name="photo" accept="image/*" required>
                    </div>
                    <button class="btn-primary" type="submit" style="width: 100%; justify-content: center; font-size: 0.82rem; padding: 0.55rem;">
                        <i class="bi bi-upload"></i> Upload Photo
                    </button>
                </form>

                <hr class="divider">
                <div class="section-label-heading">Photo Library ({{ $business->photos->count() }})</div>
                <p style="font-size: 0.74rem; color: rgba(255,255,255,0.38); margin-bottom: 0.75rem;">
                    To place any uploaded photo in a section, open that section inside the <strong>Content</strong> tab and check the thumbnail.
                </p>

                @forelse($business->photos as $photo)
                    @php $meta = $photo->visualMetadata(); @endphp
                    <div class="file-row">
                        <img class="file-thumb" src="{{ route('files.show', $photo) }}" alt="{{ $photo->original_name }}">
                        <div class="file-info">
                            <div class="file-name">{{ Str::limit($photo->original_name, 26) }}</div>
                            <div class="file-meta">
                                @if (!empty($meta['recommended_section']))
                                    <span class="chip purple" style="font-size: 0.65rem;">→ {{ $meta['recommended_section'] }}</span>
                                @endif
                                @if (!empty($meta['orientation']))
                                    <span class="chip gray" style="font-size: 0.65rem;">{{ $meta['orientation'] }}</span>
                                @endif
                            </div>
                            @if (!empty($meta['description']))
                                <div style="font-size: 0.7rem; color: rgba(255,255,255,0.35); margin-top: 0.2rem; line-height: 1.3;">{{ Str::limit($meta['description'], 60) }}</div>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('businesses.files.destroy', [$business, $photo]) }}">
                            @csrf @method('DELETE')
                            <button class="btn-danger" type="submit" style="padding: 0.3rem 0.5rem; font-size: 0.72rem;" title="Delete photo">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                @empty
                    <div style="text-align: center; padding: 1.5rem; color: rgba(255,255,255,0.3); font-size: 0.82rem;">
                        <div style="font-size: 1.5rem; margin-bottom: 0.4rem; opacity: 0.35;">🖼️</div>
                        No photos uploaded yet
                    </div>
                @endforelse

                @if($business->files->where('category', '!=', 'photo')->isNotEmpty())
                    <hr class="divider">
                    <div class="section-label-heading">Documents ({{ $business->files->where('category', '!=', 'photo')->count() }})</div>
                    @foreach($business->files->where('category', '!=', 'photo') as $doc)
                        <div class="file-row">
                            <div class="file-icon"><i class="bi bi-file-earmark-pdf"></i></div>
                            <div class="file-info">
                                <div class="file-name">{{ Str::limit($doc->original_name, 24) }}</div>
                                <div class="file-meta"><span class="chip gray" style="font-size: 0.65rem;">{{ $doc->category }}</span></div>
                            </div>
                            <form method="POST" action="{{ route('businesses.files.destroy', [$business, $doc]) }}">
                                @csrf @method('DELETE')
                                <button class="btn-danger" type="submit" style="padding: 0.3rem 0.5rem; font-size: 0.72rem;"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- ── TAB 5: PUBLISH ── --}}
            <div class="editor-tab-pane" id="pane-publish">
                @if($business->isPublished())
                    <div style="background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.25); border-radius: var(--radius); padding: 1.15rem; margin-bottom: 1.25rem; text-align: center;">
                        <div style="font-size: 1.4rem; margin-bottom: 0.4rem;">🌐</div>
                        <div style="font-size: 0.85rem; font-weight: 700; color: #34d399; margin-bottom: 0.4rem;">Website is Live!</div>
                        <div class="published-url-display" style="justify-content: center;">
                            <span id="livePublicUrl">{{ $business->published_url }}</span>
                        </div>
                        <div style="display: flex; gap: 0.5rem; justify-content: center; margin-top: 0.75rem;">
                            <button type="button" class="btn-secondary" style="font-size: 0.76rem; padding: 0.42rem 0.85rem;" onclick="copyPublicUrl()">
                                <i class="bi bi-clipboard"></i> <span id="copyUrlText">Copy URL</span>
                            </button>
                            <a class="btn-success" href="{{ $business->published_url }}" target="_blank" style="font-size: 0.78rem; padding: 0.42rem 0.95rem;">
                                <i class="bi bi-box-arrow-up-right"></i> Open Live
                            </a>
                        </div>
                    </div>
                @endif

                <div class="publish-panel">
                    <div style="font-size: 0.88rem; font-weight: 700; color: #fff; margin-bottom: 0.4rem;">
                        {{ $business->isPublished() ? '📡 Update Published Website' : '🚀 Publish Website' }}
                    </div>
                    <div style="font-size: 0.78rem; color: rgba(255,255,255,0.48); margin-bottom: 1rem; line-height: 1.55;">
                        {{ $business->isPublished()
                            ? 'Push your latest edits to the live public URL. Your current live version remains unchanged until you publish.'
                            : 'Generate a real shareable URL for your website. Anyone can visit it without logging in.'
                        }}
                    </div>
                    <form method="POST" action="{{ route('businesses.publish', $business) }}" data-ai-wait="Publishing your website…">
                        @csrf
                        <button class="btn-success" type="submit" style="width: 100%; justify-content: center; font-size: 0.88rem; padding: 0.72rem;">
                            <i class="bi bi-send"></i>
                            {{ $business->isPublished() ? 'Update Published Website' : 'Publish Website Now' }}
                        </button>
                    </form>
                </div>

                <hr class="divider">

                <div class="section-label-heading">Full AI Regeneration</div>
                <form method="POST" action="{{ route('businesses.generate', $business) }}" data-ai-wait="AI is regenerating your entire website…"
                      style="padding: 1rem; background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.18); border-radius: var(--radius); margin-bottom: 1rem;">
                    @csrf
                    <div style="font-size: 0.82rem; font-weight: 600; color: rgba(255,255,255,0.75); margin-bottom: 0.5rem;">Regenerate Website with AI</div>
                    <div style="font-size: 0.74rem; color: rgba(255,255,255,0.4); margin-bottom: 0.75rem; line-height: 1.5;">
                        Rebuilds all sections from your collected business facts and uploaded files.
                    </div>
                    <button class="btn-secondary" type="submit" style="width: 100%; justify-content: center; font-size: 0.82rem;">
                        <i class="bi bi-arrow-repeat"></i> Regenerate Full Website
                    </button>
                </form>

                @if($business->revisions->isNotEmpty())
                    <hr class="divider">
                    <div class="section-label-heading">Recent Revisions</div>
                    @foreach($business->revisions->take(6) as $rev)
                        <div style="display: flex; justify-content: space-between; padding: 0.4rem 0; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.74rem;">
                            <span style="color: rgba(255,255,255,0.6);">{{ ucfirst(str_replace('_', ' ', $rev->action)) }}</span>
                            <span style="color: rgba(255,255,255,0.3);">{{ $rev->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                @endif
            </div>

        </div>{{-- /editor-tab-content --}}
    </div>{{-- /editor-panel --}}

    {{-- ═══ RIGHT: LIVE PREVIEW ═══ --}}
    <div class="editor-preview">
        <div class="editor-preview-topbar">
            <div class="preview-url-bar">
                <i class="bi bi-lock-fill"></i>
                {{ $business->published_url ?: route('editor.preview', $business) }}
            </div>

            <div class="viewport-switcher" title="Preview screen size">
                <button type="button" class="viewport-btn active" onclick="setViewport('100%', this)" title="Desktop view">
                    <i class="bi bi-laptop"></i>
                </button>
                <button type="button" class="viewport-btn" onclick="setViewport('768px', this)" title="Tablet view">
                    <i class="bi bi-tablet"></i>
                </button>
                <button type="button" class="viewport-btn" onclick="setViewport('390px', this)" title="Mobile view">
                    <i class="bi bi-phone"></i>
                </button>
            </div>

            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="button" class="btn-secondary" style="font-size: 0.76rem; padding: 0.4rem 0.75rem;"
                        onclick="document.getElementById('previewIframe').contentWindow.location.reload()" title="Reload preview">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <a class="btn-secondary" href="{{ route('editor.preview', $business) }}" target="_blank"
                   style="font-size: 0.76rem; padding: 0.4rem 0.8rem;">
                    <i class="bi bi-arrows-fullscreen"></i> Full screen
                </a>
                @if($business->isPublished())
                    <a class="btn-success" href="{{ $business->published_url }}" target="_blank"
                       style="font-size: 0.76rem; padding: 0.4rem 0.8rem;">
                        <i class="bi bi-box-arrow-up-right"></i> Live
                    </a>
                @endif
            </div>
        </div>

        <div class="preview-frame-stage" id="previewStage">
            <iframe class="preview-iframe" id="previewIframe"
                    src="{{ route('editor.preview', $business) }}"
                    title="Website preview"></iframe>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
const EDITOR_STORAGE_KEY = 'ai_builder_tab_{{ $business->id }}';
const EDITOR_SECTION_KEY = 'ai_builder_sec_{{ $business->id }}';

// ── Tab Switching with session persistence ──
function switchTab(name) {
    document.querySelectorAll('.editor-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.editor-tab-pane').forEach(p => p.classList.remove('active'));
    const tab = document.getElementById('tab-' + name);
    const pane = document.getElementById('pane-' + name);
    if (tab) tab.classList.add('active');
    if (pane) pane.classList.add('active');
    try { sessionStorage.setItem(EDITOR_STORAGE_KEY, name); } catch (e) {}
}

// ── Jump from Sections tab to Content tab + expand section + scroll iframe ──
function openSectionInContent(sectionId, sectionKey) {
    switchTab('content');
    const body = document.getElementById('section-body-' + sectionId);
    if (body && body.style.display === 'none') {
        toggleSectionEdit(sectionId);
    }
    const item = document.getElementById('section-item-' + sectionId);
    if (item) item.scrollIntoView({ behavior: 'smooth', block: 'start' });
    scrollIframeToSection(sectionKey);
}

// ── Section expand/collapse ──
function toggleSectionEdit(id) {
    const body = document.getElementById('section-body-' + id);
    const chevron = document.getElementById('chevron-' + id);
    if (!body) return;
    const isOpen = body.style.display !== 'none';
    body.style.display = isOpen ? 'none' : 'block';
    if (chevron) chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
    try { sessionStorage.setItem(EDITOR_SECTION_KEY, isOpen ? '' : String(id)); } catch (e) {}
}

// ── Restore last active tab & expanded section after form POST reload ──
(function restoreEditorState() {
    try {
        const savedTab = sessionStorage.getItem(EDITOR_STORAGE_KEY);
        if (savedTab && document.getElementById('tab-' + savedTab)) {
            switchTab(savedTab);
        }
        const savedSec = sessionStorage.getItem(EDITOR_SECTION_KEY);
        if (savedSec && document.getElementById('section-body-' + savedSec)) {
            const body = document.getElementById('section-body-' + savedSec);
            if (body.style.display === 'none') toggleSectionEdit(savedSec);
        }
    } catch (e) {}
})();

// ── Viewport Switcher (Desktop / Tablet / Mobile) ──
function setViewport(width, btn) {
    const iframe = document.getElementById('previewIframe');
    const stage = document.getElementById('previewStage');
    document.querySelectorAll('.viewport-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    if (iframe) iframe.style.width = width;
    if (stage) stage.classList.toggle('constrained', width !== '100%');
}

// ── Color Syncing & Live Preview ──
function syncColor(key, value, cssVar) {
    const picker = document.getElementById('picker_' + key);
    const hex = document.getElementById('hex_' + key);
    if (picker && /^#[0-9A-Fa-f]{6}$/.test(value)) picker.value = value;
    if (hex && hex.value !== value) hex.value = value;
    updateLivePreview(cssVar, value);
}

const presets = {
    royal_luxury: { layout: 'hotel-luxury', font_heading: 'Cinzel', font_body: 'Manrope', primary: '#0f172a', secondary: '#b45309', accent: '#d97706', background: '#fafaf9', section_bg: '#ffffff', heading_color: '#0f172a', text: '#1e293b', button_bg: '#b45309', button_text: '#ffffff', gradient_start: '#0f172a', gradient_end: '#b45309' },
    warm_gourmet: { layout: 'restaurant-warm', font_heading: 'Playfair Display', font_body: 'Manrope', primary: '#b91c1c', secondary: '#1c1917', accent: '#d97706', background: '#fafaf9', section_bg: '#ffffff', heading_color: '#1c1917', text: '#292524', button_bg: '#b91c1c', button_text: '#ffffff', gradient_start: '#b91c1c', gradient_end: '#1c1917' },
    emerald_impact: { layout: 'ngo-impact', font_heading: 'Plus Jakarta Sans', font_body: 'Inter', primary: '#047857', secondary: '#0f172a', accent: '#d97706', background: '#f0fdf4', section_bg: '#ffffff', heading_color: '#0f172a', text: '#1e293b', button_bg: '#047857', button_text: '#ffffff', gradient_start: '#047857', gradient_end: '#0f172a' },
    ocean_wellness: { layout: 'medical-clean', font_heading: 'Plus Jakarta Sans', font_body: 'Inter', primary: '#0f766e', secondary: '#0f172a', accent: '#0284c7', background: '#f0f9ff', section_bg: '#ffffff', heading_color: '#0f172a', text: '#334155', button_bg: '#0f766e', button_text: '#ffffff', gradient_start: '#0f766e', gradient_end: '#0284c7' },
    midnight_luxe: { layout: 'fashion-minimal', font_heading: 'Playfair Display', font_body: 'Inter', primary: '#18181b', secondary: '#27272a', accent: '#e11d48', background: '#fafafa', section_bg: '#ffffff', heading_color: '#09090b', text: '#27272a', button_bg: '#18181b', button_text: '#ffffff', gradient_start: '#18181b', gradient_end: '#e11d48' },
    sunset_glow: { layout: 'modern-split', font_heading: 'Fraunces', font_body: 'Manrope', primary: '#ea580c', secondary: '#1e1b4b', accent: '#f59e0b', background: '#fff7ed', section_bg: '#ffffff', heading_color: '#1e1b4b', text: '#1f2937', button_bg: '#ea580c', button_text: '#ffffff', gradient_start: '#ea580c', gradient_end: '#1e1b4b' },
    industrial_bold: { layout: 'industrial-bold', font_heading: 'Outfit', font_body: 'Inter', primary: '#c2410c', secondary: '#1e293b', accent: '#f59e0b', background: '#f8fafc', section_bg: '#ffffff', heading_color: '#0f172a', text: '#0f172a', button_bg: '#c2410c', button_text: '#ffffff', gradient_start: '#1e293b', gradient_end: '#c2410c' },
    editorial_ivory: { layout: 'modern-split', font_heading: 'Fraunces', font_body: 'Inter', primary: '#4f46e5', secondary: '#0f172a', accent: '#f59e0b', background: '#0b0f1a', section_bg: '#141b2d', heading_color: '#f8fafc', text: '#cbd5e1', button_bg: '#6366f1', button_text: '#ffffff', gradient_start: '#1e1b4b', gradient_end: '#4f46e5' }
};

const cssVarMap = {
    primary: '--primary', secondary: '--secondary', accent: '--accent',
    background: '--background', section_bg: '--section-bg',
    heading_color: '--heading-color', text: '--text',
    button_bg: '--button-bg', button_text: '--button-text',
    gradient_start: '--gradient-start', gradient_end: '--gradient-end'
};

function applyThemePreset(presetKey) {
    const preset = presets[presetKey];
    if (!preset) return;

    if (preset.layout) {
        const ls = document.getElementById('layoutSelect');
        if (ls) ls.value = preset.layout;
        updateLiveLayout(preset.layout);
    }
    if (preset.font_heading) {
        const fh = document.getElementById('fontHeadingSelect');
        if (fh) fh.value = preset.font_heading;
        updateLivePreview('--font-heading', "'" + preset.font_heading + "', Georgia, serif");
    }
    if (preset.font_body) {
        const fb = document.getElementById('fontBodySelect');
        if (fb) fb.value = preset.font_body;
        updateLivePreview('--font-body', "'" + preset.font_body + "', system-ui, sans-serif");
    }

    for (const [key, val] of Object.entries(preset)) {
        if (!cssVarMap[key]) continue;
        const picker = document.getElementById('picker_' + key);
        const hex = document.getElementById('hex_' + key);
        if (picker) picker.value = val;
        if (hex) hex.value = val;
        updateLivePreview(cssVarMap[key], val);
    }
}

function getPreviewDoc() {
    const iframe = document.getElementById('previewIframe');
    if (!iframe) return null;
    try { return iframe.contentDocument || iframe.contentWindow.document; } catch (e) { return null; }
}

function updateLivePreview(cssVar, value) {
    const doc = getPreviewDoc();
    if (!doc) return;
    if (doc.documentElement) doc.documentElement.style.setProperty(cssVar, value);
    const site = doc.querySelector('.generated-site');
    if (site) site.style.setProperty(cssVar, value);
}

function updateLiveLayout(layoutName) {
    const doc = getPreviewDoc();
    const site = doc ? doc.querySelector('.generated-site') : null;
    if (site) site.setAttribute('data-layout', layoutName);
}

function scrollIframeToSection(sectionKey) {
    const doc = getPreviewDoc();
    const target = doc ? doc.getElementById(sectionKey) : null;
    if (target) target.scrollIntoView({ behavior: 'smooth' });
}

function updateLiveSectionText(sectionKey, field, val) {
    const doc = getPreviewDoc();
    const sec = doc ? doc.getElementById(sectionKey) : null;
    if (!sec) return;
    if (field === 'headline') {
        const el = sec.querySelector(sectionKey === 'home' ? 'h1' : 'h2');
        if (el) el.textContent = val;
    } else if (field === 'subheadline') {
        const el = sec.querySelector(sectionKey === 'home' ? '.gs-lead' : '.gs-subhead');
        if (el) el.textContent = val;
    } else if (field === 'body') {
        const el = sec.querySelector(sectionKey === 'home' ? '.gs-hero-body' : '.gs-body-copy');
        if (el) el.textContent = val.replace(/<[^>]*>/g, '');
    }
}

// ── Drag-and-Drop Section Reordering (persists to DB & updates preview live) ──
(function initSectionDragAndDrop() {
    const list = document.getElementById('sortableSectionsList');
    if (!list) return;

    let dragged = null;

    list.querySelectorAll('.section-item').forEach(item => {
        item.addEventListener('dragstart', (e) => {
            dragged = item;
            item.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
        });

        item.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (!dragged || dragged === item) return;
            const rect = item.getBoundingClientRect();
            const after = (e.clientY - rect.top) > rect.height / 2;
            list.querySelectorAll('.drag-target').forEach(el => el.classList.remove('drag-target'));
            item.classList.add('drag-target');
            if (after) {
                item.parentNode.insertBefore(dragged, item.nextSibling);
            } else {
                item.parentNode.insertBefore(dragged, item);
            }
        });

        item.addEventListener('dragleave', () => {
            item.classList.remove('drag-target');
        });

        item.addEventListener('dragend', () => {
            if (dragged) dragged.classList.remove('dragging');
            list.querySelectorAll('.drag-target').forEach(el => el.classList.remove('drag-target'));
            dragged = null;
            persistSectionOrder();
        });
    });
})();

function moveSectionOrder(sectionId, delta) {
    const list = document.getElementById('sortableSectionsList');
    if (!list) return;
    const items = Array.from(list.children);
    const idx = items.findIndex(el => Number(el.getAttribute('data-section-id')) === sectionId);
    const targetIdx = idx + delta;
    if (idx < 0 || targetIdx < 0 || targetIdx >= items.length) return;
    if (delta < 0) {
        list.insertBefore(items[idx], items[targetIdx]);
    } else {
        list.insertBefore(items[idx], items[targetIdx].nextSibling);
    }
    persistSectionOrder();
}

function persistSectionOrder() {
    const list = document.getElementById('sortableSectionsList');
    if (!list) return;
    const order = Array.from(list.children).map(el => Number(el.getAttribute('data-section-id'))).filter(Boolean);
    if (!order.length) return;

    fetch('{{ route('editor.sections.reorder', $business) }}', {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ order })
    }).then(res => {
        if (!res.ok) return;
        const badge = document.getElementById('reorderStatusBadge');
        if (badge) {
            badge.style.display = 'inline-flex';
            setTimeout(() => { badge.style.display = 'none'; }, 2200);
        }
        const iframe = document.getElementById('previewIframe');
        if (iframe && iframe.contentWindow) {
            iframe.contentWindow.location.reload();
        }
    }).catch(() => {});
}

function copyPublicUrl() {
    const el = document.getElementById('livePublicUrl');
    const txt = document.getElementById('copyUrlText');
    if (!el || !navigator.clipboard) return;
    navigator.clipboard.writeText(el.textContent.trim()).then(() => {
        if (txt) {
            txt.textContent = 'Copied!';
            setTimeout(() => { txt.textContent = 'Copy URL'; }, 1800);
        }
    });
}

function searchStockImages() {
    const q = (document.getElementById('stockImageQuery')?.value || '').trim();
    const grid = document.getElementById('stockImageResults');
    if (!q || !grid) return;
    grid.innerHTML = '<div style="grid-column:span 2;font-size:0.75rem;color:rgba(255,255,255,0.55);padding:0.4rem;">Searching images…</div>';

    fetch('{{ route('editor.stock_images.search', $business) }}?q=' + encodeURIComponent(q), {
        headers: { 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        const items = data.results || [];
        if (!items.length) {
            grid.innerHTML = '<div style="grid-column:span 2;font-size:0.75rem;color:rgba(255,255,255,0.45);padding:0.4rem;">No images found. Try another keyword.</div>';
            return;
        }
        const targetSec = document.getElementById('stockTargetSection')?.value || 'home';
        grid.innerHTML = '';
        items.slice(0, 6).forEach(item => {
            const card = document.createElement('div');
            card.style.cssText = 'position:relative;border-radius:8px;overflow:hidden;border:1px solid rgba(255,255,255,0.12);background:#0b0f1a;';
            card.innerHTML = `
                <img src="${item.thumbnail || item.url}" alt="" style="width:100%;height:78px;object-fit:cover;">
                <form method="POST" action="{{ route('editor.stock_images.attach', $business) }}" style="margin:0;">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="url" value="${item.url.replace(/"/g, '&quot;')}">
                    <input type="hidden" name="title" value="${(item.title || '').replace(/"/g, '&quot;')}">
                    <input type="hidden" name="section_key" value="${targetSec}">
                    <button type="submit" style="width:100%;border:none;background:rgba(99,102,241,0.9);color:#fff;font-size:0.7rem;font-weight:700;padding:0.32rem;cursor:pointer;">+ Use Image</button>
                </form>
            `;
            grid.appendChild(card);
        });
    })
    .catch(() => {
        grid.innerHTML = '<div style="grid-column:span 2;font-size:0.75rem;color:#fca5a5;padding:0.4rem;">Image search failed. Try again.</div>';
    });
}
</script>
@endsection
