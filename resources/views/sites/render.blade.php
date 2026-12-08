@php
    $theme = $theme ?? [];
    $mode = $mode ?? 'preview';
    $category = $theme['category'] ?? 'general';
    $layout = $theme['layout'] ?? 'modern-split';
    $photos = ($business->files ?? collect())->where('category', 'photo')->keyBy('id');

    $sections = is_array($sections) ? collect($sections) : ($sections ?? collect());
    $sections = $sections->map(fn ($s) => $s instanceof \App\Models\WebsiteSection ? $s : new \App\Models\WebsiteSection((array) $s));
    $enabled = $sections->where('is_enabled', true)->sortBy('sort_order');
    $home = $enabled->firstWhere('key', 'home');
    $nav = $enabled->filter(fn ($s) => $s->key !== 'home');

    $fontHeading = $theme['font_heading'] ?? 'Fraunces';
    $fontBody = $theme['font_body'] ?? 'Manrope';

    $hasContact = (bool) $enabled->firstWhere('key', 'contact');
    $ctaFallbackHref = $hasContact ? '#contact' : '#' . ($nav->first()?->key ?? 'home');

    $categoryMeta = [
        'hotel' => ['badge' => 'Hospitality & Stays', 'icon' => 'bi-building', 'action' => 'Explore Rooms'],
        'restaurant' => ['badge' => 'Dining & Cuisine', 'icon' => 'bi-cup-hot', 'action' => 'Explore Menu'],
        'ngo' => ['badge' => 'Community Impact', 'icon' => 'bi-heart', 'action' => 'Our Initiatives'],
        'healthcare' => ['badge' => 'Patient Care', 'icon' => 'bi-heart-pulse', 'action' => 'Medical Services'],
        'clinic' => ['badge' => 'Patient Care', 'icon' => 'bi-heart-pulse', 'action' => 'Medical Services'],
        'retail' => ['badge' => 'Curated Collection', 'icon' => 'bi-bag', 'action' => 'Browse Collection'],
        'construction' => ['badge' => 'Engineering & Build', 'icon' => 'bi-bricks', 'action' => 'View Projects'],
        'services' => ['badge' => 'Professional Services', 'icon' => 'bi-briefcase', 'action' => 'Our Services'],
        'general' => ['badge' => 'Featured Showcase', 'icon' => 'bi-stars', 'action' => 'Learn More'],
    ];
    $catInfo = $categoryMeta[$category] ?? $categoryMeta['general'];

    $mapItemIcon = function (string $text): string {
        $t = strtolower($text);
        if (str_contains($t, 'pool') || str_contains($t, 'water') || str_contains($t, 'swim')) return 'bi-water';
        if (str_contains($t, 'spa') || str_contains($t, 'wellness') || str_contains($t, 'massage')) return 'bi-flower1';
        if (str_contains($t, 'wifi') || str_contains($t, 'internet') || str_contains($t, 'network')) return 'bi-wifi';
        if (str_contains($t, 'food') || str_contains($t, 'dining') || str_contains($t, 'restaurant') || str_contains($t, 'chef')) return 'bi-cup-hot';
        if (str_contains($t, 'park') || str_contains($t, 'valet') || str_contains($t, 'car')) return 'bi-car-front';
        if (str_contains($t, 'gym') || str_contains($t, 'fit')) return 'bi-activity';
        if (str_contains($t, 'award') || str_contains($t, 'cert') || str_contains($t, 'iso')) return 'bi-award';
        if (str_contains($t, 'team') || str_contains($t, 'staff') || str_contains($t, 'community') || str_contains($t, 'volunteer')) return 'bi-people';
        if (str_contains($t, 'time') || str_contains($t, 'hour') || str_contains($t, '24/7')) return 'bi-clock';
        if (str_contains($t, 'health') || str_contains($t, 'care') || str_contains($t, 'medical')) return 'bi-heart-pulse';
        if (str_contains($t, 'build') || str_contains($t, 'design') || str_contains($t, 'construct')) return 'bi-building-gear';
        if (str_contains($t, 'edu') || str_contains($t, 'school') || str_contains($t, 'learn')) return 'bi-book';
        return 'bi-shield-check';
    };

    $offeringsCount = $enabled->sum(fn ($s) => is_array($s->content('items')) ? count($s->content('items')) : 0);
    $verifiedHours = $business->collected_information['verified_facts']['hours']
        ?? ($enabled->firstWhere('key', 'location')?->content('hours') ?: $enabled->firstWhere('key', 'contact')?->content('hours'));
    $verifiedAddress = $business->collected_information['verified_facts']['address']
        ?? ($enabled->firstWhere('key', 'location')?->content('address') ?: $enabled->firstWhere('key', 'contact')?->content('address'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $business->displayName() }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Cormorant+Garamond:wght@600;700&family=DM+Sans:wght@400;500;700&family=Fraunces:opsz,wght@9..144,600;700&family=Inter:wght@400;500;600;700&family=Manrope:wght@400;600;700;800&family=Outfit:wght@500;600;700&family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
    <style>
        .generated-site {
            --primary: {{ $theme['primary'] ?? '#0f766e' }};
            --secondary: {{ $theme['secondary'] ?? '#0f172a' }};
            --accent: {{ $theme['accent'] ?? '#f59e0b' }};
            --background: {{ $theme['background'] ?? '#f8fafc' }};
            --text: {{ $theme['text'] ?? '#1e293b' }};
            --heading-color: {{ $theme['heading_color'] ?? ($theme['secondary'] ?? '#0f172a') }};
            --button-bg: {{ $theme['button_bg'] ?? ($theme['primary'] ?? '#0f766e') }};
            --button-text: {{ $theme['button_text'] ?? '#ffffff' }};
            --section-bg: {{ $theme['section_bg'] ?? '#ffffff' }};
            --gradient-start: {{ $theme['gradient_start'] ?? ($theme['primary'] ?? '#0f766e') }};
            --gradient-end: {{ $theme['gradient_end'] ?? ($theme['secondary'] ?? '#0f172a') }};
            --font-heading: '{{ $fontHeading }}', Georgia, serif;
            --font-body: '{{ $fontBody }}', system-ui, sans-serif;
        }
    </style>
</head>
<body class="generated-site" data-category="{{ $category }}" data-layout="{{ $layout }}">

<div class="gs-scroll-progress" id="gsScrollProgress"></div>

{{-- Navigation --}}
<header class="gs-nav" id="gsNav">
    <a class="gs-nav-brand" href="#home">
        <span class="gs-nav-brand-dot"></span>
        <span>{{ $business->displayName() }}</span>
    </a>
    <button class="gs-nav-toggle" id="gsNavToggle" type="button" aria-label="Toggle navigation" onclick="document.getElementById('gsNavMenu').classList.toggle('open');">
        <i class="bi bi-list"></i>
    </button>
    <nav id="gsNavMenu">
        @if ($home)
            <a href="#home" data-spy="home" onclick="closeMobileNav()">Home</a>
        @endif
        @foreach ($nav as $section)
            @if ($section->key !== 'contact')
                <a href="#{{ $section->key }}" data-spy="{{ $section->key }}" onclick="closeMobileNav()">
                    {{ $section->title ?: ucfirst(str_replace('_', ' ', $section->key)) }}
                </a>
            @endif
        @endforeach
        @if ($hasContact)
            <a href="#contact" class="gs-nav-cta" onclick="closeMobileNav()">
                <i class="bi bi-chat-dots"></i> Contact Us
            </a>
        @endif
    </nav>
</header>

{{-- Hero Section --}}
@if ($home)
    @php
        $heroSliderImages = collect($home->content('image_ids', []))
            ->map(fn ($id) => $photos->get($id))
            ->filter(fn ($p) => $p && filled(business_image_url($p, $mode)))
            ->unique('id')
            ->take(6)
            ->values();
        $spotlightItems = collect();
        foreach ($enabled->whereIn('key', ['services', 'products', 'projects', 'rooms']) as $sec) {
            $secImgs = collect($sec->content('image_ids', []))
                ->map(fn ($id) => $photos->get($id))
                ->filter(fn ($p) => $p && filled(business_image_url($p, $mode)))
                ->values();
            foreach ($sec->content('items', []) as $itIdx => $it) {
                if (!empty($it['title'])) {
                    $spotlightItems->push([
                        'section' => $sec->key,
                        'section_title' => $sec->title ?: ucfirst($sec->key),
                        'title' => $it['title'],
                        'description' => $it['description'] ?? '',
                        'price' => $it['price'] ?? '',
                        'photo' => $secImgs->get($itIdx),
                    ]);
                }
            }
        }
        $secondaryTarget = $enabled->firstWhere('key', 'rooms')
            ?? $enabled->firstWhere('key', 'products')
            ?? $enabled->firstWhere('key', 'projects')
            ?? $enabled->firstWhere('key', 'services')
            ?? $enabled->firstWhere('key', 'about');
    @endphp
    <section class="gs-hero" id="home">
        <div class="gs-hero-orb gs-hero-orb-1"></div>
        <div class="gs-hero-orb gs-hero-orb-2"></div>

        <div class="gs-hero-content">
            <div class="gs-hero-badges">
                @if ($business->city)
                    <span class="gs-hero-eyebrow"><i class="bi bi-geo-alt-fill"></i> {{ $business->city }}</span>
                @endif
                <span class="gs-hero-eyebrow accent"><i class="bi {{ $catInfo['icon'] }}"></i> {{ $catInfo['badge'] }}</span>
            </div>

            <h1>{{ $home->content('headline') ?: $business->displayName() }}</h1>

            @if ($home->content('subheadline'))
                <p class="gs-lead">{{ $home->content('subheadline') }}</p>
            @endif

            @if ($home->content('body'))
                <div class="gs-hero-body">{!! $home->content('body') !!}</div>
            @endif

            <div class="gs-hero-actions">
                @if ($home->content('cta_text'))
                    <a class="gs-cta" href="{{ $ctaFallbackHref }}">
                        <span>{{ $home->content('cta_text') }}</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                @endif
                @if ($secondaryTarget)
                    <a class="gs-cta-outline" href="#{{ $secondaryTarget->key }}">
                        <i class="bi {{ $catInfo['icon'] }}"></i>
                        <span>{{ $secondaryTarget->title ?: $catInfo['action'] }}</span>
                    </a>
                @endif
            </div>

            @if ($offeringsCount > 0 || $photos->isNotEmpty() || $business->city)
                <div class="gs-hero-stats">
                    @if ($offeringsCount > 0)
                        <div>
                            <div class="gs-hero-stat-number">{{ $offeringsCount }}+</div>
                            <div class="gs-hero-stat-label">Curated Offerings</div>
                        </div>
                    @endif
                    @if ($photos->isNotEmpty())
                        <div>
                            <div class="gs-hero-stat-number">{{ $photos->count() }}</div>
                            <div class="gs-hero-stat-label">Verified Visuals</div>
                        </div>
                    @endif
                    @if ($enabled->count() > 1)
                        <div>
                            <div class="gs-hero-stat-number">{{ $enabled->count() }}</div>
                            <div class="gs-hero-stat-label">Tailored Sections</div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="gs-hero-visual">
            @if ($heroSliderImages->isNotEmpty())
                <div class="gs-hero-image-wrap" id="gsHeroSwitcher">
                    <div class="gs-hero-slider">
                        @foreach ($heroSliderImages as $hIdx => $hPhoto)
                            @php
                                $slideSpot = $spotlightItems->get($hIdx);
                                $slideTitle = $hIdx === 0
                                    ? $business->displayName()
                                    : ($slideSpot['title'] ?? ($hPhoto->safeCaption($business->displayName())));
                                $slideSub = $hIdx === 0
                                    ? ($business->city ?: $catInfo['badge'])
                                    : ($slideSpot ? trim(($slideSpot['price'] ? $slideSpot['price'] . ' · ' : '') . $slideSpot['section_title']) : $catInfo['badge']);
                            @endphp
                            <div class="gs-hero-slide {{ $hIdx === 0 ? 'active' : '' }}" data-hero-slide="{{ $hIdx }}" data-slide-title="{{ $slideTitle }}" data-slide-sub="{{ $slideSub }}">
                                <img src="{{ business_image_url($hPhoto, $mode) }}" alt="{{ $slideTitle }}" onerror="handleBrokenSiteImage(this)">
                            </div>
                        @endforeach
                        @if ($heroSliderImages->count() > 1)
                            <div class="gs-hero-slide-progress" id="gsHeroProgress"></div>
                        @endif
                    </div>
                    @if ($heroSliderImages->count() > 1)
                        <div class="gs-hero-switcher-controls">
                            <button type="button" class="gs-hero-switcher-btn" onclick="switchHeroSlide(-1)" aria-label="Previous visual">&#10094;</button>
                            <div class="gs-hero-switcher-dots" id="gsHeroDots">
                                @foreach ($heroSliderImages as $hIdx => $hPhoto)
                                    <button type="button" class="gs-hero-switcher-dot {{ $hIdx === 0 ? 'active' : '' }}" onclick="setHeroSlide({{ $hIdx }})" aria-label="Visual {{ $hIdx + 1 }}"></button>
                                @endforeach
                            </div>
                            <button type="button" class="gs-hero-switcher-btn" onclick="switchHeroSlide(1)" aria-label="Next visual">&#10095;</button>
                        </div>
                    @endif
                    <div class="gs-hero-float-card">
                        <div class="gs-hero-float-icon"><i class="bi {{ $catInfo['icon'] }}"></i></div>
                        <div>
                            <div class="gs-hero-float-title" id="gsHeroFloatTitle">{{ $business->displayName() }}</div>
                            <div class="gs-hero-float-sub" id="gsHeroFloatSub">{{ $business->city ?: $catInfo['badge'] }}</div>
                        </div>
                    </div>
                </div>
            @else
                <div class="gs-hero-illustration">
                    <div style="display: flex; align-items: center; gap: 0.9rem;">
                        <div class="gs-hero-float-icon" style="width: 52px; height: 52px; font-size: 1.4rem;">
                            <i class="bi {{ $catInfo['icon'] }}"></i>
                        </div>
                        <div>
                            <div style="font-size: 1.15rem; font-weight: 700;">{{ $business->displayName() }}</div>
                            <div style="font-size: 0.85rem; opacity: 0.78;">{{ $catInfo['badge'] }}</div>
                        </div>
                    </div>
                    <div class="gs-hero-illustration-grid">
                        <div class="gs-hero-mini-tile">
                            <div class="gs-hero-mini-label">Location</div>
                            <div class="gs-hero-mini-val">{{ $business->city ?: 'Verified Profile' }}</div>
                        </div>
                        <div class="gs-hero-mini-tile">
                            <div class="gs-hero-mini-label">Sections</div>
                            <div class="gs-hero-mini-val">{{ $enabled->count() }} Ready</div>
                        </div>
                        @if ($verifiedHours)
                            <div class="gs-hero-mini-tile" style="grid-column: span 2;">
                                <div class="gs-hero-mini-label">Hours</div>
                                <div class="gs-hero-mini-val">{{ $verifiedHours }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Category Visual Highlights Bar --}}
    @if ($verifiedAddress || $verifiedHours || $offeringsCount > 0 || $business->city)
        <div class="gs-visual-dashboard">
            <div class="gs-vd-shell">
                @if ($business->city)
                    <div class="gs-vd-item">
                        <div class="gs-vd-icon"><i class="bi bi-geo-alt"></i></div>
                        <div>
                            <div class="gs-vd-value">{{ $business->city }}</div>
                            <div class="gs-vd-label">Location</div>
                        </div>
                    </div>
                @endif
                @if ($offeringsCount > 0)
                    <div class="gs-vd-item">
                        <div class="gs-vd-icon"><i class="bi {{ $catInfo['icon'] }}"></i></div>
                        <div>
                            <div class="gs-vd-value">{{ $offeringsCount }} Highlights</div>
                            <div class="gs-vd-label">{{ $catInfo['badge'] }}</div>
                        </div>
                    </div>
                @endif
                @if ($verifiedHours)
                    <div class="gs-vd-item">
                        <div class="gs-vd-icon"><i class="bi bi-clock"></i></div>
                        <div>
                            <div class="gs-vd-value">{{ \Illuminate\Support\Str::limit($verifiedHours, 28) }}</div>
                            <div class="gs-vd-label">Hours of Operation</div>
                        </div>
                    </div>
                @endif
                @if ($verifiedAddress)
                    <div class="gs-vd-item">
                        <div class="gs-vd-icon"><i class="bi bi-pin-map"></i></div>
                        <div>
                            <div class="gs-vd-value">{{ \Illuminate\Support\Str::limit($verifiedAddress, 30) }}</div>
                            <div class="gs-vd-label">Verified Address</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Flipkart-Style Auto-Switching Spotlight Showcase Banner --}}
    @if ($spotlightItems->count() >= 2)
        <section class="gs-spotlight-section gs-reveal">
            <div class="gs-spotlight-banner" id="gsSpotlightBanner">
                @foreach ($spotlightItems->take(5) as $spIdx => $sp)
                    @php
                        $spPhoto = $sp['photo'] ?? null;
                        $spImgUrl = $spPhoto ? business_image_url($spPhoto, $mode) : null;
                        $spIcon = $mapItemIcon(($sp['title'] ?? '') . ' ' . ($sp['description'] ?? ''));
                    @endphp
                    <div class="gs-spotlight-slide {{ $spIdx === 0 ? 'active' : '' }}" data-spotlight-slide="{{ $spIdx }}">
                        <div class="gs-spotlight-copy">
                            <span class="gs-spotlight-pill">
                                <i class="bi bi-lightning-charge-fill"></i> Featured {{ $sp['section_title'] }}
                            </span>
                            <h3>{{ $sp['title'] }}</h3>
                            @if (!empty($sp['description']))
                                <p>{{ \Illuminate\Support\Str::limit($sp['description'], 160) }}</p>
                            @endif
                            <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; margin-top: 1.1rem;">
                                @if (!empty($sp['price']))
                                    <span class="gs-spotlight-price">{{ $sp['price'] }}</span>
                                @endif
                                <a class="gs-cta" href="#{{ $sp['section'] }}" style="padding: 0.68rem 1.35rem; font-size: 0.88rem;">
                                    <span>Explore {{ $sp['section_title'] }}</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                        @if ($spImgUrl)
                            <div class="gs-spotlight-media" data-img-wrap>
                                <img src="{{ $spImgUrl }}" alt="{{ $sp['title'] }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                            </div>
                        @else
                            <div class="gs-spotlight-media gs-spotlight-media-icon">
                                <div class="gs-spotlight-icon-orb"><i class="bi {{ $spIcon }}"></i></div>
                                <div class="gs-spotlight-icon-label">{{ $sp['section_title'] }}</div>
                            </div>
                        @endif
                    </div>
                @endforeach

                <div class="gs-spotlight-nav">
                    <button type="button" class="gs-spotlight-arrow" onclick="switchSpotlight(-1)" aria-label="Previous highlight">&#10094;</button>
                    <div class="gs-spotlight-dots" id="gsSpotlightDots">
                        @foreach ($spotlightItems->take(5) as $spIdx => $sp)
                            <button type="button" class="gs-spotlight-dot {{ $spIdx === 0 ? 'active' : '' }}" onclick="setSpotlight({{ $spIdx }})" aria-label="Highlight {{ $spIdx + 1 }}"></button>
                        @endforeach
                    </div>
                    <button type="button" class="gs-spotlight-arrow" onclick="switchSpotlight(1)" aria-label="Next highlight">&#10095;</button>
                </div>
            </div>
        </section>
    @endif
