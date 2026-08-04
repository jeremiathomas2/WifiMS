@extends('layouts.auth')

@section('title', 'Register')

@section('content')
<div class="auth-card"><h2>Create Account</h2><p>Set up a new operator or administrator profile.</p><div class="mb-12"><label class="form-label">Full Name</label><input class="form-control" type="text" placeholder="Jane Admin"></div><div class="mb-12"><label class="form-label">Email</label><input class="form-control" type="email" placeholder="jane@onlink.test"></div><div class="mb-12"><label class="form-label">Password</label><input class="form-control" type="password" placeholder="Create password"></div><button type="button" class="btn btn-primary w-full">Register</button><div class="auth-meta"><a href="{{ route('login') }}">Already have an account?</a></div></div>
@endsection
