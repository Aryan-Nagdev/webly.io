@extends('layouts.guest')
@section('title', 'Webly.io – Turn Business Info into a Real Website')

@section('content')
{{-- Nav --}}
<nav class="landing-nav">
    <a class="nav-brand" href="{{ route('home') }}">
        <div class="nav-logo" style="font-weight: 800;">W</div>
        Webly.io
    </a>
    <div class="nav-actions">
        @auth
            <a class="btn-primary" href="{{ route('dashboard') }}" style="font-size: 0.85rem; padding: 0.55rem 1.2rem;">
                <i class="bi bi-grid-1x2"></i> Go to Dashboard
            </a>
        @else
            <a class="btn-secondary" href="{{ route('login') }}" style="font-size: 0.85rem; padding: 0.55rem 1.1rem;">Sign in</a>
            <a class="btn-primary" href="{{ route('register') }}" style="font-size: 0.85rem; padding: 0.55rem 1.1rem;">Get started free</a>
        @endauth
    </div>
</nav>

{{-- Hero --}}
<section class="hero-section">
    <div class="hero-inner">
        <div class="hero-left">
            <div class="hero-badge">
                <i class="bi bi-stars"></i>
                Powered by Google Gemini AI
            </div>
            <h1 class="hero-title">
                Your business info<br>
                becomes a <span class="gradient-text">real website</span>
            </h1>
            <p class="hero-desc">
                Upload PDFs, menus, brochures, photos, and social links. Gemini analyzes everything and builds a category-tailored, responsive website with live visual customization—zero coding needed.
            </p>
            <div class="hero-actions">
                @auth
                    <a class="btn-primary" href="{{ route('businesses.create') }}" style="font-size: 0.95rem; padding: 0.85rem 1.85rem;">
                        <i class="bi bi-magic"></i> Create New Website
                    </a>
                    <a class="btn-secondary" href="{{ route('dashboard') }}" style="font-size: 0.95rem; padding: 0.85rem 1.6rem;">
                        Open Dashboard
                    </a>
                @else
                    <a class="btn-primary" href="{{ route('register') }}" style="font-size: 0.95rem; padding: 0.85rem 1.85rem;">
                        <i class="bi bi-magic"></i> Build my website free
                    </a>
                    <a class="btn-secondary" href="{{ route('login') }}" style="font-size: 0.95rem; padding: 0.85rem 1.6rem;">
                        Sign in
                    </a>
                @endauth
            </div>
            <div class="hero-stats">
                <div class="stat-item">
                    <div class="stat-number">6+</div>
                    <div class="stat-label">Industry Design Styles</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">AI</div>
                    <div class="stat-label">Verified Fact Extraction</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">Live</div>
                    <div class="stat-label">Public Shareable URLs</div>
                </div>
            </div>
        </div>

        {{-- Right: Preview Card --}}
        <div class="hero-visual">
            <div class="hero-preview-card">
                <div class="preview-browser">
                    <div class="browser-bar">
                        <div class="browser-dots">
                            <div class="browser-dot"></div>
                            <div class="browser-dot"></div>
                            <div class="browser-dot"></div>
                        </div>
                        <div class="browser-url">/sites/royal-spice-restaurant</div>
                    </div>
                    <div class="preview-steps">
                        <div class="preview-step done">
                            <div class="step-num">✓</div>
                            <span>Add business name, city &amp; highlights</span>
                        </div>
                        <div class="preview-step done">
                            <div class="step-num">✓</div>
                            <span>Upload PDFs, menus &amp; real photos</span>
                        </div>
                        <div class="preview-step done">
                            <div class="step-num">✓</div>
                            <span>Gemini collects &amp; verifies business facts</span>
                        </div>
                        <div class="preview-step done">
                            <div class="step-num">✓</div>
                            <span>AI selects industry layout &amp; places photos</span>
                        </div>
                        <div class="preview-step done">
                            <div class="step-num">✓</div>
                            <span>Customize themes &amp; publish public URL</span>
                        </div>
                    </div>
                </div>
                <div style="margin-top: 1rem; padding: 0.75rem 1rem; background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.25); border-radius: 10px; display: flex; align-items: center; gap: 0.6rem;">
                    <div style="width: 8px; height: 8px; border-radius: 50%; background: #34d399; box-shadow: 0 0 8px #34d399; animation: pulse 2s infinite;"></div>
                    <span style="font-size: 0.78rem; color: #34d399; font-weight: 600;">Ready to publish without login</span>
                    <span style="font-size: 0.72rem; color: rgba(255,255,255,0.35); margin-left: auto;">Interactive</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Industry Templates Preview --}}
