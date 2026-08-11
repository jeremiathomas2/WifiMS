@extends('layouts.auth')

@section('title', 'Register')
@section('auth_mode', 'minimal')
@section('auth_body_class', 'auth-login-page')

@section('content')
<div class="auth-card auth-card-neu">
    <div class="auth-login-brand">
        <div class="auth-login-logo"><i class="fas fa-wifi"></i></div>
        <div>
            <div class="auth-kicker">OnLink Net</div>
            <h2>Create Account</h2>
        </div>
    </div>

    <p class="auth-login-copy">Set up a new operator or administrator profile.</p>

    @if ($errors->any())
        <div class="auth-alert auth-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('register.store') }}">
        @csrf

        <div class="auth-form-stack">
            <div class="auth-field">
                <label class="form-label" for="name">Full Name</label>
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input class="form-control auth-input" id="name" name="name" type="text" value="{{ old('name') }}" autofocus placeholder="Jane Admin" required>
                </div>
            </div>

            <div class="auth-field">
                <label class="form-label" for="email">Email</label>
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input class="form-control auth-input" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="jane@onlink.test" required>
                </div>
            </div>

            <div class="auth-field">
                <label class="form-label" for="password">Password</label>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input class="form-control auth-input" id="password" name="password" type="password" placeholder="At least 8 characters" required>
                    <button type="button" class="auth-password-toggle" onclick="togglePassword('password', this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>

            <div class="auth-field">
                <label class="form-label" for="password_confirmation">Confirm Password</label>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input class="form-control auth-input" id="password_confirmation" name="password_confirmation" type="password" placeholder="Repeat password" required>
                    <button type="button" class="auth-password-toggle" onclick="togglePassword('password_confirmation', this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary auth-submit">Register</button>
    </form>

    <div class="auth-meta auth-meta-simple">
        <span>Already have an account?</span>
        <a href="{{ route('login') }}">Sign in</a>
    </div>
</div>
@endsection
