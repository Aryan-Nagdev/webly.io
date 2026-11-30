<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Webly.io</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @yield('head')
</head>
<body class="app-body">
<div class="sidebar-backdrop" id="sidebar-backdrop" onclick="closeSidebar()"></div>

<div class="app-shell">
    {{-- Sidebar --}}
    <aside class="app-sidebar">
        <a class="sidebar-brand" href="{{ route('dashboard') }}">
            <div class="sidebar-logo">W</div>
            <span>Webly.io</span>
        </a>

        <nav class="sidebar-nav">
            <div class="sidebar-section-label">Workspace</div>
            <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" onclick="closeSidebar()">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>
            <a class="sidebar-link {{ request()->routeIs('businesses.create') ? 'active' : '' }}" href="{{ route('businesses.create') }}" onclick="closeSidebar()">
                <i class="bi bi-plus-circle"></i> New Website
            </a>

            @if(isset($business))
                <div class="sidebar-section-label" style="margin-top: 1.5rem;">Current Project</div>
                <a class="sidebar-link {{ request()->routeIs('businesses.show') ? 'active' : '' }}" href="{{ route('businesses.show', $business) }}" onclick="closeSidebar()">
                    <i class="bi bi-info-circle"></i> Overview &amp; AI Review
                </a>
                @if($business->sections->isNotEmpty())
                <a class="sidebar-link {{ request()->routeIs('editor.show') ? 'active' : '' }}" href="{{ route('editor.show', $business) }}" onclick="closeSidebar()">
                    <i class="bi bi-pencil-square"></i> Edit Website
                </a>
                @endif
                @if($business->isPublished())
                <a class="sidebar-link" href="{{ $business->published_url }}" target="_blank" onclick="closeSidebar()">
                    <i class="bi bi-box-arrow-up-right"></i> Live Site
                </a>
                @endif
            @endif
        </nav>

        <div class="sidebar-footer">
            @auth
            <div class="sidebar-user">
                <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="user-name">{{ auth()->user()->name }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="sidebar-logout" type="submit">
                    <i class="bi bi-box-arrow-left"></i> Sign out
                </button>
            </form>
            @endauth
        </div>
    </aside>

    {{-- Main --}}
    <main class="app-main">
        {{-- Mobile Header --}}
        <div class="mobile-topbar">
            <a class="sidebar-brand" href="{{ route('dashboard') }}" style="margin-bottom: 0; padding: 0;">
                <div class="sidebar-logo">W</div>
                <span>Webly.io</span>
            </a>
            <button class="mobile-menu-btn" type="button" onclick="toggleSidebar()" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>
        </div>

        @if (session('status'))
            <div style="padding: 1rem 2rem 0;">
                <div class="flash-alert success">
                    <i class="bi bi-check-circle-fill" style="margin-top: 1px; flex-shrink: 0;"></i>
                    <div>{{ session('status') }}</div>
                </div>
            </div>
        @endif
        @if (session('error'))
            <div style="padding: 1rem 2rem 0;">
                <div class="flash-alert error">
                    <i class="bi bi-exclamation-triangle-fill" style="margin-top: 1px; flex-shrink: 0;"></i>
                    <div>{{ session('error') }}</div>
                </div>
            </div>
        @endif
        @if (isset($errors) && $errors->any())
            <div style="padding: 1rem 2rem 0;">
                <div class="flash-alert error">
                    <i class="bi bi-exclamation-triangle-fill" style="margin-top: 1px; flex-shrink: 0;"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
        @yield('content')
    </main>
</div>

{{-- AI Loading Overlay with Step Progress --}}
<div class="ai-overlay" id="ai-overlay">
    <div class="ai-overlay-card">
        <div class="ai-spinner"></div>
        <div class="ai-spinner-label">Google Gemini AI</div>
        <div class="ai-spinner-title" id="ai-overlay-title">Working…</div>
        <div class="ai-spinner-desc">Please wait while Gemini processes your real business information safely.</div>
        <div class="ai-progress-steps" id="ai-progress-steps">
            <div class="ai-step active" data-ai-step="1"><span>1</span> Inspecting verified facts, PDFs &amp; links</div>
            <div class="ai-step" data-ai-step="2"><span>2</span> Matching category theme &amp; color palette</div>
            <div class="ai-step" data-ai-step="3"><span>3</span> Crafting sections &amp; image placements</div>
            <div class="ai-step" data-ai-step="4"><span>4</span> Preparing interactive live preview</div>
        </div>
    </div>
</div>

{{-- Shared Delete Website Confirmation Modal --}}
<div class="confirm-modal-overlay" id="deleteWebsiteModal" onclick="if (event.target === this) closeDeleteWebsiteModal();">
    <div class="confirm-modal-card" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <div class="confirm-modal-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <h3 class="confirm-modal-title" id="deleteModalTitle">Delete Website?</h3>
        <p class="confirm-modal-desc" id="deleteModalDesc">
            Are you sure you want to permanently delete this website? This action cannot be undone.
        </p>
        <div class="confirm-modal-actions">
            <button type="button" class="btn-secondary" onclick="closeDeleteWebsiteModal()" style="padding: 0.55rem 1.15rem; font-size: 0.85rem;">
                Cancel
            </button>
            <form method="POST" id="deleteWebsiteForm" action="">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger" style="background: #dc2626; color: #fff; border-color: #ef4444; padding: 0.55rem 1.2rem; font-size: 0.85rem;">
                    <i class="bi bi-trash"></i> Delete Permanently
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openDeleteWebsiteModal(name, actionUrl, isPublished) {
    var modal = document.getElementById('deleteWebsiteModal');
    var title = document.getElementById('deleteModalTitle');
    var desc = document.getElementById('deleteModalDesc');
    var form = document.getElementById('deleteWebsiteForm');
    if (title) title.textContent = 'Delete "' + name + '"?';
    if (desc) {
        desc.textContent = 'This action cannot be undone. All generated sections, uploaded files, photos, revision history'
            + (isPublished ? ', and its live public URL will become permanently inaccessible.' : ' will be permanently removed.');
    }
    if (form) form.setAttribute('action', actionUrl);
    if (modal) modal.classList.add('open');
}

function closeDeleteWebsiteModal() {
    var modal = document.getElementById('deleteWebsiteModal');
    if (modal) modal.classList.remove('open');
}
</script>

<script src="{{ asset('js/app.js') }}"></script>
@yield('scripts')
</body>
</html>
