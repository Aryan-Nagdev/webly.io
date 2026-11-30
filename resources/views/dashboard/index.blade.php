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
                Share your business name, PDF menus, brochures, photos, or social links. Google Gemini verifies real business details and builds a category-specific, responsive website you can customize and publish live with zero coding.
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

        {{-- Animated Studio Preview Card --}}
        <div class="dash-hero-preview">
            <div class="browser-bar" style="border-radius: 10px 10px 0 0; margin: -1.15rem -1.15rem 1rem;">
                <div class="browser-dots">
                    <div class="browser-dot"></div>
                    <div class="browser-dot"></div>
                    <div class="browser-dot"></div>
                </div>
                <div class="browser-url">ai-website-studio / live</div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.55rem;">
                <div class="preview-step done" style="margin-bottom: 0;">
                    <div class="step-num">1</div>
                    <span>Upload PDFs, prices &amp; real business photos</span>
                </div>
                <div class="preview-step done" style="margin-bottom: 0;">
                    <div class="step-num">2</div>
                    <span>AI selects cohesive sections &amp; colors</span>
                </div>
                <div class="preview-step done" style="margin-bottom: 0;">
                    <div class="step-num">3</div>
                    <span>Drag-and-drop edit &amp; publish public URL</span>
                </div>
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
                                    <a class="biz-action-btn live" href="{{ route('public.sites.show', $business->public_slug) }}" target="_blank" onclick="event.stopPropagation()">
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
                    Add a business name, city, social links, PDF menus, or photos—Gemini transforms your real details into a tailored multi-section site.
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
                    <p class="dash-section-sub">Open real websites built and published with Google Gemini to inspect layout, typography, and interactivity.</p>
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
                    <a class="template-preview-card" href="{{ route('public.sites.show', $example->slug) }}" target="_blank">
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
