@extends('layouts.app')
@section('title', $user ? 'Edit user' : 'Add user')

@php
    $creating = ! $user;
    $role = old('role', $user->role ?? 'staff');
    $granted = old('permissions', $user->permissions ?? []);
@endphp

@section('content')
<x-page-header :title="$creating ? 'Add user' : 'Edit ' . $user->name">
    <a href="{{ route('users.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<form method="POST" action="{{ $creating ? route('users.store') : route('users.update', $user) }}" class="max-w-3xl space-y-6">
    @csrf
    @unless ($creating) @method('PUT') @endunless

    <div class="card">
        <div class="card-header"><h2 class="card-title">Account</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="label">Full name</label>
                <input id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required class="input @error('name') input-error @enderror">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="label">Email (used to sign in)</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email ?? '') }}" required class="input @error('email') input-error @enderror">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="label">{{ $creating ? 'Password' : 'New password' }}</label>
                <input id="password" name="password" type="password" autocomplete="new-password" @if ($creating) required @endif class="input @error('password') input-error @enderror">
                <p class="hint">{{ $creating ? 'At least 8 characters.' : 'Leave blank to keep the current password.' }}</p>
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input">
            </div>
            <div>
                <label for="role" class="label">Role</label>
                <select id="role" name="role" class="input @error('role') input-error @enderror">
                    <option value="staff" @selected($role === 'staff')>Staff (limited access)</option>
                    <option value="admin" @selected($role === 'admin')>Administrator (full access)</option>
                </select>
                @error('role') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 self-end pb-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $user->is_active ?? true))> Active (can sign in)
            </label>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">What staff can open</h2></div>
        <div class="card-body">
            <p class="mb-3 text-sm text-slate-500">Only used for staff. Administrators always have access to everything, including users and business settings. Cancelling invoices and payments is administrator-only.</p>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($permissions as $key => $label)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="permissions[]" value="{{ $key }}" class="rounded border-slate-300" @checked(in_array($key, $granted))> {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="flex gap-2">
        <button type="submit" class="btn btn-gold">{{ $creating ? 'Create user' : 'Save changes' }}</button>
        <a href="{{ route('users.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
@endsection