@endif

{{-- Content Sections --}}
@foreach ($enabled->where('key', '!=', 'home') as $section)
    @php
        $baseKey = preg_replace('/-\d+$/', '', $section->key);
        $secTitle = $section->content('headline') ?: ($section->title ?: ucfirst(str_replace('_', ' ', $baseKey)));
        $secImages = collect($section->content('image_ids', []))
            ->map(fn ($id) => $photos->get($id))
            ->filter(fn ($p) => $p && filled(business_image_url($p, $mode)))
            ->unique('id')
            ->values();
        $items = $section->content('items', []);
    @endphp

    <section class="gs-section gs-reveal" id="{{ $section->key }}">
        <div class="gs-section-inner">

            @if ($baseKey === 'about')
                @php
                    $aboutImg = $secImages->first();
                    $aboutImgUrl = $aboutImg ? business_image_url($aboutImg, $mode) : null;
                @endphp
                <div class="gs-about-layout">
                    <div>
                        <div class="gs-section-header" style="margin-bottom: 1.5rem;">
                            <span class="gs-section-eyebrow">Our Story</span>
                            <h2>{{ $secTitle }}</h2>
                            @if ($section->content('subheadline'))
                                <p class="gs-subhead">{{ $section->content('subheadline') }}</p>
                            @endif
                        </div>
                        @if ($section->content('body'))
                            <div class="gs-body-copy">{!! $section->content('body') !!}</div>
                        @endif
                        @if ($hasContact)
                            <a class="gs-cta" href="#contact">
                                <span>Connect With Us</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        @endif
                    </div>

                    <div class="gs-about-image-stack">
                        @if ($aboutImgUrl)
                            <div class="gs-about-image-main" data-img-wrap>
                                <img src="{{ $aboutImgUrl }}" alt="{{ $aboutImg->original_name }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                            </div>
                            <div class="gs-about-badge">
                                <div class="gs-about-badge-icon"><i class="bi {{ $catInfo['icon'] }}"></i></div>
                                <div>
                                    <div class="gs-about-badge-text">{{ $business->displayName() }}</div>
                                    <div class="gs-about-badge-sub">{{ $business->city ?: $catInfo['badge'] }}</div>
                                </div>
                            </div>
                        @else
                            <div class="gs-about-visual-card gs-3d-card">
                                <span class="gs-section-eyebrow" style="margin-bottom: 1rem;">Profile Snapshot</span>
                                <h3 style="font-family: var(--font-heading); font-size: 1.4rem; margin-bottom: 0.75rem; color: var(--heading-color);">
                                    {{ $business->displayName() }}
                                </h3>
                                @if ($business->city)
                                    <p class="gs-card-desc" style="margin-bottom: 1rem;">
                                        <i class="bi bi-geo-alt-fill" style="color: var(--primary);"></i> {{ $business->city }}
                                    </p>
                                @endif
                                @if (!empty($business->collected_information['ai_summary']))
                                    <p class="gs-card-desc">{{ $business->collected_information['ai_summary'] }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="gs-section-header">
                    <span class="gs-section-eyebrow">{{ ucfirst(str_replace('_', ' ', $section->key)) }}</span>
                    <h2>{{ $secTitle }}</h2>
                    @if ($section->content('subheadline'))
                        <p class="gs-subhead">{{ $section->content('subheadline') }}</p>
                    @endif
                </div>

                @if ($section->content('body'))
                    <div class="gs-body-copy">{!! $section->content('body') !!}</div>
                @endif
            @endif

            {{-- Rooms & Suites (Hotels / Resorts) --}}
            @if ($baseKey === 'rooms' && !empty($items))
                <div class="gs-grid">
                    @foreach ($items as $idx => $item)
                        @continue(empty($item['title']) && empty($item['description']))
                        @php
                            $roomImg = $secImages->get($idx);
                            $roomImgUrl = $roomImg ? business_image_url($roomImg, $mode) : null;
                            $amenityList = array_filter(array_map('trim', explode(',', $item['description'] ?? '')));
                        @endphp
                        <article class="gs-card gs-room-card gs-3d-card">
                            @if ($roomImgUrl)
                                <div class="gs-room-card-image" data-img-wrap>
                                    <img src="{{ $roomImgUrl }}" alt="{{ $item['title'] ?? 'Room' }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                                    @if (!empty($item['price']))
                                        <span class="gs-room-card-badge">{{ $item['price'] }}</span>
                                    @endif
                                </div>
                            @endif
                            <div class="gs-room-card-body">
                                <div class="gs-card-header">
                                    <h3>{{ $item['title'] ?? '' }}</h3>
                                    @if (!$roomImg && !empty($item['price']))
                                        <span class="gs-price-badge">{{ $item['price'] }}</span>
                                    @endif
                                </div>
                                @if (!empty($item['description']))
                                    <p class="gs-card-desc">{{ $item['description'] }}</p>
                                @endif
                                @if (count($amenityList) > 1)
                                    <div class="gs-room-amenities">
                                        @foreach (array_slice($amenityList, 0, 4) as $tag)
                                            <span class="gs-room-amenity">{{ \Illuminate\Support\Str::limit($tag, 26) }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($hasContact)
                                    <div class="gs-card-footer">
                                        <button type="button" class="gs-cta" style="width: 100%; padding: 0.65rem 1.25rem; font-size: 0.88rem;"
                                                onclick="selectInquiryTopic('{{ addslashes($item['title'] ?? 'Room Reservation') }}')">
                                            <i class="bi bi-calendar-check"></i> Reserve / Inquire
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

            {{-- Facilities & Amenities --}}
            @elseif ($baseKey === 'facilities' && !empty($items))
                <div class="gs-grid">
                    @foreach ($items as $item)
                        @continue(empty($item['title']) && empty($item['description']))
                        @php $icon = $mapItemIcon(($item['title'] ?? '') . ' ' . ($item['description'] ?? '')); @endphp
                        <article class="gs-feature-card gs-3d-card">
                            <div class="gs-feature-icon"><i class="bi {{ $icon }}" style="font-size: 1.5rem;"></i></div>
                            <h3>{{ $item['title'] ?? '' }}</h3>
                            <p>{{ $item['description'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>

            {{-- Projects & Initiatives (NGO / Construction) --}}
            @elseif ($baseKey === 'projects' && !empty($items))
                <div class="gs-grid">
                    @foreach ($items as $idx => $item)
                        @continue(empty($item['title']) && empty($item['description']))
                        @php
                            $projImg = $secImages->get($idx);
                            $projImgUrl = $projImg ? business_image_url($projImg, $mode) : null;
                        @endphp
                        <article class="gs-project-card gs-3d-card">
                            @if ($projImgUrl)
                                <div class="gs-project-image" data-img-wrap>
                                    <img src="{{ $projImgUrl }}" alt="{{ $item['title'] ?? 'Project' }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                                </div>
                            @endif
                            <div class="gs-project-body">
                                @if (!empty($item['price']))
                                    <span class="gs-project-tag">{{ $item['price'] }}</span>
                                @endif
                                <h3 style="font-family: var(--font-heading); font-size: 1.2rem; color: var(--heading-color); margin-bottom: 0.5rem;">{{ $item['title'] ?? '' }}</h3>
                                @if (!empty($item['description']))
                                    <p class="gs-card-desc">{{ $item['description'] }}</p>
                                @endif
                                @if ($hasContact)
                                    <div class="gs-card-footer">
                                        <button type="button" class="gs-card-action" onclick="selectInquiryTopic('{{ addslashes($item['title'] ?? 'Project') }}')">
                                            <span>Learn More / Inquire</span> <i class="bi bi-arrow-right"></i>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

            {{-- Menu / Products Section with Live Search --}}
            @elseif ($baseKey === 'products' && !empty($items))
                @if (count($items) >= 4)
                    <div class="gs-menu-search-bar">
                        <input type="search" class="gs-filter-input" placeholder="Search items…" oninput="filterMenuItems('{{ $section->id }}', this.value)">
                        <span style="font-size: 0.85rem; opacity: 0.65;">Showing {{ count($items) }} items</span>
                    </div>
                @endif
                <div class="gs-grid" id="menuGrid-{{ $section->id }}">
                    @foreach ($items as $idx => $item)
                        @continue(empty($item['title']) && empty($item['description']))
                        @php
                            $menuImg = $secImages->get($idx);
                            $menuImgUrl = $menuImg ? business_image_url($menuImg, $mode) : null;
                        @endphp
                        <article class="gs-menu-card gs-3d-card" data-search="{{ strtolower(($item['title'] ?? '') . ' ' . ($item['description'] ?? '')) }}">
                            @if ($menuImgUrl)
                                <div class="gs-card-thumb" data-img-wrap>
                                    <img src="{{ $menuImgUrl }}" alt="{{ $item['title'] ?? 'Item' }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                                </div>
                            @endif
                            <div>
                                <div class="gs-card-header">
                                    <h3 style="font-family: var(--font-heading); font-size: 1.15rem; color: var(--heading-color); margin: 0;">{{ $item['title'] ?? '' }}</h3>
                                    @if (!empty($item['price']))
                                        <span class="gs-price-badge">{{ $item['price'] }}</span>
                                    @endif
                                </div>
                                @if (!empty($item['description']))
                                    <p class="gs-card-desc">{{ $item['description'] }}</p>
                                @endif
                            </div>
                            @if ($hasContact)
                                <div style="padding-top: 0.5rem;">
                                    <button type="button" class="gs-card-action" onclick="selectInquiryTopic('{{ addslashes($item['title'] ?? 'Menu Item') }}')">
                                        <i class="bi bi-bag-check"></i> Inquire
                                    </button>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

            {{-- Why Choose Us --}}
            @elseif ($baseKey === 'why_choose_us' && !empty($items))
                <div class="gs-why-grid">
                    @foreach ($items as $item)
                        @continue(empty($item['title']) && empty($item['description']))
                        @php $icon = $mapItemIcon(($item['title'] ?? '') . ' ' . ($item['description'] ?? '')); @endphp
                        <div class="gs-why-item gs-3d-card">
                            <div class="gs-why-check"><i class="bi {{ $icon }}" style="font-size: 1.15rem;"></i></div>
                            <div>
                                <div class="gs-why-title">{{ $item['title'] ?? '' }}</div>
                                <div class="gs-why-desc">{{ $item['description'] ?? '' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

            {{-- Testimonials --}}
            @elseif ($baseKey === 'testimonials' && !empty($items))
                <div class="gs-grid">
                    @foreach ($items as $item)
                        @continue(empty($item['title']) && empty($item['description']))
                        @php
                            $authorName = trim($item['title'] ?? 'Verified Guest');
                            $initial = strtoupper(substr($authorName, 0, 1)) ?: '★';
                        @endphp
                        <article class="gs-testimonial-card gs-3d-card">
                            <div class="gs-stars">
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                            </div>
                            <div class="gs-testimonial-quote">“</div>
                            <p class="gs-testimonial-text">{{ $item['description'] ?? '' }}</p>
                            <div class="gs-testimonial-author">
                                <div class="gs-testimonial-avatar">{{ $initial }}</div>
                                <div>
                                    <div class="gs-testimonial-name">{{ $authorName }}</div>
                                    <div class="gs-testimonial-role">Verified Review</div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

            {{-- FAQs Expandable Accordion --}}
            @elseif ($baseKey === 'faqs' && !empty($items))
                <div class="gs-accordion">
                    @foreach ($items as $idx => $item)
                        @continue(empty($item['title']))
                        <div class="gs-accordion-item {{ $idx === 0 ? 'active' : '' }}" id="faq-{{ $section->id }}-{{ $idx }}">
                            <button class="gs-accordion-trigger" type="button" onclick="toggleFaq('faq-{{ $section->id }}-{{ $idx }}')">
                                <span>{{ $item['title'] }}</span>
                                <span class="gs-accordion-icon">+</span>
                            </button>
                            <div class="gs-accordion-body">
                                <p>{{ $item['description'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

            {{-- Services / Other Generic Item Grids --}}
            @elseif (!empty($items))
                <div class="gs-grid">
                    @foreach ($items as $idx => $item)
                        @continue(empty($item['title']) && empty($item['description']))
                        @php
                            $icon = $mapItemIcon(($item['title'] ?? '') . ' ' . ($item['description'] ?? ''));
                            $srvImg = $secImages->get($idx);
                            $srvImgUrl = $srvImg ? business_image_url($srvImg, $mode) : null;
                        @endphp
                        <article class="gs-card gs-3d-card">
                            @if ($srvImgUrl)
                                <div class="gs-card-thumb" data-img-wrap style="margin: -1.75rem -1.75rem 1.25rem; border-radius: 0;">
                                    <img src="{{ $srvImgUrl }}" alt="{{ $item['title'] ?? 'Service' }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                                </div>
                            @endif
                            <div class="gs-card-header">
                                <div style="display: flex; align-items: center; gap: 0.65rem;">
                                    <span class="gs-why-check" style="width: 36px; height: 36px;"><i class="bi {{ $icon }}"></i></span>
                                    <h3>{{ $item['title'] ?? '' }}</h3>
                                </div>
                                @if (!empty($item['price']))
                                    <span class="gs-price-badge">{{ $item['price'] }}</span>
                                @endif
                            </div>
                            @if (!empty($item['description']))
                                <p class="gs-card-desc">{{ $item['description'] }}</p>
                            @endif
                            @if ($hasContact)
                                <div class="gs-card-footer">
                                    <button type="button" class="gs-card-action" onclick="selectInquiryTopic('{{ addslashes($item['title'] ?? 'Service') }}')">
                                        <i class="bi bi-arrow-up-right"></i> Inquire
                                    </button>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif

            {{-- Gallery Carousel + Lightbox Grid --}}
            @if ($secImages->isNotEmpty() && !in_array($baseKey, ['about', 'rooms', 'projects', 'products', 'services'], true))
                @if ($secImages->count() >= 2)
                    <div class="gs-carousel-wrap" data-carousel="{{ $section->id }}" id="carousel-{{ $section->id }}">
                        <div class="gs-carousel-track-container">
                            <div class="gs-carousel-track" id="track-{{ $section->id }}">
                                @foreach ($secImages as $photo)
                                    @php $imgUrl = business_image_url($photo, $mode); @endphp
                                    <div class="gs-carousel-slide" data-img-wrap onclick="openLightbox('{{ $imgUrl }}', '{{ addslashes($photo->original_name) }}')">
                                        <img src="{{ $imgUrl }}" alt="{{ $photo->original_name }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                                        <div class="gs-carousel-slide-caption">
                                            <span>{{ $photo->original_name }}</span>
                                            <span style="font-size: 0.78rem; opacity: 0.85;"><i class="bi bi-arrows-fullscreen"></i> Click to enlarge</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <button class="gs-carousel-btn prev" type="button" onclick="slideCarousel('{{ $section->id }}', -1)" aria-label="Previous image">&#10094;</button>
                        <button class="gs-carousel-btn next" type="button" onclick="slideCarousel('{{ $section->id }}', 1)" aria-label="Next image">&#10095;</button>
                    </div>
                    <div class="gs-carousel-dots" id="dots-{{ $section->id }}">
                        @foreach ($secImages as $idx => $photo)
                            <button class="gs-carousel-dot {{ $idx === 0 ? 'active' : '' }}" type="button" onclick="setCarouselSlide('{{ $section->id }}', {{ $idx }})" aria-label="Slide {{ $idx + 1 }}"></button>
                        @endforeach
                    </div>
                    <div class="gs-gallery-grid">
                        @foreach ($secImages as $idx => $photo)
                            @php $imgUrl = business_image_url($photo, $mode); @endphp
                            <div class="gs-gallery-item" data-img-wrap onclick="setCarouselSlide('{{ $section->id }}', {{ $idx }}); openLightbox('{{ $imgUrl }}', '{{ addslashes($photo->original_name) }}')">
                                <img src="{{ $imgUrl }}" alt="{{ $photo->original_name }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                                <div class="gs-gallery-item-overlay">
                                    <span class="gs-gallery-caption">{{ $photo->original_name }}</span>
                                    <i class="bi bi-zoom-in" style="color: #fff;"></i>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="gs-gallery-grid">
                        @foreach ($secImages as $photo)
                            @php $imgUrl = business_image_url($photo, $mode); @endphp
                            <div class="gs-gallery-item" data-img-wrap onclick="openLightbox('{{ $imgUrl }}', '{{ addslashes($photo->original_name) }}')">
                                <img src="{{ $imgUrl }}" alt="{{ $photo->original_name }}" loading="lazy" onerror="handleBrokenSiteImage(this)">
                                <div class="gs-gallery-item-overlay">
                                    <span class="gs-gallery-caption">{{ $photo->original_name }}</span>
                                    <i class="bi bi-zoom-in" style="color: #fff;"></i>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            {{-- Location Section --}}
            @if ($baseKey === 'location')
                <div class="gs-location-layout">
                    <div class="gs-info-blocks">
                        @if ($section->content('address'))
                            <div class="gs-info-block">
                                <div class="gs-info-block-icon"><i class="bi bi-geo-alt-fill"></i></div>
                                <div>
                                    <div class="gs-info-block-label">Address</div>
                                    <div class="gs-info-block-value">{{ $section->content('address') }}</div>
                                </div>
                            </div>
                        @endif
                        @if ($section->content('hours'))
                            <div class="gs-info-block">
                                <div class="gs-info-block-icon"><i class="bi bi-clock-fill"></i></div>
                                <div>
                                    <div class="gs-info-block-label">Opening Hours</div>
                                    <div class="gs-info-block-value">{{ $section->content('hours') }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="gs-map-box">
                        <div class="gs-info-block-icon" style="width: 58px; height: 58px; font-size: 1.5rem;"><i class="bi bi-map"></i></div>
                        <div>
                            <div style="font-family: var(--font-heading); font-size: 1.2rem; color: var(--heading-color); font-weight: 700;">
                                {{ $business->displayName() }}
                            </div>
                            <div style="font-size: 0.9rem; opacity: 0.72; margin-top: 0.25rem;">
                                {{ $section->content('address') ?: ($business->city ?: 'Directions & Map') }}
                            </div>
                        </div>
                        @if ($section->content('map_url'))
                            <a class="gs-cta" href="{{ $section->content('map_url') }}" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-sign-turn-right"></i> Open in Maps
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Contact Section --}}
            @if ($baseKey === 'contact')
                @php
                    $rawPhone = $section->content('phone') ?: ($business->collected_information['verified_facts']['phone'] ?? '');
                    $cleanPhone = preg_replace('/[^\d+]/', '', $rawPhone);
                    $waPhone = preg_replace('/[^\d]/', '', $cleanPhone);
                    $contactEmail = $section->content('email') ?: ($business->collected_information['verified_facts']['email'] ?? '');
                    $contactAddress = $section->content('address') ?: ($business->collected_information['verified_facts']['address'] ?? '');
                    $contactHours = $section->content('hours') ?: ($business->collected_information['verified_facts']['hours'] ?? '');
                @endphp

                <div class="gs-contact-layout">
                    <div>
                        <div class="gs-info-blocks">
                            @if ($rawPhone)
                                <div class="gs-info-block">
                                    <div class="gs-info-block-icon"><i class="bi bi-telephone-fill"></i></div>
                                    <div>
                                        <div class="gs-info-block-label">Phone</div>
                                        <div class="gs-info-block-value"><a href="tel:{{ $cleanPhone }}">{{ $rawPhone }}</a></div>
                                    </div>
                                </div>
                            @endif
                            @if ($contactEmail)
                                <div class="gs-info-block">
                                    <div class="gs-info-block-icon"><i class="bi bi-envelope-fill"></i></div>
                                    <div>
                                        <div class="gs-info-block-label">Email</div>
                                        <div class="gs-info-block-value"><a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></div>
                                    </div>
                                </div>
                            @endif
                            @if ($contactAddress)
                                <div class="gs-info-block">
                                    <div class="gs-info-block-icon"><i class="bi bi-geo-alt-fill"></i></div>
                                    <div>
                                        <div class="gs-info-block-label">Address</div>
                                        <div class="gs-info-block-value">{{ $contactAddress }}</div>
                                    </div>
                                </div>
                            @endif
                            @if ($contactHours)
                                <div class="gs-info-block">
                                    <div class="gs-info-block-icon"><i class="bi bi-clock-fill"></i></div>
                                    <div>
                                        <div class="gs-info-block-label">Operating Hours</div>
                                        <div class="gs-info-block-value">{{ $contactHours }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="gs-action-buttons">
                            @if ($cleanPhone)
                                <a class="gs-call-btn" href="tel:{{ $cleanPhone }}">
                                    <i class="bi bi-telephone"></i> Call Now
                                </a>
                            @endif
                            @if ($waPhone)
                                <a class="gs-whatsapp-btn" href="https://wa.me/{{ $waPhone }}?text={{ urlencode('Hello! I visited your website and would like more information.') }}" target="_blank" rel="noopener noreferrer">
                                    <i class="bi bi-whatsapp"></i> Chat on WhatsApp
                                </a>
                            @endif
                        </div>

                        @if ($business->socialLinks())
                            <div class="gs-social-links">
                                @foreach ($business->socialLinks() as $label => $url)
                                    <a class="gs-social-pill" href="{{ $url }}" rel="noopener noreferrer" target="_blank">
                                        <i class="bi bi-box-arrow-up-right"></i> {{ $label }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="gs-contact-form">
                        <h3>Send an Inquiry</h3>
                        <p style="opacity: 0.72; font-size: 0.92rem; margin-bottom: 1.25rem;">Have questions or want to connect with {{ $business->displayName() }}? Send a quick message below.</p>

                        <div id="contactFormAlert-{{ $section->id }}" class="gs-form-success">
                            <i class="bi bi-check-circle-fill"></i> Thank you! Your inquiry has been noted. You can also call or email directly for immediate assistance.
                        </div>

                        <form onsubmit="handleContactSubmit(event, '{{ $section->id }}')">
                            <div class="gs-form-group">
                                <label class="gs-form-label" for="topic-{{ $section->id }}">Subject / Interest</label>
                                <input class="gs-form-control gs-topic-input" type="text" id="topic-{{ $section->id }}" placeholder="General Inquiry">
                            </div>
                            <div class="gs-form-group">
                                <label class="gs-form-label" for="name-{{ $section->id }}">Your Name</label>
                                <input class="gs-form-control" type="text" id="name-{{ $section->id }}" placeholder="Your full name" required>
                            </div>
                            <div class="gs-form-group">
                                <label class="gs-form-label" for="email-{{ $section->id }}">Email Address</label>
                                <input class="gs-form-control" type="email" id="email-{{ $section->id }}" placeholder="you@example.com" required>
                            </div>
                            <div class="gs-form-group">
                                <label class="gs-form-label" for="phone-{{ $section->id }}">Phone Number (Optional)</label>
                                <input class="gs-form-control" type="tel" id="phone-{{ $section->id }}" placeholder="Your phone number">
                            </div>
                            <div class="gs-form-group">
                                <label class="gs-form-label" for="msg-{{ $section->id }}">Message</label>
                                <textarea class="gs-form-control" id="msg-{{ $section->id }}" rows="3" placeholder="Tell us how we can help…" required></textarea>
                            </div>
                            <button class="gs-cta" style="width: 100%;" type="submit">
                                <i class="bi bi-send"></i> Send Message
                            </button>
                        </form>
                    </div>
                </div>
            @endif

        </div>
    </section>
@endforeach

{{-- Photo Lightbox Modal --}}
<div class="gs-lightbox" id="gsLightbox" onclick="if (event.target === this) closeLightbox();">
    <button type="button" class="gs-lightbox-close" onclick="closeLightbox()" aria-label="Close lightbox">&times;</button>
    <div class="gs-lightbox-inner">
        <img class="gs-lightbox-img" id="gsLightboxImg" src="" alt="Gallery preview">
        <div class="gs-lightbox-caption" id="gsLightboxCaption"></div>
    </div>
</div>

{{-- Back to top button --}}
<button type="button" class="gs-back-top" id="gsBackTop" onclick="window.scrollTo({top: 0, behavior: 'smooth'})" aria-label="Back to top">
    <i class="bi bi-arrow-up"></i>
</button>

{{-- Footer --}}
<footer class="gs-footer">
    <div>
        <div class="gs-footer-brand">{{ $business->displayName() }}</div>
        @if ($business->city)
            <div class="gs-footer-loc"><i class="bi bi-geo-alt-fill"></i> {{ $business->city }}</div>
        @endif
        <div class="gs-footer-copy">&copy; {{ date('Y') }} {{ $business->displayName() }}. All rights reserved.</div>
    </div>
    <div class="gs-footer-links">
        @foreach ($enabled as $section)
            <a href="#{{ $section->key }}">{{ $section->title ?: ucfirst(str_replace('_', ' ', $section->key)) }}</a>
        @endforeach
    </div>
</footer>

<script>
function handleBrokenSiteImage(img) {
    if (!img) return;
    const wrap = img.closest('[data-img-wrap]') || img.parentElement;
    if (wrap) {
        wrap.style.display = 'none';
    } else {
        img.style.display = 'none';
    }
}

function closeMobileNav() {
    const menu = document.getElementById('gsNavMenu');
    if (menu) menu.classList.remove('open');
}

// Scroll progress bar, sticky nav shadow & active scroll-spy
(function initScrollBehavior() {
    const nav = document.getElementById('gsNav');
    const bar = document.getElementById('gsScrollProgress');
    const topBtn = document.getElementById('gsBackTop');
    const sections = Array.from(document.querySelectorAll('section[id]'));
    const navLinks = Array.from(document.querySelectorAll('#gsNavMenu a[data-spy]'));

    function onScroll() {
        const y = window.scrollY || 0;
        const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        if (bar) bar.style.width = Math.min(100, (y / max) * 100) + '%';
        if (nav) nav.classList.toggle('scrolled', y > 16);
        if (topBtn) topBtn.classList.toggle('visible', y > 380);

        let activeId = sections[0]?.id;
        for (const sec of sections) {
            if (sec.getBoundingClientRect().top <= 140) activeId = sec.id;
        }
        navLinks.forEach(a => a.classList.toggle('active', a.getAttribute('data-spy') === activeId));
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
})();

// Hero Image Switcher (auto + manual + dynamic spotlight caption + progress bar)
(function initHeroSwitcher() {
    const slides = Array.from(document.querySelectorAll('[data-hero-slide]'));
    const dots = Array.from(document.querySelectorAll('#gsHeroDots .gs-hero-switcher-dot'));
    const titleEl = document.getElementById('gsHeroFloatTitle');
    const subEl = document.getElementById('gsHeroFloatSub');
    const bar = document.getElementById('gsHeroProgress');
    if (slides.length <= 1) return;
    let current = 0;
    let paused = false;

    function restartProgress() {
        if (!bar) return;
        bar.style.transition = 'none';
        bar.style.width = '0%';
        void bar.offsetWidth;
        bar.style.transition = 'width 4.4s linear';
        bar.style.width = '100%';
    }

    function render(idx) {
        current = (idx + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('active', i === current));
        dots.forEach((d, i) => d.classList.toggle('active', i === current));
        const activeSlide = slides[current];
        if (activeSlide && titleEl && subEl) {
            titleEl.textContent = activeSlide.getAttribute('data-slide-title') || '';
            subEl.textContent = activeSlide.getAttribute('data-slide-sub') || '';
        }
        restartProgress();
    }

    window.switchHeroSlide = function (delta) { render(current + delta); };
    window.setHeroSlide = function (idx) { render(idx); };

    const wrap = document.getElementById('gsHeroSwitcher');
    if (wrap) {
        wrap.addEventListener('mouseenter', () => { paused = true; });
        wrap.addEventListener('mouseleave', () => { paused = false; });
    }
    restartProgress();
    setInterval(() => { if (!paused) render(current + 1); }, 4500);
})();

// Flipkart-Style Spotlight Banner Switcher
(function initSpotlightSwitcher() {
    const slides = Array.from(document.querySelectorAll('[data-spotlight-slide]'));
    const dots = Array.from(document.querySelectorAll('#gsSpotlightDots .gs-spotlight-dot'));
    const banner = document.getElementById('gsSpotlightBanner');
    if (slides.length <= 1) return;
    let idx = 0;
    let paused = false;

    function show(next) {
        idx = (next + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('active', i === idx));
        dots.forEach((d, i) => d.classList.toggle('active', i === idx));
    }

    window.switchSpotlight = function (delta) { show(idx + delta); };
    window.setSpotlight = function (target) { show(target); };

    if (banner) {
        banner.addEventListener('mouseenter', () => { paused = true; });
        banner.addEventListener('mouseleave', () => { paused = false; });
    }
    setInterval(() => { if (!paused) show(idx + 1); }, 4200);
})();

// Scroll-reveal transitions
(function initReveal() {
    const els = document.querySelectorAll('.gs-reveal');
    if (!('IntersectionObserver' in window)) {
        els.forEach(el => el.classList.add('visible'));
        return;
    }
    const io = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                io.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08 });
    els.forEach(el => io.observe(el));
})();

// 3D perspective tilt + dynamic specular light sheen on interactive cards
(function init3dTilt() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('.gs-3d-card').forEach((card, i) => {
        card.style.transitionDelay = Math.min(i % 4, 3) * 60 + 'ms';
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const px = (e.clientX - rect.left) / rect.width;
            const py = (e.clientY - rect.top) / rect.height;
            const x = px - 0.5;
            const y = py - 0.5;
            card.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
            card.style.setProperty('--my', (py * 100).toFixed(1) + '%');
            card.style.transform = `perspective(950px) rotateX(${(-y * 7).toFixed(2)}deg) rotateY(${(x * 7).toFixed(2)}deg) translateY(-7px) scale3d(1.015, 1.015, 1.015)`;
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });
})();

// FAQ Accordion
function toggleFaq(itemId) {
    const item = document.getElementById(itemId);
    if (!item) return;
    item.classList.toggle('active');
}

// Carousel slider + touch swipe
const carousels = {};
function slideCarousel(sectionId, direction) {
    const track = document.getElementById('track-' + sectionId);
    if (!track || track.children.length <= 1) return;
    const total = track.children.length;
    carousels[sectionId] = ((carousels[sectionId] || 0) + direction + total) % total;
    updateCarouselUI(sectionId);
}

function setCarouselSlide(sectionId, index) {
    carousels[sectionId] = index;
    updateCarouselUI(sectionId);
}

function updateCarouselUI(sectionId) {
    const idx = carousels[sectionId] || 0;
    const track = document.getElementById('track-' + sectionId);
    if (track) track.style.transform = `translateX(-${idx * 100}%)`;
    const dots = document.getElementById('dots-' + sectionId);
    if (dots) {
        Array.from(dots.children).forEach((dot, i) => dot.classList.toggle('active', i === idx));
    }
}

document.querySelectorAll('[data-carousel]').forEach(el => {
    const id = el.getAttribute('data-carousel');
    let startX = 0;
    el.addEventListener('touchstart', e => { startX = e.touches[0].clientX; }, { passive: true });
    el.addEventListener('touchend', e => {
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 45) slideCarousel(id, dx < 0 ? 1 : -1);
    }, { passive: true });
});

// Lightbox modal
function openLightbox(src, caption) {
    const box = document.getElementById('gsLightbox');
    const img = document.getElementById('gsLightboxImg');
    const cap = document.getElementById('gsLightboxCaption');
    if (img) img.src = src;
    if (cap) cap.textContent = caption || '';
    if (box) box.classList.add('open');
}

function closeLightbox() {
    const box = document.getElementById('gsLightbox');
    if (box) box.classList.remove('open');
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeLightbox();
});

// Menu / Product Search Filter
function filterMenuItems(sectionId, query) {
    const q = (query || '').toLowerCase().trim();
    const grid = document.getElementById('menuGrid-' + sectionId);
    if (!grid) return;
    Array.from(grid.children).forEach(card => {
        const hay = card.getAttribute('data-search') || '';
        card.style.display = (!q || hay.includes(q)) ? '' : 'none';
    });
}

// Prefill inquiry subject from item card & scroll to contact form
function selectInquiryTopic(topic) {
    const contact = document.getElementById('contact');
    const input = document.querySelector('.gs-topic-input');
    if (input) input.value = 'Inquiry: ' + topic;
    if (contact) {
        contact.scrollIntoView({ behavior: 'smooth' });
        setTimeout(() => { if (input) input.focus(); }, 450);
    }
}

// Contact form feedback
function handleContactSubmit(event, sectionId) {
    event.preventDefault();
    const alert = document.getElementById('contactFormAlert-' + sectionId);
    if (alert) {
        alert.style.display = 'block';
        setTimeout(() => event.target.reset(), 400);
    }
}
</script>
</body>
</html>
