@extends('layouts.guest')
@section('title', 'Sign in – Webly.io')

@section('content')
<div class="auth-page">
    <div class="auth-container">
        {{-- Left decorative panel --}}
        <div class="auth-left">
            <a class="auth-left-brand" href="{{ route('home') }}">
                <div class="nav-logo" style="width: 32px; height: 32px; border-radius: 9px; background: linear-gradient(135deg, #6366f1, #4f46e5); display: grid; place-items: center; color: #fff; flex-shrink: 0; font-weight: 800;">W</div>
                Webly.io
            </a>
            <h2 class="auth-left-title">Welcome back to Webly.io</h2>
            <p class="auth-left-desc">Your AI-powered website generator is waiting. Continue building professional websites from your business information.</p>
            <ul class="auth-features">
                <li class="auth-feature">
                    <div class="auth-feature-icon"><i class="bi bi-cpu"></i></div>
                    AI analyzes your business info
                </li>
                <li class="auth-feature">
                    <div class="auth-feature-icon"><i class="bi bi-palette2"></i></div>
                    Professional designs per business type
                </li>
                <li class="auth-feature">
                    <div class="auth-feature-icon"><i class="bi bi-globe2"></i></div>
                    Real public URLs you can share
                </li>
                <li class="auth-feature">
                    <div class="auth-feature-icon"><i class="bi bi-pencil-square"></i></div>
                    Live editor with instant preview
                </li>
            </ul>
        </div>

        {{-- Right: Form --}}
        <div class="auth-right">
            <h1 class="auth-heading">Sign in</h1>
            <p class="auth-sub">Don't have an account? <a class="form-link" href="{{ route('register') }}">Create one free</a></p>

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label">Email address</label>
                    <input class="form-control" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input class="form-control" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                </div>
                @if (session('status'))
                    <div class="flash-alert success" style="margin-bottom: 1rem; padding: 0.75rem 1rem;">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="flash-alert error" style="margin-bottom: 1rem; padding: 0.75rem 1rem;">{{ session('error') }}</div>
                @endif
                @if (isset($errors) && $errors->any())
                    <div class="form-error" style="margin-bottom: 1rem;">{{ $errors->first() }}</div>
                @endif
                <button class="btn-primary" type="submit" style="width: 100%; justify-content: center; margin-top: 0.5rem; font-size: 0.95rem; padding: 0.8rem;">
                    <i class="bi bi-box-arrow-in-right"></i> Sign in
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
