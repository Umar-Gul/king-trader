@extends('layouts.app')
@section('title', 'Users')

@section('content')
<x-page-header title="Users" subtitle="Administrators can do everything. Staff only see the modules you tick.">
    <a href="{{ route('users.create') }}" class="btn btn-gold"><x-icon name="plus" class="h-4 w-4" /> Add user</a>
</x-page-header>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Access</th><th>Status</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr class="{{ $u->is_active ? '' : 'opacity-60' }}">
                    <td class="font-medium text-navy-900">{{ $u->name }}@if ($u->id === auth()->id()) <span class="badge badge-navy ml-1">You</span>@endif</td>
                    <td>{{ $u->email }}</td>
                    <td><span class="badge {{ $u->isAdmin() ? 'badge-navy' : 'badge-gray' }}">{{ $u->isAdmin() ? 'Administrator' : 'Staff' }}</span></td>
                    <td class="max-w-sm text-xs text-slate-500">
                        @if ($u->isAdmin()) Everything
                        @else {{ collect($u->permissions ?? [])->map(fn ($p) => \App\Models\User::PERMISSIONS[$p] ?? $p)->implode(', ') ?: 'No modules' }}
                        @endif
                    </td>
                    <td><span class="badge {{ $u->is_active ? 'badge-green' : 'badge-gray' }}">{{ $u->is_active ? 'Active' : 'Deactivated' }}</span></td>
                    <td class="num"><a href="{{ route('users.edit', $u) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" class="h-4 w-4" /> Edit</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
