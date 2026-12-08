@extends('layouts.app')
@section('title', 'Products')

@section('content')
<x-page-header title="Products" subtitle="Medicines and surgical items with live stock.">
    <a href="{{ route('products.import') }}" class="btn btn-outline">Import CSV</a>
    <a href="{{ route('products.create') }}" class="btn btn-gold"><x-icon name="plus" class="h-4 w-4" /> Add product</a>
</x-page-header>

<form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-4">
    <div class="sm:col-span-2">
        <label for="q" class="label">Search</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Name, SKU or manufacturer" class="input">
    </div>
    <div>
        <label for="category" class="label">Category</label>
        <select id="category" name="category" class="input">
            <option value="">All categories</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="status" class="label">Show</label>
        <select id="status" name="status" class="input">
            <option value="">All products</option>
            <option value="low" @selected(request('status') === 'low')>Low stock</option>
            <option value="out" @selected(request('status') === 'out')>Out of stock</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        </select>
    </div>
    <div class="flex gap-2 sm:col-span-4">
        <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Filter</button>
        <a href="{{ route('products.index') }}" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Product</th><th>Category</th><th class="num">Cost</th><th class="num">Wholesale</th><th class="num">Stock</th><th>Status</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>
                        <a href="{{ route('products.show', $p) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $p->name }}</a>
                        <div class="text-xs text-slate-500">{{ $p->sku }}@if ($p->manufacturer) · {{ $p->manufacturer }}@endif</div>
                    </td>
                    <td>{{ $p->category->name }}</td>
                    <td class="num">{{ number_format($p->purchase_price, 2) }}</td>
                    <td class="num">{{ number_format($p->wholesale_price, 2) }}</td>
                    <td class="num">@include('products._stock', ['product' => $p])</td>
                    <td><span class="badge {{ $p->is_active ? 'badge-green' : 'badge-gray' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="num whitespace-nowrap">
                        <a href="{{ route('products.show', $p) }}" class="btn btn-outline btn-sm"><x-icon name="eye" class="h-4 w-4" /> View</a>
                        <a href="{{ route('products.edit', $p) }}" class="btn btn-outline btn-sm"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                        <form method="POST" action="{{ route('products.destroy', $p) }}" data-confirm="Delete '{{ $p->name }}'? Products with stock history cannot be deleted." class="inline">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-slate-500">No products match. <a href="{{ route('products.create') }}" class="font-medium text-navy-700 underline">Add a product</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())
        <div class="border-t border-slate-200 p-4">{{ $products->links() }}</div>
    @endif
</div>
@endsection
