@extends('layouts.auth')

@section('title', 'Forgot Password')
@section('auth_mode', 'minimal')
@section('auth_body_class', 'auth-login-page')

@section('content')
<div class="auth-card auth-card-glass">
    <div class="auth-login-brand">
        <div class="auth-login-logo"><i class="fas fa-wifi"></i></div>
        <div>
            <div class="auth-kicker">OnLink Net</div>
            <h2>Forgot Password</h2>
        </div>
    </div>

    <p class="auth-login-copy">Send a password reset link to the registered email address.</p>

    @if (session('status'))
        <div class="auth-alert auth-alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="auth-alert auth-alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="auth-form-stack">
            <div class="auth-field">
                <label class="form-label" for="email">Email</label>
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input class="form-control auth-input" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="admin@onlink.test" required autofocus>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary auth-submit">Send Reset Link</button>
    </form>

    <div class="auth-meta auth-meta-simple">
        <span>Remembered your password?</span>
        <a href="{{ route('login') }}">Back to login</a>
    </div>
</div>
@endsection
