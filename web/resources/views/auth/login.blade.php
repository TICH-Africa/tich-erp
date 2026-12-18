@extends('layouts.auth')

@section('title', 'Sign In')
@section('headline', 'Welcome back.')
@section('subheadline', 'Sign in to access admissions, academics, finance, and HR modules across your campus.')

@section('content')
    <header class="tich-auth-page-intro">
        <h2 class="tich-h2">Sign in</h2>
        <p class="tich-text tich-mt-2 tich-auth-page-intro__lede">Enter your credentials to continue to the ERP portal.</p>
    </header>

    <form method="POST" action="{{ route('login') }}" id="tich-login-form" data-client-context data-uf="skip" novalidate>
        @csrf
        @include('partials.client-context-fields')

        <div class="uf-field">
            <label for="login">Email address</label>
            <input
                type="email"
                id="login"
                name="login"
                value="{{ old('login') }}"
                required
                autofocus
                autocomplete="username"
                inputmode="email"
                data-testid="auth-login-email"
                aria-label="Email address"
                class="{{ $errors->has('login') ? 'is-invalid' : '' }}"
                placeholder="you@tich.ac.ke"
            >
            @error('login')
                <span class="uf-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="uf-field">
            <div class="tich-auth-label-row">
                <label for="password">Password</label>
                <a href="{{ route('password.request') }}" class="tich-link tich-auth-label-row__action">Forgot password?</a>
            </div>
            <x-password-input
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                data-testid="auth-login-password"
                aria-label="Password"
                :has-error="$errors->has('password')"
            />
            @error('password')
                <span class="uf-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="uf-field tich-auth-remember">
            <input
                type="checkbox"
                id="remember"
                name="remember"
                value="1"
                {{ old('remember') ? 'checked' : '' }}
                class="tich-checkbox"
            >
            <label for="remember">Keep me signed in on this device</label>
        </div>

        <button type="submit" class="tich-btn tich-btn-primary tich-btn-block" data-busy-label="Signing in…" data-testid="auth-login-submit">
            Sign in
        </button>
    </form>

    <p class="tich-text tich-auth-footer-note tich-text-center">
        Staff access is by invitation only. Contact ICT or HR if you need an ERP account.
    </p>
@endsection
