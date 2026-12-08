@extends('layouts.app')
@section('title', $label . 's')

@section('content')
<x-page-header :title="$label . 's'" :subtitle="($type === 'supplier' ? 'Total payable: ' : 'Total receivable: ') . config('kingtrader.currency') . ' ' . number_format($totalDue, 2)">
    <a href="{{ route($routeBase . '.create') }}" class="btn btn-gold"><x-icon name="plus" class="h-4 w-4" /> Add {{ $type }}</a>
</x-page-header>

<form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-3">
    <div class="sm:col-span-2">
        <label for="q" class="label">Search</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Name, phone, contact person or city" class="input">
    </div>
    <div>
        <label for="status" class="label">Show</label>
        <select id="status" name="status" class="input">
            <option value="">All {{ $type }}s</option>
            <option value="due" @selected(request('status') === 'due')>With outstanding balance</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
    </div>
    <div class="flex gap-2 sm:col-span-3">
        <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Filter</button>
        <a href="{{ route($routeBase . '.index') }}" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Name</th><th>Phone</th><th>City</th><th>Payment terms</th><th class="num">Balance ({{ $balanceLabel }})</th><th>Status</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($parties as $p)
                <tr>
                    <td>
                        <a href="{{ route($routeBase . '.show', $p) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $p->name }}</a>
                        <div class="text-xs text-slate-500">{{ $p->contact_person }}</div>
                    </td>
                    <td>{{ $p->phone ?: '—' }}</td>
                    <td>{{ $p->city ?: '—' }}</td>
                    <td>{{ $p->credit_days > 0 ? 'Net ' . $p->credit_days . ' days' : 'Cash' }}</td>
                    <td class="num {{ $p->balance > 0 ? 'font-semibold text-red-600' : '' }}"><x-money :value="$p->balance" /></td>
                    <td><span class="badge {{ $p->is_active ? 'badge-green' : 'badge-gray' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="num whitespace-nowrap">
                        <a href="{{ route($routeBase . '.show', $p) }}" class="btn btn-outline btn-sm"><x-icon name="eye" class="h-4 w-4" /> View</a>
                        <a href="{{ route($routeBase . '.edit', $p) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                        <form method="POST" action="{{ route($routeBase . '.destroy', $p) }}" data-confirm="Delete {{ $p->name }}? Records with a balance or history cannot be deleted." class="inline">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-slate-500">No {{ $type }}s found. <a href="{{ route($routeBase . '.create') }}" class="font-medium text-navy-700 underline">Add a {{ $type }}</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($parties->hasPages())
        <div class="border-t border-slate-200 p-4">{{ $parties->links() }}</div>
    @endif
</div>
@endsection
