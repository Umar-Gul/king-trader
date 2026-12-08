@extends('layouts.app')
@section('title', 'Categories')

@section('content')
<x-page-header title="Categories" subtitle="Group your medicines and surgical items." />

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card overflow-hidden lg:col-span-2">
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Name</th><th class="num">Products</th><th>Status</th><th class="num">Actions</th></tr></thead>
                <tbody>
                @forelse ($categories as $c)
                    <tr>
                        <td><div class="font-medium text-navy-900">{{ $c->name }}</div><div class="text-xs text-slate-500">{{ $c->description }}</div></td>
                        <td class="num">{{ $c->products_count }}</td>
                        <td><span class="badge {{ $c->is_active ? 'badge-green' : 'badge-gray' }}">{{ $c->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="num whitespace-nowrap">
                            <a href="{{ route('categories.edit', $c) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                            <form method="POST" action="{{ route('categories.destroy', $c) }}" data-confirm="Delete category '{{ $c->name }}'?" class="inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-slate-500">No categories yet. Add your first one.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card h-fit">
        <div class="card-header"><h2 class="card-title">Add category</h2></div>
        <form method="POST" action="{{ route('categories.store') }}" class="card-body space-y-4">
            @csrf
            <div>
                <label for="name" class="label">Name</label>
                <input id="name" name="name" value="{{ old('name') }}" required class="input @error('name') input-error @enderror">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="description" class="label">Description</label>
                <input id="description" name="description" value="{{ old('description') }}" class="input">
            </div>
            <button type="submit" class="btn btn-gold w-full"><x-icon name="plus" class="h-4 w-4" /> Add category</button>
        </form>
    </div>
</div>
@endsection
