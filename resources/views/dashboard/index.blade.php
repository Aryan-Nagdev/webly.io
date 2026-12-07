@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="page-content">

    {{-- Welcoming AI Builder Hero Banner --}}
    <section class="dash-hero-banner">
        <div>
            <div class="dash-hero-pill">
                <i class="bi bi-stars"></i> Webly.io AI Website Studio
            </div>
            <h1 class="dash-hero-title">Build Your Website in Minutes</h1>
            <p class="dash-hero-desc">
                Share your business name, PDF menus, brochures, photos, or social links. AI verifies real business details and builds a category-specific, responsive website you can customize and publish live with zero coding.
            </p>
            <div style="display: flex; gap: 0.85rem; flex-wrap: wrap; align-items: center;">
                <a class="btn-primary" href="{{ route('businesses.create') }}" style="padding: 0.82rem 1.75rem; font-size: 0.94rem;">
                    <i class="bi bi-plus-circle-fill"></i> Create New Website
                </a>
                <a class="btn-secondary" href="#template-showcase" style="padding: 0.78rem 1.35rem; font-size: 0.88rem;">
                    <i class="bi bi-grid"></i> Browse Templates
                </a>
            </div>
        </div>

        {{-- Interactive Sample Generated Site Ad/Showcase Switcher --}}
        @php
            $showcaseSlides = [
                [
                    'key' => 'saas-dark',
                    'domain' => 'skyroot-space.netlify.app',
                    'badge' => 'Launch Your Website in 5 Min',
                    'title' => 'Nebula Tech Showcase',
                    'tagline' => 'AI reads your PDFs, finds visuals & builds interactive 3D sections automatically.',
                    'icon' => 'bi-rocket-takeoff-fill',
                    'chip' => 'Space & Tech Demo',
                    'gradient' => 'linear-gradient(135deg, #070b19 0%, #312e81 55%, #06b6d4 100%)',
                ],
                [
                    'key' => 'hotel-luxury',
                    'domain' => 'grand-palace-stay.netlify.app',
                    'badge' => 'Zero Coding · Live on Any Device',
                    'title' => 'Grand Heritage Hotels',
                    'tagline' => 'Luxury room galleries, concierge forms & custom champagne-navy design.',
                    'icon' => 'bi-building-fill',
                    'chip' => 'Hospitality Demo',
                    'gradient' => 'linear-gradient(135deg, #0c1b2a 0%, #1c3144 55%, #b47d24 100%)',
                ],
                [
                    'key' => 'restaurant-warm',
                    'domain' => 'saffron-ember.netlify.app',
                    'badge' => 'PDF Menu → Instant Digital Menu',
                    'title' => 'Saffron & Ember Cafe',
                    'tagline' => 'Upload a PDF menu & photos—get searchable dishes, prices & table booking.',
                    'icon' => 'bi-cup-hot-fill',
                    'chip' => 'Dining Demo',
                    'gradient' => 'linear-gradient(135deg, #7f1d1d 0%, #9b1c1c 55%, #d97706 100%)',
                ],
                [
                    'key' => 'creative-portfolio',
                    'domain' => 'studio-prism.netlify.app',
                    'badge' => 'Independent Cloud Hosting',
                    'title' => 'Studio Prism Agency',
                    'tagline' => 'Bold 3D portfolio cards, client inquiries & one-click live publishing.',
                    'icon' => 'bi-stars',
                    'chip' => 'Creator Studio Demo',
                    'gradient' => 'linear-gradient(135deg, #0c0a0f 0%, #6d28d9 55%, #f43f5e 100%)',
                ],
            ];
        @endphp
        <div class="dash-hero-preview" id="dashPreviewSwitcher">
            <div class="browser-bar" style="border-radius: 10px 10px 0 0; margin: -1.15rem -1.15rem 0.9rem; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <div class="browser-dots">
                        <div class="browser-dot"></div>
                        <div class="browser-dot"></div>
                        <div class="browser-dot"></div>
                    </div>
                    <div class="browser-url" id="dashSwitchUrl">{{ $showcaseSlides[0]['domain'] }}</div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.35rem;">
                    <button type="button" class="dash-switch-btn" onclick="switchDashTemplate(-1)" aria-label="Previous showcase">&#10094;</button>
                    <button type="button" class="dash-switch-btn" onclick="switchDashTemplate(1)" aria-label="Next showcase">&#10095;</button>
                </div>
            </div>

            <div class="dash-switch-stage" id="dashSwitchStage" style="background: {{ $showcaseSlides[0]['gradient'] }};">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                    <span class="template-mock-pill" id="dashSwitchCategory">{{ $showcaseSlides[0]['badge'] }}</span>
                    <span style="font-size: 0.68rem; color: rgba(255,255,255,0.85); font-weight: 700;" id="dashSwitchFont">{{ $showcaseSlides[0]['chip'] }}</span>
                </div>
                <div class="dash-switch-visual">
                    <div>
                        <div id="dashSwitchName" style="font-family: var(--font-display); font-size: 1.2rem; font-weight: 700; color: #fff; line-height: 1.15;">{{ $showcaseSlides[0]['title'] }}</div>
                        <div id="dashSwitchDesc" style="font-size: 0.74rem; color: rgba(255,255,255,0.86); margin-top: 0.3rem; line-height: 1.4;">{{ $showcaseSlides[0]['tagline'] }}</div>
                    </div>
                    <div class="dash-switch-mockimg">
                        <i class="bi {{ $showcaseSlides[0]['icon'] }}" id="dashSwitchIcon" style="font-size: 1.5rem;"></i>
                        <span>Sample Site UI</span>
                    </div>
                </div>
                <div class="tpl-mini-cards">
                    <div class="tpl-mini-card"></div>
                    <div class="tpl-mini-card"></div>
                    <div class="tpl-mini-card"></div>
                </div>
                <div class="dash-switch-progress" id="dashSwitchProgress"></div>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-top: 0.85rem;">
                <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;" id="dashSwitchDots">
                    @foreach($showcaseSlides as $sIdx => $sTpl)
                        <button type="button" class="dash-switch-dot {{ $sIdx === 0 ? 'active' : '' }}" onclick="setDashTemplate({{ $sIdx }})" title="{{ $sTpl['title'] }}"></button>
                    @endforeach
                </div>
                <a class="btn-primary" id="dashSwitchCta" href="{{ route('businesses.create', ['template' => $showcaseSlides[0]['key']]) }}" style="font-size: 0.74rem; padding: 0.38rem 0.85rem;">
                    Build Like This <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    {{-- Recently Created Websites --}}
    <div style="margin-bottom: 2.75rem;">
        <div class="dash-section-head">
            <div>
                <h2 class="dash-section-title">Your Recently Created Websites</h2>
                <p class="dash-section-sub">Manage, customize, publish, or remove any business website in your workspace.</p>
            </div>
            @if ($businesses->isNotEmpty())
                <a class="btn-primary" href="{{ route('businesses.create') }}" style="font-size: 0.82rem; padding: 0.55rem 1.1rem;">
                    <i class="bi bi-plus-lg"></i> Create New Website
                </a>
            @endif
        </div>

        @if ($businesses->isNotEmpty())
            @php
                $publishedCount = $businesses->where('status', 'published')->count();
                $generatedCount = $businesses->filter(fn ($b) => $b->sections_count > 0)->count();
            @endphp
            <div class="dash-stats-grid">
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(99,102,241,0.16); color: var(--brand-light);"><i class="bi bi-layers"></i></div>
                    <div>
                        <div class="dash-stat-num">{{ $businesses->count() }}</div>
                        <div class="dash-stat-label">Total Websites</div>
                    </div>
                </div>
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(245,158,11,0.16); color: #fbbf24;"><i class="bi bi-magic"></i></div>
                    <div>
                        <div class="dash-stat-num">{{ $generatedCount }}</div>
                        <div class="dash-stat-label">AI Sites Generated</div>
                    </div>
                </div>
                <div class="dash-stat-card">
                    <div class="dash-stat-icon" style="background: rgba(16,185,129,0.16); color: #34d399;"><i class="bi bi-globe2"></i></div>
                    <div>
                        <div class="dash-stat-num">{{ $publishedCount }}</div>
                        <div class="dash-stat-label">Published Live</div>
                    </div>
                </div>
            </div>

            <div class="biz-grid">
                @foreach ($businesses as $business)
                    @php
                        $icons = ['hotel' => '🏨', 'restaurant' => '🍽️', 'ngo' => '🤝', 'clinic' => '🏥', 'healthcare' => '🏥', 'retail' => '🛍️', 'construction' => '🏗️', 'services' => '💼'];
                        $category = $business->theme['category'] ?? '';
                        $icon = $icons[$category] ?? '🏢';
                        $colors = [
                            'hotel' => 'linear-gradient(135deg, #0f172a, #b45309)',
                            'restaurant' => 'linear-gradient(135deg, #450a0a, #b91c1c)',
                            'ngo' => 'linear-gradient(135deg, #052e16, #047857)',
                            'clinic' => 'linear-gradient(135deg, #083344, #0f766e)',
                            'healthcare' => 'linear-gradient(135deg, #083344, #0f766e)',
                            'retail' => 'linear-gradient(135deg, #18181b, #e11d48)',
                            'construction' => 'linear-gradient(135deg, #1e293b, #c2410c)',
                        ];
                        $bannerColor = $colors[$category] ?? 'linear-gradient(135deg, #1e1b4b, #312e81)';
                    @endphp
                    <div class="biz-card" onclick="window.location='{{ route('businesses.show', $business) }}'">
                        <div class="biz-card-banner" style="background: {{ $bannerColor }};">
                            @if($category)
                                <span class="chip purple" style="margin-left: auto; align-self: flex-start; background: rgba(0,0,0,0.38); color: #fff; border-color: rgba(255,255,255,0.2);">
                                    {{ ucfirst($category) }}
                                </span>
                            @endif
                            <div class="biz-card-icon">{{ $icon }}</div>
                        </div>
                        <div class="biz-card-body">
                            <div class="biz-name">{{ $business->displayName() }}</div>
                            <div class="biz-city">
                                @if($business->city)
                                    <i class="bi bi-geo-alt-fill" style="font-size: 0.65rem;"></i> {{ $business->city }}
                                @else
                                    <span style="opacity:0.5;">No city provided</span>
                                @endif
                            </div>
                            <div class="biz-meta">
                                <span class="status-badge {{ $business->status }}">{{ str_replace('_', ' ', $business->status) }}</span>
                                @if($business->files_count)
                                    <span class="meta-chip"><i class="bi bi-paperclip"></i> {{ $business->files_count }} files</span>
                                @endif
                                @if($business->sections_count)
                                    <span class="meta-chip"><i class="bi bi-layout-text-window"></i> {{ $business->sections_count }} sections</span>
                                @endif
                            </div>
                            <div class="biz-card-actions">
                                <a class="biz-action-btn view" href="{{ route('businesses.show', $business) }}" onclick="event.stopPropagation()">
                                    <i class="bi bi-info-circle"></i> Overview
                                </a>
                                @if ($business->sections_count)
                                    <a class="biz-action-btn edit" href="{{ route('editor.show', $business) }}" onclick="event.stopPropagation()">
                                        <i class="bi bi-pencil"></i> Editor
                                    </a>
                                @endif
                                @if ($business->isPublished())
                                    <a class="biz-action-btn live" href="{{ $business->published_url ?: route('public.sites.show', $business->public_slug) }}" target="_blank" onclick="event.stopPropagation()">
                                        <i class="bi bi-box-arrow-up-right"></i> Live
                                    </a>
                                @endif
                                <button type="button" class="biz-action-btn delete"
                                        title="Delete Website"
                                        onclick="event.stopPropagation(); openDeleteWebsiteModal('{{ addslashes($business->displayName()) }}', '{{ route('businesses.destroy', $business) }}', {{ $business->isPublished() ? 'true' : 'false' }})">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Add new dashed card --}}
                <a class="biz-card" href="{{ route('businesses.create') }}" style="border-style: dashed; border-color: rgba(99,102,241,0.3); text-align: center; display: flex; align-items: center; justify-content: center; min-height: 230px; text-decoration: none;">
                    <div>
                        <div style="width: 44px; height: 44px; border-radius: 50%; background: rgba(99,102,241,0.16); color: var(--brand-light); display: grid; place-items: center; font-size: 1.4rem; margin: 0 auto 0.75rem;">+</div>
                        <div style="font-size: 0.9rem; font-weight: 700; color: rgba(255,255,255,0.7);">Create New Website</div>
                        <div style="font-size: 0.76rem; color: rgba(255,255,255,0.35); margin-top: 0.25rem;">Start from links, PDFs or notes</div>
                    </div>
                </a>
            </div>
        @else
            <div class="panel" style="padding: 2.5rem 2rem; text-align: center; margin-bottom: 1rem;">
                <div style="font-size: 2.5rem; margin-bottom: 0.85rem;">🚀</div>
                <div style="font-family: var(--font-display); font-size: 1.35rem; color: #fff; margin-bottom: 0.5rem;">Ready for your first AI-built website?</div>
                <p style="color: rgba(255,255,255,0.5); font-size: 0.88rem; max-width: 460px; margin: 0 auto 1.35rem;">
                    Add a business name, city, social links, PDF menus, or photos—AI transforms your real details into a tailored multi-section site.
                </p>
                <a class="btn-primary" href="{{ route('businesses.create') }}">
                    <i class="bi bi-magic"></i> Create New Website
                </a>
            </div>
        @endif
    </div>

    {{-- Live Example Websites Users Can Explore --}}
    @if ($exampleSites->isNotEmpty())
        <div style="margin-bottom: 2.75rem;">
            <div class="dash-section-head">
                <div>
                    <h2 class="dash-section-title">Example Websites to Explore</h2>
                    <p class="dash-section-sub">Open real websites built and published with Webly AI to inspect layout, typography, and interactivity.</p>
                </div>
            </div>
            <div class="template-gallery-grid">
                @foreach ($exampleSites as $example)
                    @php
                        $exTheme = $example->snapshot['theme'] ?? ($example->business?->theme ?? []);
                        $exPrimary = $exTheme['gradient_start'] ?? ($exTheme['primary'] ?? '#0f766e');
                        $exSecondary = $exTheme['gradient_end'] ?? ($exTheme['secondary'] ?? '#0f172a');
                        $exAccent = $exTheme['accent'] ?? '#f59e0b';
                        $exCategory = ucfirst($exTheme['category'] ?? 'business');
                        $exName = $example->snapshot['name'] ?? ($example->business?->displayName() ?? 'Live Example');
                        $exCity = $example->snapshot['city'] ?? ($example->business?->city ?? '');
                    @endphp
                    <a class="template-preview-card" href="{{ $example->public_url ?: route('public.sites.show', $example->slug) }}" target="_blank">
                        <div class="template-mockup" style="background: linear-gradient(135deg, {{ $exPrimary }}, {{ $exSecondary }});">
                            <span class="template-mock-pill">{{ $exCategory }} · Live Example</span>
                            <div class="template-mock-lines">
                                <div class="template-mock-bar" style="width: 72%;"></div>
                                <div class="template-mock-bar short"></div>
                            </div>
                        </div>
                        <div class="template-preview-body">
                            <div class="template-preview-title">{{ $exName }}</div>
                            <div class="template-preview-desc">
                                {{ $exCity ? $exCity . ' · ' : '' }}Published live website ready to browse.
                            </div>
                            <div class="template-palette-dots">
                                <span class="template-palette-dot" style="background: {{ $exPrimary }};"></span>
                                <span class="template-palette-dot" style="background: {{ $exSecondary }};"></span>
                                <span class="template-palette-dot" style="background: {{ $exAccent }};"></span>
                                <span style="margin-left: auto; font-size: 0.74rem; color: #34d399; font-weight: 600;">
                                    Explore Live <i class="bi bi-box-arrow-up-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Industry Website Template Previews --}}
    <div id="template-showcase">
        <div class="dash-section-head">
            <div>
                <h2 class="dash-section-title">Website Styles &amp; Industry Templates</h2>
                <p class="dash-section-sub">Each business category receives a bespoke color scheme, font pairing, and section structure—or switch presets anytime in the editor.</p>
            </div>
        </div>

        <div class="template-gallery-grid">
            @foreach(\App\Support\WebsiteTemplates::all() as $tpl)
                <a class="template-preview-card" href="{{ route('businesses.create', ['template' => $tpl['key']]) }}">
                    <div class="template-mockup" style="background: {{ $tpl['preview_gradient'] }};">
                        <span class="template-mock-pill">{{ $tpl['name'] }} · {{ $tpl['category'] }}</span>
                        <div class="template-mock-lines" style="margin-top: 0.35rem;">
                            <div class="template-mock-bar" style="width: 78%;"></div>
                            <div class="template-mock-bar short"></div>
                        </div>
                        <div class="tpl-mini-cards">
                            <div class="tpl-mini-card"></div>
                            <div class="tpl-mini-card"></div>
                            <div class="tpl-mini-card"></div>
                        </div>
                    </div>
                    <div class="template-preview-body">
                        <div class="template-preview-title">{{ $tpl['name'] }} <span style="font-weight: 500; font-size: 0.78rem; color: var(--brand-light);">· {{ $tpl['tagline'] }}</span></div>
                        <div class="template-preview-desc">{{ $tpl['description'] }}</div>
                        <div class="template-palette-dots">
                            <span class="template-palette-dot" style="background: {{ $tpl['theme']['primary'] }};"></span>
                            <span class="template-palette-dot" style="background: {{ $tpl['theme']['accent'] }};"></span>
                            <span class="template-palette-dot" style="background: {{ $tpl['theme']['background'] }};"></span>
                            <span style="margin-left: auto; font-size: 0.72rem; color: var(--brand-light); font-weight: 600;">
                                Use Template <i class="bi bi-arrow-right"></i>
                            </span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
