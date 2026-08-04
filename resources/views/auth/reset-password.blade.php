@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
<div class="auth-card"><h2>Reset Password</h2><p>Choose a strong new password for the operator account.</p><div class="mb-12"><label class="form-label">New Password</label><input class="form-control" type="password" placeholder="New password"></div><div class="mb-12"><label class="form-label">Confirm Password</label><input class="form-control" type="password" placeholder="Confirm password"></div><button type="button" class="btn btn-primary w-full">Save Password</button><div class="auth-meta"><a href="{{ route('login') }}">Return to login</a></div></div>
@endsection
