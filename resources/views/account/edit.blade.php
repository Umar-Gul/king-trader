@extends('layouts.app')
@section('title', 'My account')

@section('content')
<x-page-header title="My account" :subtitle="auth()->user()->name . ' · ' . auth()->user()->email" />

<form method="POST" action="{{ route('account.update') }}" class="card card-body max-w-xl space-y-4">
    @csrf @method('PUT')
    <h2 class="card-title">Change password</h2>
    <div>
        <label for="current_password" class="label">Current password</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input @error('current_password') input-error @enderror">
        @error('current_password') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="password" class="label">New password</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" class="input @error('password') input-error @enderror">
        <p class="hint">At least 8 characters, different from the current one.</p>
        @error('password') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="password_confirmation" class="label">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
    </div>
    <button type="submit" class="btn btn-gold">Change password</button>
</form>
@endsection