(function initDashSwitcher() {
    const items = @json($showcaseSlides);
    if (!items.length) return;
    const baseCreateUrl = "{{ route('businesses.create') }}";
    let idx = 0;
    let paused = false;

    function restartProgress() {
        const bar = document.getElementById('dashSwitchProgress');
        if (!bar) return;
        bar.style.transition = 'none';
        bar.style.width = '0%';
        void bar.offsetWidth;
        bar.style.transition = 'width 3.7s linear';
        bar.style.width = '100%';
    }

    function render(nextIdx) {
        idx = (nextIdx + items.length) % items.length;
        const slide = items[idx];
        const stage = document.getElementById('dashSwitchStage');
        const urlEl = document.getElementById('dashSwitchUrl');
        const catEl = document.getElementById('dashSwitchCategory');
        const fontEl = document.getElementById('dashSwitchFont');
        const nameEl = document.getElementById('dashSwitchName');
        const descEl = document.getElementById('dashSwitchDesc');
        const iconEl = document.getElementById('dashSwitchIcon');
        const ctaEl = document.getElementById('dashSwitchCta');

        if (stage) {
            stage.style.opacity = '0.78';
            stage.style.transform = 'scale(0.985)';
            setTimeout(() => {
                stage.style.background = slide.gradient;
                if (urlEl) urlEl.textContent = slide.domain;
                if (catEl) catEl.textContent = slide.badge;
                if (fontEl) fontEl.textContent = slide.chip;
                if (nameEl) nameEl.textContent = slide.title;
                if (descEl) descEl.textContent = slide.tagline;
                if (iconEl) iconEl.className = 'bi ' + slide.icon;
                if (ctaEl) ctaEl.href = baseCreateUrl + '?template=' + encodeURIComponent(slide.key);
                stage.style.opacity = '1';
                stage.style.transform = 'scale(1)';
                restartProgress();
            }, 140);
        }

        document.querySelectorAll('#dashSwitchDots .dash-switch-dot').forEach((d, i) => {
            d.classList.toggle('active', i === idx);
        });
    }

    window.switchDashTemplate = function (delta) { render(idx + delta); };
    window.setDashTemplate = function (target) { render(target); };

    const box = document.getElementById('dashPreviewSwitcher');
    if (box) {
        box.addEventListener('mouseenter', () => { paused = true; });
        box.addEventListener('mouseleave', () => { paused = false; });
    }
    restartProgress();
    setInterval(() => { if (!paused) render(idx + 1); }, 3800);
})();
</script>
@endsection