<section class="features-section" style="padding-bottom: 2rem;">
    <div class="section-label">Tailored By Category</div>
    <h2 class="section-title">Every business gets a distinct aesthetic</h2>
    <p class="section-desc">Gemini detects your business type and creates an industry-specific design, typography pairing, and section layout—never a one-size-fits-all template.</p>

    <div class="template-gallery-grid">
        @foreach(\App\Support\WebsiteTemplates::all() as $tpl)
            @php $ctaLink = auth()->check() ? route('businesses.create', ['template' => $tpl['key']]) : route('register'); @endphp
            <a class="template-preview-card" href="{{ $ctaLink }}">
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
                    <div class="template-preview-title">{{ $tpl['tagline'] }}</div>
                    <div class="template-preview-desc">{{ $tpl['description'] }}</div>
                    <div class="template-palette-dots">
                        <span class="template-palette-dot" style="background: {{ $tpl['theme']['primary'] }};"></span>
                        <span class="template-palette-dot" style="background: {{ $tpl['theme']['accent'] }};"></span>
                        <span class="template-palette-dot" style="background: {{ $tpl['theme']['background'] }};"></span>
                        <span style="margin-left: auto; font-size: 0.72rem; color: var(--brand-light); font-weight: 600;">Start <i class="bi bi-arrow-right"></i></span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</section>

{{-- Features --}}
<section class="features-section">
    <div class="section-label">How it works</div>
    <h2 class="section-title">Everything your business needs online</h2>
    <p class="section-desc">From raw business information to a live, shareable website—powered by Google Gemini, with zero design experience required.</p>

    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">📄</div>
            <div class="feature-title">Multi-source Input</div>
            <div class="feature-desc">Provide any combination of business name, city, social links, Google Business URL, PDFs, price lists, or photographs.</div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🔍</div>
            <div class="feature-title">AI Fact Collection</div>
            <div class="feature-desc">Gemini reads PDFs, analyzes photos, scrapes links, and asks targeted questions instead of inventing details.</div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🖼️</div>
            <div class="feature-title">Smart Photo Placement</div>
            <div class="feature-desc">Uploaded photographs are classified visually and placed cleanly into Hero, Rooms, Projects, orswipeable Carousels.</div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">✏️</div>
            <div class="feature-title">Organized Live Editor</div>
            <div class="feature-desc">Customize 11 color controls, fonts, layouts, sections, content, and images side-by-side with Desktop/Tablet/Mobile preview.</div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🌐</div>
            <div class="feature-title">Public URL Instantly</div>
            <div class="feature-desc">Publish to a real shareable URL accessible without login. Draft edits never overwrite the live site until republished.</div>
        </div>
        <div class="feature-card">
            <div class="feature-icon">📱</div>
            <div class="feature-title">Responsive &amp; Interactive</div>
            <div class="feature-desc">Generated websites include 3D card depth, swipeable galleries, lightbox viewer, FAQ accordions, and inquiry forms.</div>
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="cta-section">
    <div class="cta-box">
        <div class="hero-badge" style="justify-content: center; margin-bottom: 1.25rem;">
            <i class="bi bi-lightning-charge-fill"></i>
            Free to get started
        </div>
        <h2 class="section-title" style="margin-bottom: 0.75rem;">Ready to build?</h2>
        <p class="section-desc" style="margin-bottom: 2rem;">
            Upload your business info and let Gemini create a professional website in minutes.
        </p>
        <a class="btn-primary" href="{{ auth()->check() ? route('dashboard') : route('register') }}" style="font-size: 1rem; padding: 0.85rem 2rem; margin: 0 auto;">
            <i class="bi bi-magic"></i> {{ auth()->check() ? 'Create New Website' : 'Start building free' }}
        </a>
        <div style="margin-top: 1.25rem; font-size: 0.78rem; color: rgba(255,255,255,0.35);">No coding · Real verified facts · Live in minutes</div>
    </div>
</section>
@endsection
