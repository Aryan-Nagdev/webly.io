@extends('layouts.guest')
@section('title', 'Create Account – Webly.io')

@section('content')
<div class="auth-page">
    <div class="auth-container">
        {{-- Left --}}
        <div class="auth-left">
            <a class="auth-left-brand" href="{{ route('home') }}">
                <div class="nav-logo" style="width: 32px; height: 32px; border-radius: 9px; background: linear-gradient(135deg, #6366f1, #4f46e5); display: grid; place-items: center; color: #fff; flex-shrink: 0; font-weight: 800;">W</div>
                Webly.io
            </a>
            <h2 class="auth-left-title">Build your first website today</h2>
            <p class="auth-left-desc">Join business owners who create professional websites without any design or coding skills—powered by Google Gemini AI.</p>
            <ul class="auth-features">
                <li class="auth-feature">
                    <div class="auth-feature-icon"><i class="bi bi-upload"></i></div>
                    Upload PDFs, photos &amp; links
                </li>
                <li class="auth-feature">
                    <div class="auth-feature-icon"><i class="bi bi-search"></i></div>
                    AI collects &amp; verifies business facts
                </li>
                <li class="auth-feature">
                    <div class="auth-feature-icon"><i class="bi bi-stars"></i></div>
                    Gemini designs your website
                </li>
                <li class="auth-feature">
                    <div class="auth-feature-icon"><i class="bi bi-share"></i></div>
                    Publish with a real public URL
                </li>
            </ul>
        </div>

        {{-- Right: Form --}}
        <div class="auth-right">
            <h1 class="auth-heading">Create your account</h1>
            <p class="auth-sub">Already registered? <a class="form-link" href="{{ route('login') }}">Sign in</a></p>

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label">Your name</label>
                    <input class="form-control" name="name" value="{{ old('name') }}" placeholder="e.g. Priya Sharma" required autocomplete="name">
                </div>
                <div class="form-group">
                    <label class="form-label">Email address</label>
                    <input class="form-control" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email">
                </div>
                <div class="row-fields" style="gap: 0.75rem; margin-bottom: 0;">
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input class="form-control" type="password" name="password" placeholder="Min 8 characters" required autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm password</label>
                        <input class="form-control" type="password" name="password_confirmation" placeholder="Repeat password" required autocomplete="new-password">
                    </div>
                </div>
                @if (isset($errors) && $errors->any())
                    <div class="form-error" style="margin-bottom: 0.75rem;">{{ $errors->first() }}</div>
                @endif
                <button class="btn-primary" type="submit" style="width: 100%; justify-content: center; margin-top: 0.75rem; font-size: 0.95rem; padding: 0.8rem;">
                    <i class="bi bi-magic"></i> Create account &amp; start building
                </button>
                <div style="margin-top: 1rem; font-size: 0.75rem; color: rgba(255,255,255,0.3); text-align: center; line-height: 1.5;">
                    By creating an account, you agree to our terms of use. Free to use, no credit card required.
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
