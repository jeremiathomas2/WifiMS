@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('content')
<div class="auth-card"><h2>Forgot Password</h2><p>Send a password reset link to the registered email address.</p><div class="mb-12"><label class="form-label">Email</label><input class="form-control" type="email" placeholder="admin@onlink.test"></div><button type="button" class="btn btn-primary w-full">Send Reset Link</button><div class="auth-meta"><a href="{{ route('login') }}">Back to login</a></div></div>
@endsection
