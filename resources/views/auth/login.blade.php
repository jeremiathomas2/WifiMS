@extends('layouts.auth')

@section('title', 'Login')
@section('auth_mode', 'minimal')
@section('auth_body_class', 'auth-login-page')

@section('content')
<div class="auth-card auth-card-neu">
    <div class="auth-login-brand">
        <div class="auth-login-logo"><i class="fas fa-wifi"></i></div>
        <div>
            <div class="auth-kicker">OnLink Net</div>
            <h2>Welcome back</h2>
        </div>
    </div>

    <p class="auth-login-copy">Sign in to access the WiFi management dashboard.</p>

    @if (session('status'))
        <div class="auth-alert auth-alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="auth-alert auth-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="auth-form-stack">
            <div class="auth-field">
                <label class="form-label" for="email">Email</label>
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input class="form-control auth-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autofocus placeholder="admin@onlink.test">
                </div>
            </div>

            <div class="auth-field">
                <div class="auth-helper">
                    <label class="form-label" for="password">Password</label>
                    <a href="{{ route('password.request') }}">Forgot password?</a>
                </div>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input class="form-control auth-input" id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter password">
                    <button type="button" class="auth-password-toggle" onclick="togglePassword('password', this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>

            <label class="auth-checkbox">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                <span>Remember this device</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary auth-submit">Sign In</button>
    </form>

    <div class="auth-meta auth-meta-simple">
        <span>Need an operator account?</span>
        <a href="{{ route('register') }}">Create account</a>
    </div>
</div>
@endsection
