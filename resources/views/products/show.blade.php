@extends('layouts.app')
@section('title', $product->name)

@section('content')
<x-page-header :title="$product->name" :subtitle="$product->sku . ' · ' . $product->category->name">
    <a href="{{ route('products.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
    @if (auth()->user()->hasPermission('inventory'))
        <a href="{{ route('inventory.create', ['product' => $product->id]) }}" class="btn btn-gold"><x-icon name="plus" class="h-4 w-4" /> Add stock</a>
    @endif
    <a href="{{ route('products.edit', $product) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
</x-page-header>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card title="Total stock" :value="number_format($product->stock) . ' ' . $product->unit" icon="archive" tone="navy" />
    <x-stat-card title="Purchase price" :money="$product->purchase_price" icon="cash" tone="gold" />
    <x-stat-card title="Wholesale price" :money="$product->wholesale_price" icon="cart" tone="green" />
    <x-stat-card title="Low-stock alert at" :value="$product->reorder_level ?: 'Not set'" icon="alert" tone="amber" />
</div>

<div class="card mt-6 overflow-hidden">
    <div class="card-header"><h2 class="card-title">Batches</h2></div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Batch</th><th>Expiry</th><th class="num">Quantity</th><th class="num">Cost</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($batches as $b)
                <tr class="{{ $b->quantity === 0 ? 'opacity-60' : '' }}">
                    <td class="font-medium">{{ $b->batch_no }}</td>
                    <td>@include('inventory._expiry', ['batch' => $b])</td>
                    <td class="num">{{ number_format($b->quantity) }}</td>
                    <td class="num">{{ number_format($b->purchase_price, 2) }}</td>
                    <td class="num">
                        @if (auth()->user()->hasPermission('inventory'))
                            <a href="{{ route('inventory.adjust', $b) }}" class="btn btn-outline btn-sm"><x-icon name="swap" class="h-4 w-4" /> Adjust</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No stock recorded for this product yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-6 overflow-hidden">
    <div class="card-header"><h2 class="card-title">Recent stock movements</h2></div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Date</th><th>Type</th><th>Batch</th><th class="num">Quantity</th><th class="num">Batch balance</th><th>Note</th><th>By</th></tr></thead>
            <tbody>
            @forelse ($movements as $m)
                <tr>
                    <td class="whitespace-nowrap text-slate-500">{{ $m->created_at->format('d M Y, H:i') }}</td>
                    <td>{{ $m->label }}</td>
                    <td>{{ $m->batch?->batch_no }}</td>
                    <td class="num {{ $m->quantity < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ number_format($m->quantity) }}</td>
                    <td class="num">{{ number_format($m->quantity_after) }}</td>
                    <td class="text-slate-500">{{ $m->notes }}</td>
                    <td class="text-slate-500">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-500">No movements yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
