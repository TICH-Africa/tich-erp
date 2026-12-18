<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Sign In') - {{ \App\Support\SiteBrand::shortName() }}</title>
    @include('partials.head-assets')
</head>
<body class="tich-body tich-body--auth">
    <div class="tich-auth-shell">
        <aside class="tich-auth-aside" aria-label="Brand introduction">
            <div>
                @include('partials.brand-logo', ['variant' => 'light'])
            </div>

            <div class="max-w-md space-y-6">
                <h1 class="tich-h1">
                    @yield('headline', 'Manage your institution with confidence.')
                </h1>
                <p class="tich-auth-aside__lead">
                    @yield('subheadline', 'A unified platform for admissions, academics, finance, and human resources across TICH campuses.')
                </p>
                <ul class="tich-auth-aside__list">
                    <li>Secure role-based access for staff and students</li>
                    <li>Multi-campus operations in one system</li>
                    <li>Built for community health education</li>
                </ul>
            </div>

            <p class="tich-caption tich-auth-aside__legal">
                &copy; {{ date('Y') }} TICH in Africa. All rights reserved.
                <br>
                <a href="{{ route('privacy') }}">Privacy Policy</a>
                ·
                <a href="{{ route('terms') }}">Terms and Conditions</a>
            </p>
        </aside>

        <main class="tich-auth-main" id="main-content">
            <header class="tich-auth-mobile-hero">
                <div class="tich-auth-mobile-hero__bar">
                    @include('partials.brand-logo', ['variant' => 'light'])
                    @include('partials.theme-toggle')
                </div>
                <h1 class="tich-auth-mobile-hero__title">
                    @yield('headline', 'Manage your institution with confidence.')
                </h1>
                <p class="tich-auth-mobile-hero__lead">
                    @yield('subheadline', 'A unified platform for admissions, academics, finance, and human resources across TICH campuses.')
                </p>
            </header>

            <div class="tich-auth-main__toolbar tich-auth-main__toolbar--desktop">
                @include('partials.theme-toggle')
            </div>

            <div class="tich-auth-form-panel">
                <div class="tich-auth-form">
                    @include('partials.alerts')

                    @yield('content')
                </div>

                <p class="tich-auth-mobile-legal tich-caption">
                    &copy; {{ date('Y') }} TICH in Africa.
                    <a href="{{ route('privacy') }}" class="tich-link">Privacy</a>
                    ·
                    <a href="{{ route('terms') }}" class="tich-link">Terms</a>
                </p>
            </div>
        </main>
    </div>
    <x-asset.script path="js/tich-password-toggle.js" />
    <x-asset.script path="js/tich-login-form.js" />
</body>
</html>