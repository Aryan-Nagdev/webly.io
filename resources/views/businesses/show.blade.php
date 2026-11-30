@extends('layouts.app')
@section('title', $business->displayName() . ' · AI Review & Generate')

@section('content')
<div class="page-content" style="max-width: 1120px;">

    {{-- Step indicator --}}
    <div class="step-indicator">
        <div class="step-item">
            <div class="step-dot done"><i class="bi bi-check" style="font-size: 0.8rem;"></i></div>
            <span class="step-label done">Business Info &amp; Files</span>
        </div>
        <div class="step-line done"></div>
        <div class="step-item">
            <div class="step-dot {{ $business->sections->isNotEmpty() ? 'done' : 'active' }}">2</div>
            <span class="step-label {{ $business->sections->isNotEmpty() ? 'done' : 'active' }}">AI Review &amp; Generate</span>
        </div>
        <div class="step-line {{ $business->sections->isNotEmpty() ? 'done' : '' }}"></div>
        <div class="step-item">
            <div class="step-dot {{ $business->isPublished() ? 'done' : ($business->sections->isNotEmpty() ? 'active' : 'pending') }}">3</div>
            <span class="step-label {{ $business->isPublished() ? 'done' : ($business->sections->isNotEmpty() ? 'active' : 'pending') }}">Edit &amp; Publish</span>
        </div>
    </div>

    {{-- Page header --}}
    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1.75rem; flex-wrap: wrap;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
                <h1 style="font-family: var(--font-display); font-size: 1.75rem; color: #fff; margin: 0; letter-spacing: -0.02em;">{{ $business->displayName() }}</h1>
                <span class="status-badge {{ $business->status }}">{{ str_replace('_', ' ', $business->status) }}</span>
                @if(!empty($business->theme['category']))
                    <span class="chip purple">{{ ucfirst($business->theme['category']) }}</span>
                @endif
            </div>
            @if($business->city)
                <div style="font-size: 0.82rem; color: rgba(255,255,255,0.45); display: flex; align-items: center; gap: 0.3rem;">
                    <i class="bi bi-geo-alt-fill" style="font-size: 0.7rem;"></i> {{ $business->city }}
                </div>
            @endif
        </div>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
            @if ($business->sections->isNotEmpty())
                <a class="btn-primary" href="{{ route('editor.show', $business) }}">
                    <i class="bi bi-pencil-square"></i> Open Editor
                </a>
            @endif
            @if ($business->isPublished())
                <a class="btn-success" target="_blank" href="{{ $business->published_url }}">
                    <i class="bi bi-box-arrow-up-right"></i> View Live Site
                </a>
            @endif
            <button type="button" class="btn-danger"
                    onclick="openDeleteWebsiteModal('{{ addslashes($business->displayName()) }}', '{{ route('businesses.destroy', $business) }}', {{ $business->isPublished() ? 'true' : 'false' }})">
                <i class="bi bi-trash"></i> Delete Website
            </button>
        </div>
    </div>

    {{-- Generation Error Alert --}}
    @if ($business->generation_error)
        <div class="flash-alert error" style="margin-bottom: 1.5rem;">
            <i class="bi bi-exclamation-octagon-fill" style="margin-top: 2px; flex-shrink: 0;"></i>
            <div>
                <div style="font-weight: 700; margin-bottom: 0.2rem;">Generation issue detected</div>
                <div style="font-size: 0.84rem; opacity: 0.9;">{{ $business->generation_error }}</div>
            </div>
        </div>
    @endif

    {{-- Needs Input Warning --}}
    @if ($business->status === 'needs_input' && $business->questions)
        <div class="warning-box" style="margin-bottom: 1.5rem;">
            <div class="warning-box-title">
                <i class="bi bi-exclamation-triangle-fill"></i>
                Gemini needs your confirmation on a few details
            </div>
            <p style="font-size: 0.84rem; color: rgba(255,255,255,0.55); margin-bottom: 1.25rem; line-height: 1.6;">
                Some important facts were missing or contradictory across your sources. Provide confirmed details below, or leave them blank to omit them from the generated website.
            </p>
            <form method="POST" action="{{ route('businesses.answers', $business) }}" data-ai-wait="Applying your answers and generating your website…">
                @csrf
                <div class="row-fields" style="margin-bottom: 1rem;">
                    @foreach ($business->questions as $question)
                        @php $field = $question['field'] ?? ('q'. $loop->index); @endphp
                        <div>
                            <label class="form-label">{{ $question['question'] ?? $field }}</label>
                            @if (!empty($question['reason']))
                                <div style="font-size: 0.74rem; color: rgba(255,255,255,0.38); margin-bottom: 0.3rem;">{{ $question['reason'] }}</div>
                            @endif
                            <input class="form-control" name="answers[{{ $field }}]" value="{{ $business->answers[$field] ?? '' }}" placeholder="Enter confirmed value">
                        </div>
                    @endforeach
                </div>
                <button class="btn-primary" type="submit">
                    <i class="bi bi-check-circle"></i> Continue Generation with Answers
                </button>
            </form>
        </div>
    @endif

    <div class="grid-2">
        {{-- Left Column --}}
        <div>
            {{-- Generate Website Card --}}
            <div class="gen-action-card">
                <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.6rem;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(99,102,241,0.2); display: grid; place-items: center; font-size: 1rem;">✦</div>
                    <div>
                        <div class="gen-action-title" style="font-size: 1.15rem; margin-bottom: 0;">Generate Custom Website</div>
                    </div>
                </div>
                <p class="gen-action-desc">
                    Gemini analyzes verified facts and uploaded files, selects a business archetype (Hotel, Restaurant, NGO, Healthcare, Retail, Construction), and crafts custom sections, themes, and photo placements.
                </p>

                <div class="gen-action-row" style="flex-direction: column; align-items: stretch; gap: 0.85rem;">
                    <form method="POST" action="{{ route('businesses.generate', $business) }}" data-ai-wait="Gemini is analyzing your facts and generating your tailored website…">
                        @csrf
                        <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 1rem; padding: 0.65rem 0.9rem; background: rgba(255,255,255,0.03); border-radius: var(--radius-sm); border: 1px solid rgba(255,255,255,0.07);">
                            <input type="checkbox" name="use_verified_only" value="1" id="verifiedOnly" style="width: 15px; height: 15px; accent-color: var(--brand); flex-shrink: 0;">
                            <label for="verifiedOnly" style="font-size: 0.82rem; color: rgba(255,255,255,0.6); cursor: pointer; margin: 0;">
                                <strong style="color: rgba(255,255,255,0.85);">Use only verified facts</strong> — Never ask questions, omit anything unverified
                            </label>
                        </div>
                        <button class="btn-primary" type="submit" @disabled(! $business->collected_information) style="width: 100%; justify-content: center; font-size: 0.92rem;">
                            <i class="bi bi-magic"></i>
                            {{ $business->sections->isNotEmpty() ? 'Regenerate Website with Gemini' : 'Generate Website with Gemini' }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('businesses.collect', $business) }}" data-ai-wait="Collecting and verifying information from all sources…">
                        @csrf
                        <button class="btn-secondary" type="submit" style="width: 100%; justify-content: center; font-size: 0.84rem;">
                            <i class="bi bi-arrow-repeat"></i> {{ $business->collected_information ? 'Re-collect Information' : 'Collect Information Now' }}
                        </button>
                    </form>
                </div>

                @if ($business->last_collected_at)
                    <div style="margin-top: 0.85rem; font-size: 0.74rem; color: rgba(255,255,255,0.35); display: flex; align-items: center; gap: 0.4rem;">
                        <i class="bi bi-clock-history"></i> Information collected {{ $business->last_collected_at->diffForHumans() }}
                    </div>
                @endif
            </div>

            {{-- Uploaded Files --}}
            <div class="panel" style="margin-bottom: 1.5rem;">
                <div class="panel-header">
                    <div class="panel-title"><i class="bi bi-files"></i> Uploaded Files &amp; Photos ({{ $business->files->count() }})</div>
                </div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('businesses.files', $business) }}" enctype="multipart/form-data"
                          style="margin-bottom: 1.25rem; padding: 1rem; background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.12); border-radius: var(--radius);">
                        @csrf
                        <div style="font-size: 0.75rem; font-weight: 700; color: rgba(255,255,255,0.45); margin-bottom: 0.75rem; letter-spacing: 0.04em; text-transform: uppercase;">Upload additional files</div>
                        <div class="grid-3" style="margin-bottom: 0.85rem;">
                            <div>
                                <label class="form-label">PDFs</label>
                                <input class="form-control" style="font-size: 0.75rem; padding: 0.4rem 0.6rem !important;" type="file" name="pdfs[]" accept=".pdf" multiple>
                            </div>
                            <div>
                                <label class="form-label">Price Lists</label>
                                <input class="form-control" style="font-size: 0.75rem; padding: 0.4rem 0.6rem !important;" type="file" name="price_lists[]" accept=".pdf,.txt,.csv,.jpg,.jpeg,.png,.webp" multiple>
                            </div>
                            <div>
                                <label class="form-label">Photos</label>
                                <input class="form-control" style="font-size: 0.75rem; padding: 0.4rem 0.6rem !important;" type="file" name="photos[]" accept="image/*" multiple>
                            </div>
                        </div>
                        <button class="btn-secondary" type="submit" style="font-size: 0.8rem; padding: 0.5rem 1rem;">
                            <i class="bi bi-upload"></i> Upload &amp; Process
                        </button>
                    </form>

                    @forelse ($business->files as $file)
                        @php $meta = $file->visualMetadata(); @endphp
                        <div class="file-row">
                            @if ($file->isImage())
                                <img class="file-thumb" src="{{ route('files.show', $file) }}" alt="Preview">
                            @else
                                <div class="file-icon"><i class="bi bi-file-earmark-pdf"></i></div>
                            @endif
                            <div class="file-info">
                                <div class="file-name">{{ $file->original_name }}</div>
                                <div class="file-meta">
                                    <span class="chip gray" style="margin-right: 0.3rem;">{{ $file->category }}</span>
                                    @if (!empty($meta['recommended_section']))
                                        <span class="chip purple">→ {{ ucfirst($meta['recommended_section']) }}</span>
                                    @endif
                                    @if ($file->extraction_error)
                                        <span class="error-chip" style="margin-top: 0.2rem;"><i class="bi bi-exclamation-circle"></i> {{ Str::limit($file->extraction_error, 55) }}</span>
                                    @endif
                                </div>
                                @if (!empty($meta['description']))
                                    <div style="font-size: 0.72rem; color: rgba(255,255,255,0.38); margin-top: 0.2rem;">{{ Str::limit($meta['description'], 85) }}</div>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('businesses.files.destroy', [$business, $file]) }}">
                                @csrf @method('DELETE')
                                <button class="btn-danger" type="submit" style="padding: 0.35rem 0.6rem; font-size: 0.75rem;" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    @empty
                        <div style="text-align: center; padding: 1.5rem; color: rgba(255,255,255,0.3); font-size: 0.85rem;">
                            <div style="font-size: 1.5rem; margin-bottom: 0.4rem; opacity: 0.35;">📁</div>
                            No files uploaded yet
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Edit Business Details --}}
            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title"><i class="bi bi-pencil"></i> Update Business Details</div>
                </div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('businesses.update', $business) }}">
                        @csrf @method('PUT')
                        <div class="row-fields">
                            <div class="form-group">
                                <label class="form-label">Business Name</label>
                                <input class="form-control" name="name" value="{{ old('name', $business->name) }}" placeholder="Business name">
                            </div>
                            <div class="form-group">
                                <label class="form-label">City</label>
                                <input class="form-control" name="city" value="{{ old('city', $business->city) }}" placeholder="City">
                            </div>
                        </div>
                        <div class="row-fields">
                            <div class="form-group">
                                <label class="form-label">Website URL</label>
                                <input class="form-control" type="url" name="website_url" value="{{ old('website_url', $business->website_url) }}" placeholder="https://...">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Google Business Listing</label>
                                <input class="form-control" type="url" name="google_business_url" value="{{ old('google_business_url', $business->google_business_url) }}" placeholder="https://maps.google.com/...">
                            </div>
                        </div>
                        <div class="row-fields">
                            <div class="form-group">
                                <label class="form-label">Instagram</label>
                                <input class="form-control" type="url" name="instagram_url" value="{{ old('instagram_url', $business->instagram_url) }}" placeholder="https://instagram.com/...">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Facebook</label>
                                <input class="form-control" type="url" name="facebook_url" value="{{ old('facebook_url', $business->facebook_url) }}" placeholder="https://facebook.com/...">
                            </div>
                        </div>
                        <div class="row-fields triple">
                            <div class="form-group">
                                <label class="form-label">LinkedIn</label>
                                <input class="form-control" type="url" name="linkedin_url" value="{{ old('linkedin_url', $business->linkedin_url) }}" placeholder="https://linkedin.com/...">
                            </div>
                            <div class="form-group">
                                <label class="form-label">YouTube</label>
                                <input class="form-control" type="url" name="youtube_url" value="{{ old('youtube_url', $business->youtube_url) }}" placeholder="https://youtube.com/...">
                            </div>
                            <div class="form-group">
                                <label class="form-label">X / Twitter</label>
                                <input class="form-control" type="url" name="twitter_url" value="{{ old('twitter_url', $business->twitter_url) }}" placeholder="https://x.com/...">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="4" placeholder="Key facts, specialties, hours, services">{{ old('notes', $business->notes) }}</textarea>
                        </div>
                        <button class="btn-secondary" type="submit" style="font-size: 0.85rem;">
                            <i class="bi bi-check2"></i> Save Business Details
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right Column: Knowledge Overview --}}
        <div>
            <div class="panel" style="margin-bottom: 1.5rem;">
                <div class="panel-header">
                    <div class="panel-title"><i class="bi bi-search"></i> Collected Knowledge Overview</div>
                </div>
                <div class="panel-body">
                    @if (!$business->collected_information)
                        <div style="text-align: center; padding: 2rem; color: rgba(255,255,255,0.35); font-size: 0.85rem;">
                            <div style="font-size: 2rem; margin-bottom: 0.5rem; opacity: 0.35;">🔍</div>
                            <div>No information collected yet.</div>
                            <div style="font-size: 0.78rem; margin-top: 0.3rem;">Click "Collect Information Now" to gather verified facts from your links and uploads.</div>
                        </div>
                    @else
                        {{-- Collection errors --}}
                        @if (!empty($business->collection_errors))
                            <div style="background: rgba(245,158,11,0.08); border: 1px solid rgba(245,158,11,0.2); border-radius: var(--radius-sm); padding: 0.85rem; margin-bottom: 1.15rem;">
                                <div style="font-size: 0.78rem; font-weight: 700; color: #fbbf24; margin-bottom: 0.45rem;">
                                    <i class="bi bi-shield-exclamation"></i> Source Access Notes:
                                </div>
                                @foreach ($business->collection_errors as $err)
                                    <div class="error-chip" style="display: block; font-size: 0.75rem; margin-bottom: 0.25rem;">
                                        <i class="bi bi-info-circle"></i> {{ $err['error'] ?? 'Source unreachable' }}
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- AI Summary --}}
                        @if (!empty($business->collected_information['ai_summary']))
                            <div style="margin-bottom: 1.25rem; padding: 0.9rem 1rem; background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.18); border-radius: var(--radius-sm);">
                                <div class="section-label-heading" style="color: var(--brand-light);">AI Summary</div>
                                <div style="font-size: 0.84rem; color: rgba(255,255,255,0.75); line-height: 1.55;">
                                    {{ $business->collected_information['ai_summary'] }}
                                </div>
                            </div>
                        @endif

                        {{-- Verified facts --}}
                        @if (!empty($business->collected_information['verified_facts']))
                            <div style="margin-bottom: 1.25rem;">
                                <div class="section-label-heading">Verified Business Facts</div>
                                @foreach($business->collected_information['verified_facts'] as $key => $val)
                                    @if($val)
                                        <div class="fact-row">
                                            <div class="fact-label">{{ ucfirst(str_replace('_', ' ', $key)) }}</div>
                                            <div class="fact-value">
                                                @if(is_array($val))
                                                    {{ collect($val)->map(fn ($v) => is_array($v) ? trim(($v['name'] ?? $v['title'] ?? '') . (!empty($v['price']) ? ' (' . $v['price'] . ')' : '')) : $v)->filter()->implode(', ') }}
                                                @else
                                                    {{ $val }}
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        {{-- Web search facts --}}
                        @if (!empty($business->collected_information['web_search']['result']['facts']))
                            <div style="margin-bottom: 1.25rem;">
                                <div class="section-label-heading">Web Research Facts</div>
                                @foreach ($business->collected_information['web_search']['result']['facts'] as $item)
                                    <div class="fact-row">
                                        <div class="fact-value" style="flex: 1;">
                                            {{ $item['fact'] ?? '' }}
                                            @if (!empty($item['source_url']))
                                                <a href="{{ $item['source_url'] }}" target="_blank" rel="noopener" class="source-chip" style="margin-left: 0.5rem; text-decoration: none;">
                                                    <i class="bi bi-link-45deg"></i> {{ parse_url($item['source_url'], PHP_URL_HOST) }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Scanned URL statuses --}}
                        @if (!empty($business->collected_information['fetched_links']))
                            <div>
                                <div class="section-label-heading">Scanned URLs</div>
                                @foreach ($business->collected_information['fetched_links'] as $link)
                                    <div style="display: flex; align-items: center; gap: 0.5rem; padding: 0.35rem 0; font-size: 0.78rem;">
                                        @if ($link['ok'])
                                            <i class="bi bi-check-circle-fill" style="color: #34d399; flex-shrink: 0;"></i>
                                            <span style="color: rgba(255,255,255,0.65);"><strong style="color: rgba(255,255,255,0.85);">{{ $link['label'] ?? 'URL' }}:</strong> {{ Str::limit($link['title'] ?: $link['url'], 50) }}</span>
                                        @else
                                            <i class="bi bi-info-circle" style="color: #fbbf24; flex-shrink: 0;"></i>
                                            <span style="color: rgba(255,255,255,0.45);"><strong style="color: rgba(255,255,255,0.6);">{{ $link['label'] ?? 'URL' }}:</strong> {{ Str::limit($link['error'] ?: 'Skipped', 60) }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Photo AI analysis summary --}}
            @if($business->photos->isNotEmpty())
                <div class="panel">
                    <div class="panel-header">
                        <div class="panel-title"><i class="bi bi-camera2"></i> Photo Analysis ({{ $business->photos->count() }} photos)</div>
                    </div>
                    <div class="panel-body">
                        <div class="photo-grid grid-3" style="margin-top: 0;">
                            @foreach($business->photos->take(6) as $photo)
                                @php $meta = $photo->visualMetadata(); @endphp
                                <div class="photo-thumb">
                                    <img src="{{ route('files.show', $photo) }}" alt="{{ $photo->original_name }}" loading="lazy">
                                    @if(!empty($meta['recommended_section']))
                                        <div class="photo-thumb-label">→ {{ $meta['recommended_section'] }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
