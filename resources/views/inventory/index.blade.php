@extends('layouts.app')
@section('title', 'Stock & batches')

@section('content')
<x-page-header title="Stock & batches" subtitle="Every batch with its expiry date and quantity.">
    <a href="{{ route('inventory.movements') }}" class="btn btn-outline"><x-icon name="swap" class="h-4 w-4" /> Stock movements</a>
    <a href="{{ route('inventory.create') }}" class="btn btn-gold"><x-icon name="plus" class="h-4 w-4" /> Add stock</a>
</x-page-header>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card title="Stock value at cost" :money="$stockValue" icon="archive" tone="green" />
    <x-stat-card title="Expired batches in stock" :value="$expiredCount" icon="clock" tone="red" :href="route('inventory.index', ['status' => 'expired'])" />
    <x-stat-card title="Expiring soon" :value="$nearCount" icon="clock" tone="amber" :href="route('inventory.index', ['status' => 'near'])" />
    <x-stat-card title="Low stock products" :value="$lowCount" icon="alert" tone="amber" :href="route('products.index', ['status' => 'low'])" />
</div>

<form method="GET" class="card card-body my-4 grid gap-3 sm:grid-cols-3">
    <div class="sm:col-span-2">
        <label for="q" class="label">Search</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Product, SKU or batch number" class="input">
    </div>
    <div>
        <label for="status" class="label">Show</label>
        <select id="status" name="status" class="input">
            <option value="instock" @selected($status === 'instock')>Batches in stock</option>
            <option value="near" @selected($status === 'near')>Expiring soon</option>
            <option value="expired" @selected($status === 'expired')>Expired (still in stock)</option>
            <option value="empty" @selected($status === 'empty')>Empty batches</option>
            <option value="all" @selected($status === 'all')>All batches</option>
        </select>
    </div>
    <div class="flex gap-2 sm:col-span-3">
        <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Filter</button>
        <a href="{{ route('inventory.index') }}" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="num">Quantity</th><th class="num">Cost</th><th class="num">Value</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($batches as $b)
                <tr>
                    <td>
                        <a href="{{ route('products.show', $b->product_id) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $b->product->name }}</a>
                        <div class="text-xs text-slate-500">{{ $b->product->sku }} · {{ $b->product->category->name }}</div>
                    </td>
                    <td>{{ $b->batch_no }}</td>
                    <td>@include('inventory._expiry', ['batch' => $b])</td>
                    <td class="num">{{ number_format($b->quantity) }} {{ $b->product->unit }}</td>
                    <td class="num">{{ number_format($b->purchase_price, 2) }}</td>
                    <td class="num">{{ number_format($b->quantity * $b->purchase_price, 2) }}</td>
                    <td class="num"><a href="{{ route('inventory.adjust', $b) }}" class="btn btn-outline btn-sm"><x-icon name="swap" class="h-4 w-4" /> Adjust</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-slate-500">No batches match this filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($batches->hasPages())
        <div class="border-t border-slate-200 p-4">{{ $batches->links() }}</div>
    @endif
</div>
@endsection
