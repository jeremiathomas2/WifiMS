@extends('layouts.app')

@section('title', 'Change Password')
@section('breadcrumb', 'Change Password')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Change Password</div>
        <div class="page-subtitle">Update the password for your operator account.</div>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success"><i class="fas fa-circle-check"></i> {{ session('status') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i> {{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('settings.password.store') }}" class="card" style="max-width:640px;">
    @csrf
    <div class="card-header">
        <div>
            <div class="card-title">Password</div>
            <div class="card-subtitle">Verify your current password to make the change.</div>
        </div>
    </div>
    <div class="mb-12"><label class="form-label">Current Password</label><input class="form-control" type="password" name="current_password" required></div>
    <div class="mb-12"><label class="form-label">New Password</label><input class="form-control" type="password" name="password" required></div>
    <div class="mb-12"><label class="form-label">Confirm New Password</label><input class="form-control" type="password" name="password_confirmation" required></div>
    <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Update Password</button>
</form>
@endsection
