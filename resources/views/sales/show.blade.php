@extends('layouts.app')
@section('title', $sale->invoice_no)

@section('content')
<x-page-header :title="$sale->invoice_no" :subtitle="$sale->customer->name . ' · ' . $sale->invoice_date->format('d M Y')">
    <a href="{{ route('sales.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
    <a href="{{ route('sales.print', $sale) }}" target="_blank" class="btn btn-primary">Print invoice</a>
    @if (! $sale->isVoid() && auth()->user()->hasPermission('returns'))
        <a href="{{ route('sale-returns.create', ['sale' => $sale->id]) }}" class="btn btn-outline"><x-icon name="swap" class="h-4 w-4" /> Return items</a>
    @endif
    @if (! $sale->isVoid() && auth()->user()->hasPermission('payments') && $sale->customer->balance > 0)
        <a href="{{ route('payments.create', ['type' => 'receipt', 'party' => $sale->customer_id]) }}" class="btn btn-gold"><x-icon name="cash" class="h-4 w-4" /> Receive payment</a>
    @endif
</x-page-header>

@if ($sale->isVoid())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        Cancelled {{ $sale->voided_at?->format('d M Y, H:i') }}. Reason: {{ $sale->void_reason }}
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card title="Invoice total" :money="$sale->total" icon="cart" tone="navy" />
    <x-stat-card title="Paid" :money="$sale->paid" icon="cash" tone="green" />
    <x-stat-card title="Returns credited" :money="$sale->returned" icon="swap" tone="amber" />
    <x-stat-card title="Still due on invoice" :money="$sale->isVoid() ? 0 : max($sale->due, 0)" icon="alert" :tone="$sale->due > 0 && ! $sale->isVoid() ? 'red' : 'green'" />
</div>

<div class="card mt-6 overflow-hidden">
    <div class="card-header"><h2 class="card-title">Items</h2></div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th><th class="num">Returned</th></tr></thead>
            <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td><a href="{{ route('products.show', $item->product_id) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $item->product->name }}</a></td>
                    <td>{{ $item->batch->batch_no }}</td>
                    <td>{{ $item->batch->expiry_date?->format('d M Y') ?? '—' }}</td>
                    <td class="num">{{ number_format($item->quantity) }} {{ $item->product->unit }}</td>
                    <td class="num">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="num">{{ number_format($item->total, 2) }}</td>
                    <td class="num">{{ $item->returned_qty ?: '—' }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="5" class="px-4 py-2 text-right text-slate-500">Subtotal</td><td class="num px-4 py-2">{{ number_format($sale->subtotal, 2) }}</td><td></td></tr>
                @if ((float) $sale->discount > 0)<tr><td colspan="5" class="px-4 py-2 text-right text-slate-500">Discount</td><td class="num px-4 py-2">- {{ number_format($sale->discount, 2) }}</td><td></td></tr>@endif
                <tr><td colspan="5" class="px-4 py-2 text-right font-semibold">Total</td><td class="num px-4 py-2 font-semibold">{{ number_format($sale->total, 2) }}</td><td></td></tr>
            </tfoot>
        </table>
    </div>
</div>

@if ($sale->payments->isNotEmpty() || $sale->returns->isNotEmpty())
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="card-header"><h2 class="card-title">Payments taken with this invoice</h2></div>
        <table class="tbl"><tbody>
        @forelse ($sale->payments as $p)
            <tr class="{{ $p->isVoid() ? 'opacity-50' : '' }}"><td><a href="{{ route('payments.show', $p) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $p->voucher_no }}</a></td><td>{{ $p->method_label }}</td><td class="num"><x-money :value="$p->amount" /></td></tr>
        @empty
            <tr><td class="py-6 text-center text-slate-500">Nothing was paid at the time of sale.</td></tr>
        @endforelse
        </tbody></table>
    </div>
    <div class="card overflow-hidden">
        <div class="card-header"><h2 class="card-title">Returns</h2></div>
        <table class="tbl"><tbody>
        @forelse ($sale->returns as $r)
            <tr><td><a href="{{ route('sale-returns.show', $r) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $r->return_no }}</a></td><td>{{ $r->return_date->format('d M Y') }}</td><td class="num"><x-money :value="$r->total" /></td></tr>
        @empty
            <tr><td class="py-6 text-center text-slate-500">No returns.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</div>
@endif

@if (! $sale->isVoid() && auth()->user()->isAdmin() && $sale->returns->isEmpty())
<details class="card mt-6">
    <summary class="cursor-pointer px-5 py-3.5 text-sm font-semibold text-red-700">Cancel this invoice (administrator)</summary>
    <form method="POST" action="{{ route('sales.void', $sale) }}" data-confirm="Cancel {{ $sale->invoice_no }}? Stock returns to its batches and the customer balance is reversed." class="card-body flex flex-wrap items-end gap-3 border-t border-slate-200">
        @csrf
        <div class="grow"><label for="reason" class="label">Reason</label><input id="reason" name="reason" required maxlength="255" class="input"></div>
        <button type="submit" class="btn btn-danger">Cancel invoice</button>
    </form>
</details>
@endif
@endsection
