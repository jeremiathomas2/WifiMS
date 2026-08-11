@extends('layouts.auth')

@section('title', 'Reset Password')
@section('auth_mode', 'minimal')
@section('auth_body_class', 'auth-login-page')

@section('content')
<div class="auth-card auth-card-neu">
    <div class="auth-login-brand">
        <div class="auth-login-logo"><i class="fas fa-wifi"></i></div>
        <div>
            <div class="auth-kicker">OnLink Net</div>
            <h2>Reset Password</h2>
        </div>
    </div>

    <p class="auth-login-copy">Choose a strong new password for the operator account.</p>

    @if ($errors->any())
        <div class="auth-alert auth-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->query('token') }}">

        <div class="auth-form-stack">
            <div class="auth-field">
                <label class="form-label" for="email">Email</label>
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input class="form-control auth-input" id="email" name="email" type="email" value="{{ old('email', $request->query('email')) }}" placeholder="admin@onlink.test" required>
                </div>
            </div>

            <div class="auth-field">
                <label class="form-label" for="password">New Password</label>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input class="form-control auth-input" id="password" name="password" type="password" placeholder="New password" required>
                    <button type="button" class="auth-password-toggle" onclick="togglePassword('password', this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>

            <div class="auth-field">
                <label class="form-label" for="password_confirmation">Confirm Password</label>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input class="form-control auth-input" id="password_confirmation" name="password_confirmation" type="password" placeholder="Confirm password" required>
                    <button type="button" class="auth-password-toggle" onclick="togglePassword('password_confirmation', this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary auth-submit">Save Password</button>
    </form>

    <div class="auth-meta auth-meta-simple">
        <a href="{{ route('login') }}">Return to login</a>
    </div>
</div>
@endsection
