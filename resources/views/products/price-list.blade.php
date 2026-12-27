@extends('layouts.app')
@section('title', 'Price list')

@section('content')
<x-page-header title="Price list" subtitle="Wholesale prices and current stock. Change a price in the box, then press Save prices.">
    <a href="{{ route('price-list.export', request()->query()) }}" class="btn btn-outline print:hidden">Download Excel (CSV)</a>
    <a href="{{ route('price-list.print', request()->query()) }}" target="_blank" rel="noopener" class="btn btn-outline print:hidden">Printable A4 page</a>
</x-page-header>

<form method="GET" class="card card-body mb-4 grid items-end gap-3 sm:grid-cols-4 print:hidden">
    <div class="sm:col-span-2">
        <label for="q" class="label">Search</label>
        <input id="q" name="q" value="{{ $filters['q'] }}" placeholder="Product name or SKU" class="input">
    </div>
    <div>
        <label for="category" class="label">Category</label>
        <select id="category" name="category" class="input">
            <option value="">All categories</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected($filters['category'] === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <label class="flex items-center gap-2 pb-2 text-sm">
        <input type="checkbox" name="order" value="1" class="rounded border-slate-300" @checked($filters['order'])> Only items to order
    </label>
    <div class="flex flex-wrap gap-2 sm:col-span-4">
        <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Show</button>
        <a href="{{ route('price-list.index') }}" class="btn btn-outline">Reset</a>
        <p class="self-center text-xs text-slate-500">"Only items to order" shows products that are out of stock or at or below their alert level.</p>
    </div>
</form>

<form method="POST" action="{{ route('price-list.update') }}" id="price-form" class="card overflow-hidden">
    @csrf
    @method('PUT')

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
        <p class="text-sm text-slate-500">
            {{ $rows->total() }} {{ \Illuminate\Support\Str::plural('product', $rows->total()) }}
            <span class="hidden text-amber-700" id="changed-note"></span>
        </p>
        <button type="submit" class="btn btn-gold">Save prices</button>
    </div>

    <div class="overflow-x-auto">
        <table class="tbl" id="price-table">
            <thead>
                <tr>
                    <th class="w-16">S.No</th>
                    <th>Product</th>
                    <th>Unit</th>
                    <th class="num">Wholesale price (Rs)</th>
                    <th class="num">Current stock</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $i => $p)
                @php
                    $stock = (int) ($p->batches_sum_quantity ?? 0);
                    $low = $stock === 0 || ($p->reorder_level > 0 && $stock <= $p->reorder_level);
                    $price = number_format((float) $p->wholesale_price, 2, '.', '');
                @endphp
                <tr>
                    <td>{{ $rows->firstItem() + $i }}</td>
                    <td>
                        <div class="font-medium text-navy-800">{{ $p->name }}</div>
                        <div class="text-xs text-slate-500">{{ $p->sku }} · {{ $p->category->name }}</div>
                    </td>
                    <td>{{ $p->unit }}</td>
                    <td class="num">
                        <label class="sr-only" for="price-{{ $p->id }}">Wholesale price for {{ $p->name }}</label>
                        <input id="price-{{ $p->id }}" type="number" name="prices[{{ $p->id }}]" value="{{ $price }}"
                               min="0" step="0.01" inputmode="decimal" class="input w-32 text-right" data-original="{{ $price }}">
                    </td>
                    <td class="num">
                        <span class="badge {{ $stock === 0 ? 'badge-red' : ($low ? 'badge-amber' : 'badge-gray') }}">{{ number_format($stock) }} {{ $p->unit }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center">
                        <p class="font-medium text-slate-700">No products match these filters</p>
                        <p class="mt-1 text-sm text-slate-500">Try a different search, or use Reset.</p>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if ($rows->hasPages())
        <div class="border-t border-slate-200 p-4 print:hidden">{{ $rows->links() }}</div>
    @endif
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var inputs = document.querySelectorAll('#price-table input[type="number"]');
        var note = document.getElementById('changed-note');

        function refresh() {
            var changed = 0;
            inputs.forEach(function (input) {
                var isChanged = input.value !== '' && input.value !== input.dataset.original;
                input.classList.toggle('border-amber-500', isChanged);
                input.classList.toggle('bg-amber-50', isChanged);
                if (isChanged) changed++;
            });
            if (note) {
                note.textContent = changed ? ' · ' + changed + ' changed, not saved yet' : '';
                note.classList.toggle('hidden', changed === 0);
            }
        }

        inputs.forEach(function (input) { input.addEventListener('input', refresh); });
        var saving = false;
        window.addEventListener('beforeunload', function (e) {
            var dirty = Array.prototype.some.call(inputs, function (i) {
                return i.value !== '' && i.value !== i.dataset.original;
            });
            if (dirty && !saving) { e.preventDefault(); e.returnValue = ''; }
        });
        document.getElementById('price-form').addEventListener('submit', function () {
            saving = true;
        });
    });
</script>
@endsection
