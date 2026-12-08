@extends('layouts.app')
@section('title', 'Create New Business Website')

@section('content')
@php
    $templates = $templates ?? \App\Support\WebsiteTemplates::all();
    $chosen = old('selected_template', $selectedTemplate ?? '');
@endphp

<div class="page-content" style="max-width: 960px;">

    {{-- Step indicator --}}
    <div class="step-indicator">
        <div class="step-item">
            <div class="step-dot active">1</div>
            <span class="step-label active">Template, Info &amp; Files</span>
        </div>
        <div class="step-line"></div>
        <div class="step-item">
            <div class="step-dot pending">2</div>
            <span class="step-label pending">AI Review &amp; Relevance</span>
        </div>
        <div class="step-line"></div>
        <div class="step-item">
            <div class="step-dot pending">3</div>
            <span class="step-label pending">Edit &amp; Publish</span>
        </div>
    </div>

    <div style="margin-bottom: 2rem;">
        <h1 style="font-family: var(--font-display); font-size: 1.8rem; color: #fff; margin-bottom: 0.4rem; letter-spacing: -0.02em;">Create Your Website with Webly.io</h1>
        <p style="color: rgba(255,255,255,0.48); font-size: 0.9rem; margin: 0;">Choose a website template design and share your business details, PDFs, links, and photos. AI uses real facts from everything you provide.</p>
    </div>

    <form method="POST" action="{{ route('businesses.store') }}" enctype="multipart/form-data" autocomplete="off"
          data-ai-wait="Analyzing your template, PDFs, photos &amp; business facts…">
        @csrf

        {{-- Section 0: Visual Template Selection --}}
        <div class="form-section">
            <div class="form-section-header">
                <div class="form-section-icon blue"><i class="bi bi-palette2"></i></div>
                <div>
                    <div class="form-section-title">Choose Website Template</div>
                    <div class="form-section-desc">Your generated website will preserve the exact layout, typography, and colors of the template you select</div>
                </div>
                <button type="button" class="btn-secondary" style="margin-left: auto; font-size: 0.74rem; padding: 0.35rem 0.75rem;"
                        onclick="selectTemplateOption('')">
                    Auto-Detect Best Style
                </button>
            </div>
            <div class="form-section-body">
                <input type="hidden" name="selected_template" id="selectedTemplateInput" value="{{ $chosen }}">

                <div class="template-picker-grid">
                    @foreach($templates as $tpl)
                        @php $isSelected = ($chosen === $tpl['key']); @endphp
                        <div class="template-picker-option {{ $isSelected ? 'selected' : '' }}"
                             data-template-card="{{ $tpl['key'] }}"
                             onclick="selectTemplateOption('{{ $tpl['key'] }}')">
                            <div class="template-picker-check"><i class="bi bi-check-lg"></i></div>
                            <div class="tpl-mini-wireframe" style="background: {{ $tpl['preview_gradient'] }};">
                                <span class="template-mock-pill">{{ $tpl['category'] }}</span>
                                <div class="template-mock-lines" style="margin-top: 0.35rem;">
                                    <div class="template-mock-bar" style="width: 72%;"></div>
                                    <div class="template-mock-bar short"></div>
                                </div>
                                <div class="tpl-mini-cards">
                                    <div class="tpl-mini-card"></div>
                                    <div class="tpl-mini-card"></div>
                                    <div class="tpl-mini-card"></div>
                                </div>
                            </div>
                            <div style="padding: 0.9rem 1rem; flex: 1; display: flex; flex-direction: column;">
                                <div style="font-weight: 700; font-size: 0.9rem; color: #fff; margin-bottom: 0.15rem;">{{ $tpl['name'] }}</div>
                                <div style="font-size: 0.72rem; color: var(--brand-light); font-weight: 600; margin-bottom: 0.4rem;">{{ $tpl['tagline'] }}</div>
                                <div style="font-size: 0.76rem; color: rgba(255,255,255,0.45); line-height: 1.45; margin-bottom: 0.75rem;">{{ $tpl['description'] }}</div>
                                <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: auto;">
                                    <span class="template-palette-dot" style="background: {{ $tpl['theme']['primary'] }};"></span>
                                    <span class="template-palette-dot" style="background: {{ $tpl['theme']['accent'] }};"></span>
                                    <span class="template-palette-dot" style="background: {{ $tpl['theme']['background'] }};"></span>
                                    <button type="button" class="btn-secondary"
                                            style="margin-left: auto; font-size: 0.7rem; padding: 0.25rem 0.6rem;"
                                            onclick="event.stopPropagation(); openTemplatePreviewModal('{{ $tpl['key'] }}')">
                                        <i class="bi bi-eye"></i> Preview
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="form-hint" id="templateSelectionHint" style="margin-top: 0.85rem;">
                    @if($chosen && isset($templates[$chosen]))
                        Selected template: <strong style="color: #fff;">{{ $templates[$chosen]['name'] }}</strong> ({{ $templates[$chosen]['tagline'] }}).
                    @else
                        No template pinned — AI will select the best design for your business category automatically.
                    @endif
                </div>
            </div>
        </div>

        {{-- Section 1: Business Profile --}}
        <div class="form-section">
            <div class="form-section-header">
                <div class="form-section-icon purple"><i class="bi bi-building"></i></div>
                <div>
                    <div class="form-section-title">Core Business Profile</div>
                    <div class="form-section-desc">Basic details &amp; highlights about your business</div>
                </div>
                <span class="chip purple" style="margin-left: auto;">Step 1 of 3</span>
            </div>
            <div class="form-section-body">
                <div class="row-fields">
                    <div class="form-group">
                        <label class="form-label">Business Name</label>
                        <input class="form-control" name="name" value="{{ old('name') }}" autocomplete="off"
                               placeholder="e.g. Taj Hotel, Royal Spice, Hope Foundation">
                    </div>
                    <div class="form-group">
                        <label class="form-label">City / Location</label>
                        <input class="form-control" name="city" value="{{ old('city') }}" autocomplete="off"
                               placeholder="e.g. Mumbai, Pune, New Delhi">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Business Notes, Description &amp; Highlights</label>
                    <textarea class="form-control" name="notes" rows="4" autocomplete="off"
                              placeholder="Tell us about your business — specialties, history, opening hours, pricing, rooms/menu/services, awards. AI uses only real verified facts.">{{ old('notes') }}</textarea>
                    <div class="form-hint">The more accurate context you share, the richer your generated offerings and descriptions will be.</div>
                </div>
            </div>
        </div>

        {{-- Section 2: Upload Files --}}
        <div class="form-section">
            <div class="form-section-header">
                <div class="form-section-icon amber"><i class="bi bi-cloud-upload"></i></div>
                <div>
                    <div class="form-section-title">Upload Documents &amp; Photos</div>
                    <div class="form-section-desc">AI extracts menus, services &amp; prices from PDFs, checks relevance, and places photos intelligently</div>
                </div>
                <span class="chip amber" style="margin-left: auto;">Optional</span>
            </div>
            <div class="form-section-body">
                <div class="row-fields triple">
                    <div>
                        <label class="form-label" style="margin-bottom: 0.5rem;"><i class="bi bi-file-earmark-pdf" style="color: #fca5a5;"></i> PDF Documents</label>
                        <div class="upload-zone">
                            <div class="upload-zone-icon">📄</div>
                            <div class="upload-zone-label">Menus, brochures, catalogues</div>
                            <div class="upload-zone-desc">PDF files · Multiple allowed</div>
                            <input type="file" name="pdfs[]" accept=".pdf,application/pdf" multiple>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" style="margin-bottom: 0.5rem;"><i class="bi bi-table" style="color: #86efac;"></i> Price Lists &amp; Menus</label>
                        <div class="upload-zone">
                            <div class="upload-zone-icon">💰</div>
                            <div class="upload-zone-label">Price lists, rate cards, menus</div>
                            <div class="upload-zone-desc">PDF, CSV, TXT, images</div>
                            <input type="file" name="price_lists[]" accept=".pdf,.txt,.csv,.jpg,.jpeg,.png,.webp" multiple>
                        </div>
                    </div>
                    <div>
                        <label class="form-label" style="margin-bottom: 0.5rem;"><i class="bi bi-camera" style="color: #93c5fd;"></i> Business Photographs</label>
                        <div class="upload-zone">
                            <div class="upload-zone-icon">📸</div>
                            <div class="upload-zone-label">Rooms, food, storefront, team</div>
                            <div class="upload-zone-desc">JPEG, PNG, WebP · Multiple</div>
                            <input type="file" name="photos[]" accept="image/*" multiple>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 3: Online Links --}}
        <div class="form-section">
            <div class="form-section-header">
                <div class="form-section-icon green"><i class="bi bi-globe2"></i></div>
                <div>
                    <div class="form-section-title">Online Links &amp; Listings</div>
                    <div class="form-section-desc">Website, Google Business, and social profiles — AI scans accessible pages automatically</div>
                </div>
                <span class="chip green" style="margin-left: auto;">Optional</span>
            </div>
            <div class="form-section-body">
                <div class="row-fields">
                    <div class="form-group">
                        <label class="form-label"><i class="bi bi-globe" style="font-size: 0.75rem;"></i> Official Website URL</label>
                        <input class="form-control" type="url" name="website_url" value="{{ old('website_url') }}" autocomplete="off" placeholder="https://example.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="bi bi-geo-alt" style="font-size: 0.75rem;"></i> Google Business / Maps URL</label>
                        <input class="form-control" type="url" name="google_business_url" value="{{ old('google_business_url') }}" autocomplete="off" placeholder="https://maps.google.com/...">
                    </div>
                </div>
                <div class="row-fields triple">
                    <div class="form-group">
                        <label class="form-label"><i class="bi bi-instagram" style="font-size: 0.75rem; color: #f9a8d4;"></i> Instagram</label>
                        <input class="form-control" type="url" name="instagram_url" value="{{ old('instagram_url') }}" autocomplete="off" placeholder="https://instagram.com/...">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="bi bi-facebook" style="font-size: 0.75rem; color: #93c5fd;"></i> Facebook</label>
                        <input class="form-control" type="url" name="facebook_url" value="{{ old('facebook_url') }}" autocomplete="off" placeholder="https://facebook.com/...">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="bi bi-linkedin" style="font-size: 0.75rem; color: #67e8f9;"></i> LinkedIn</label>
                        <input class="form-control" type="url" name="linkedin_url" value="{{ old('linkedin_url') }}" autocomplete="off" placeholder="https://linkedin.com/in/...">
                    </div>
                </div>
                <div class="row-fields">
                    <div class="form-group">
                        <label class="form-label"><i class="bi bi-youtube" style="font-size: 0.75rem; color: #fca5a5;"></i> YouTube</label>
                        <input class="form-control" type="url" name="youtube_url" value="{{ old('youtube_url') }}" autocomplete="off" placeholder="https://youtube.com/@...">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><i class="bi bi-twitter-x" style="font-size: 0.75rem;"></i> X / Twitter</label>
                        <input class="form-control" type="url" name="twitter_url" value="{{ old('twitter_url') }}" autocomplete="off" placeholder="https://x.com/...">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Additional Public Links (one per line)</label>
                    <textarea class="form-control" name="extra_links" rows="2" autocomplete="off" placeholder="Tripadvisor, Zomato, news articles, catalogue links…">{{ old('extra_links') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <div style="display: flex; justify-content: flex-end; gap: 0.75rem; padding-top: 0.5rem;">
            <a class="btn-secondary" href="{{ route('dashboard') }}">Cancel</a>
            <button class="btn-primary" type="submit" style="font-size: 0.95rem; padding: 0.75rem 1.75rem;">
                <i class="bi bi-arrow-right-circle"></i> Save &amp; Continue to AI Review
            </button>
        </div>
    </form>
</div>

{{-- Template Preview Modal --}}
<div class="confirm-modal-overlay" id="templatePreviewModal" onclick="if (event.target === this) closeTemplatePreviewModal();">
    <div class="template-preview-modal-card" id="tplModalCard">
        <div id="tplModalHero" style="padding: 2.25rem; color: #fff; position: relative;">
            <button type="button" onclick="closeTemplatePreviewModal()"
                    style="position: absolute; top: 1rem; right: 1rem; width: 34px; height: 34px; border-radius: 50%; background: rgba(255,255,255,0.16); border: none; color: #fff; font-size: 1.1rem; cursor: pointer;">&times;</button>
            <div id="tplModalBadge" style="display: inline-block; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; padding: 0.28rem 0.75rem; border-radius: 99px; background: rgba(255,255,255,0.18); margin-bottom: 0.85rem;"></div>
            <h3 id="tplModalTitle" style="font-size: 2rem; margin: 0 0 0.5rem; line-height: 1.1;"></h3>
            <p id="tplModalDesc" style="opacity: 0.88; font-size: 0.95rem; max-width: 540px; margin: 0 0 1.25rem;"></p>
            <span id="tplModalBtnSample" style="display: inline-block; padding: 0.55rem 1.2rem; border-radius: 99px; font-weight: 700; font-size: 0.84rem;">Primary Action Button</span>
        </div>
        <div id="tplModalBody" style="padding: 1.75rem;">
            <div style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.65; margin-bottom: 0.75rem;" id="tplModalSectionsLabel"></div>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.85rem;" id="tplModalCards">
                <div style="padding: 1rem; border-radius: 12px; border: 1px solid rgba(128,128,128,0.18);"><strong style="display:block; margin-bottom:0.25rem;">Featured Item 1</strong><span style="font-size:0.8rem; opacity:0.75;">Structured layout &amp; contrast</span></div>
                <div style="padding: 1rem; border-radius: 12px; border: 1px solid rgba(128,128,128,0.18);"><strong style="display:block; margin-bottom:0.25rem;">Featured Item 2</strong><span style="font-size:0.8rem; opacity:0.75;">Category icons &amp; badges</span></div>
                <div style="padding: 1rem; border-radius: 12px; border: 1px solid rgba(128,128,128,0.18);"><strong style="display:block; margin-bottom:0.25rem;">Featured Item 3</strong><span style="font-size:0.8rem; opacity:0.75;">Responsive card grid</span></div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem;">
                <button type="button" class="btn-secondary" onclick="closeTemplatePreviewModal()" style="background: rgba(128,128,128,0.2); color: inherit; border: none;">Close</button>
                <button type="button" class="btn-primary" id="tplModalSelectBtn">
                    <i class="bi bi-check2-circle"></i> Use This Template
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const templatesData = @json($templates);

function selectTemplateOption(key) {
    document.getElementById('selectedTemplateInput').value = key || '';
    document.querySelectorAll('[data-template-card]').forEach(el => {
        el.classList.toggle('selected', el.getAttribute('data-template-card') === key);
    });
    const hint = document.getElementById('templateSelectionHint');
    if (hint) {
        if (key && templatesData[key]) {
            hint.innerHTML = 'Selected template: <strong style="color:#fff;">' + templatesData[key].name + '</strong> (' + templatesData[key].tagline + ').';
        } else {
            hint.textContent = 'No template pinned — AI will select the best design for your business category automatically.';
        }
    }
}

function openTemplatePreviewModal(key) {
    const tpl = templatesData[key];
    if (!tpl) return;
    const t = tpl.theme || {};
    document.getElementById('tplModalHero').style.background = tpl.preview_gradient;
    document.getElementById('tplModalBadge').textContent = tpl.tagline + ' · ' + (t.font_heading || '');
    document.getElementById('tplModalTitle').textContent = tpl.name + ' Layout';
    document.getElementById('tplModalTitle').style.fontFamily = (t.font_heading || 'Fraunces') + ', Georgia, serif';
    document.getElementById('tplModalDesc').textContent = tpl.description;
    const btnSample = document.getElementById('tplModalBtnSample');
    btnSample.style.background = t.button_bg || t.primary;
    btnSample.style.color = t.button_text || '#fff';

    const body = document.getElementById('tplModalBody');
    body.style.background = t.background || '#f8fafc';
    body.style.color = t.text || '#1e293b';
    document.getElementById('tplModalSectionsLabel').textContent = 'Sections included: ' + (tpl.recommended_sections || []).join(' → ');
    document.querySelectorAll('#tplModalCards > div').forEach(card => {
        card.style.background = t.section_bg || '#ffffff';
    });

    const selectBtn = document.getElementById('tplModalSelectBtn');
    selectBtn.onclick = function () {
        selectTemplateOption(key);
        closeTemplatePreviewModal();
    };

    document.getElementById('templatePreviewModal').classList.add('open');
}

function closeTemplatePreviewModal() {
    document.getElementById('templatePreviewModal').classList.remove('open');
}
</script>
@endsection
