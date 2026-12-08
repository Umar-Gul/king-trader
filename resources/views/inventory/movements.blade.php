@extends('layouts.app')
@section('title', 'Stock movements')

@section('content')
<x-page-header title="Stock movements" subtitle="A permanent record of every change to stock.">
    <a href="{{ route('inventory.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Stock & batches</a>
</x-page-header>

<form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-3">
    <div class="sm:col-span-2">
        <label for="q" class="label">Product</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Product name or SKU" class="input">
    </div>
    <div>
        <label for="type" class="label">Type</label>
        <select id="type" name="type" class="input">
            <option value="">All types</option>
            @foreach (\App\Models\StockMovement::LABELS as $key => $text)
                <option value="{{ $key }}" @selected(request('type') === $key)>{{ $text }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex gap-2 sm:col-span-3">
        <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Filter</button>
        <a href="{{ route('inventory.movements') }}" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Date</th><th>Product</th><th>Batch</th><th>Type</th><th class="num">Quantity</th><th class="num">Batch balance</th><th>Note</th><th>By</th></tr></thead>
            <tbody>
            @forelse ($movements as $m)
                <tr>
                    <td class="whitespace-nowrap text-slate-500">{{ $m->created_at->format('d M Y, H:i') }}</td>
                    <td class="font-medium">{{ $m->product->name }}</td>
                    <td>{{ $m->batch?->batch_no }}</td>
                    <td>{{ $m->label }}</td>
                    <td class="num {{ $m->quantity < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ number_format($m->quantity) }}</td>
                    <td class="num">{{ number_format($m->quantity_after) }}</td>
                    <td class="text-slate-500">{{ $m->notes }}</td>
                    <td class="text-slate-500">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center text-slate-500">No movements found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($movements->hasPages())
        <div class="border-t border-slate-200 p-4">{{ $movements->links() }}</div>
    @endif
</div>
@endsection
