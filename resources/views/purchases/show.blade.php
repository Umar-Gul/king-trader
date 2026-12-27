@extends('layouts.app')
@section('title', $purchase->invoice_no)

@section('content')
<x-page-header :title="$purchase->invoice_no" :subtitle="$purchase->supplier->name . ' · ' . $purchase->invoice_date->format('d M Y')">
    <a href="{{ route('purchases.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
    <a href="{{ route('purchases.print', $purchase) }}" target="_blank" class="btn btn-primary">Print</a>
    @if (! $purchase->isVoid() && auth()->user()->hasPermission('sales'))
        <a href="{{ route('sales.create', ['from_purchase' => $purchase->id]) }}" class="btn btn-gold">Sale all</a>
    @endif
    @if (! $purchase->isVoid() && auth()->user()->hasPermission('returns'))
        <a href="{{ route('purchase-returns.create', ['purchase' => $purchase->id]) }}" class="btn btn-outline"><x-icon name="swap" class="h-4 w-4" /> Return items</a>
    @endif
    @if (! $purchase->isVoid() && auth()->user()->hasPermission('payments') && $purchase->supplier->balance > 0)
        <a href="{{ route('payments.create', ['type' => 'payment', 'party' => $purchase->supplier_id]) }}" class="btn btn-gold"><x-icon name="cash" class="h-4 w-4" /> Pay supplier</a>
    @endif
</x-page-header>

@if ($purchase->isVoid())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        Cancelled {{ $purchase->voided_at?->format('d M Y, H:i') }}. Reason: {{ $purchase->void_reason }}
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card title="Invoice total" :money="$purchase->total" icon="truck" tone="navy" />
    <x-stat-card title="Paid" :money="max((float) $purchase->paid - (float) $purchase->refunded, 0)" icon="cash" tone="green" />
    <x-stat-card title="Returns credited" :money="$purchase->returned" icon="swap" tone="amber" />
    <x-stat-card title="Still payable on invoice" :money="$purchase->isVoid() ? 0 : max($purchase->due, 0)" icon="alert" :tone="$purchase->due > 0 && ! $purchase->isVoid() ? 'red' : 'green'" />
</div>

<div class="card mt-6 overflow-hidden">
    <div class="card-header"><h2 class="card-title">Items received</h2></div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="num">Qty</th><th class="num">Cost</th><th class="num">Amount</th><th class="num">Returned</th></tr></thead>
            <tbody>
            @foreach ($purchase->items as $item)
                <tr>
                    <td><a href="{{ route('products.show', $item->product_id) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $item->product->name }}</a></td>
                    <td>{{ $item->batch_no }}</td>
                    <td>{{ $item->expiry_date?->format('d M Y') ?? '—' }}</td>
                    <td class="num">{{ number_format($item->quantity) }} {{ $item->product->unit }}</td>
                    <td class="num">{{ number_format($item->unit_cost, 2) }}</td>
                    <td class="num">{{ number_format($item->total, 2) }}</td>
                    <td class="num">{{ $item->returned_qty ?: '—' }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="5" class="px-4 py-2 text-right text-slate-500">Subtotal</td><td class="num px-4 py-2">{{ number_format($purchase->subtotal, 2) }}</td><td></td></tr>
                @if ((float) $purchase->discount > 0)<tr><td colspan="5" class="px-4 py-2 text-right text-slate-500">Discount</td><td class="num px-4 py-2">- {{ number_format($purchase->discount, 2) }}</td><td></td></tr>@endif
                <tr><td colspan="5" class="px-4 py-2 text-right font-semibold">Total</td><td class="num px-4 py-2 font-semibold">{{ number_format($purchase->total, 2) }}</td><td></td></tr>
            </tfoot>
        </table>
    </div>
</div>

@if ($purchase->payments->isNotEmpty() || $purchase->returns->isNotEmpty())
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="card-header"><h2 class="card-title">Payments made with this invoice</h2></div>
        <table class="tbl"><tbody>
        @forelse ($purchase->payments as $p)
            <tr class="{{ $p->isVoid() ? 'opacity-50' : '' }}"><td><a href="{{ route('payments.show', $p) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $p->voucher_no }}</a></td><td>{{ $p->method_label }}</td><td class="num"><x-money :value="$p->amount" /></td></tr>
        @empty
            <tr><td class="py-6 text-center text-slate-500">Nothing was paid at the time of purchase.</td></tr>
        @endforelse
        </tbody></table>
    </div>
    <div class="card overflow-hidden">
        <div class="card-header"><h2 class="card-title">Returns</h2></div>
        <table class="tbl"><tbody>
        @forelse ($purchase->returns as $r)
            <tr><td><a href="{{ route('purchase-returns.show', $r) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $r->return_no }}</a></td><td>{{ $r->return_date->format('d M Y') }}</td><td class="num"><x-money :value="$r->total" /></td></tr>
        @empty
            <tr><td class="py-6 text-center text-slate-500">No returns.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</div>
@endif

@if (! $purchase->isVoid() && auth()->user()->isAdmin())
<details class="card mt-6">
    <summary class="cursor-pointer px-5 py-3.5 text-sm font-semibold text-slate-700">Change purchase date (administrator)</summary>
    <form method="POST" action="{{ route('purchases.date', $purchase) }}" class="card-body flex flex-wrap items-end gap-3 border-t border-slate-200">
        @csrf
        <div><label for="invoice_date" class="label">Correct date</label><input id="invoice_date" type="date" name="invoice_date" value="{{ $purchase->invoice_date->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required class="input"></div>
        <button type="submit" class="btn btn-outline">Save date</button>
    </form>
</details>
@endif
@if (! $purchase->isVoid() && auth()->user()->isAdmin() && $purchase->returns->isEmpty())
<details class="card mt-6">
    <summary class="cursor-pointer px-5 py-3.5 text-sm font-semibold text-red-700">Cancel this purchase (administrator)</summary>
    <form method="POST" action="{{ route('purchases.void', $purchase) }}" data-confirm="Cancel and delete {{ $purchase->invoice_no }}? The stock is removed again, the supplier balance is reversed, and the purchase and its items are deleted. Supplier payments are kept." class="card-body flex flex-wrap items-end gap-3 border-t border-slate-200">
        @csrf
        <div class="grow"><label for="reason" class="label">Reason</label><input id="reason" name="reason" required maxlength="255" class="input"></div>
        <button type="submit" class="btn btn-danger">Cancel purchase</button>
    </form>
    <p class="px-5 pb-4 text-xs text-slate-500">Only possible while all of this purchase's stock is still on the shelf. If part of it was sold, use a return instead.</p>
</details>
@endif
@if ($purchase->isVoid() && auth()->user()->isAdmin())
<details class="card mt-6">
    <summary class="cursor-pointer px-5 py-3.5 text-sm font-semibold text-red-700">Delete this cancelled purchase (administrator)</summary>
    @if ($purchase->returns->isNotEmpty() || $hasPaymentAllocations)
        <div class="card-body border-t border-slate-200">
            <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <p class="font-semibold">This purchase cannot be deleted.</p>
                @if ($purchase->returns->isNotEmpty())
                    <p class="mt-1">It has purchase returns linked to it. Those records must stay for the accounts.</p>
                @endif
                @if ($hasPaymentAllocations)
                    <p class="mt-1">It has payment allocations linked to it. Those records must stay for the accounts.</p>
                @endif
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('purchases.destroy', $purchase) }}" data-confirm="Delete {{ $purchase->invoice_no }}? Its item lines are permanently removed. Supplier payments and products are kept." class="card-body flex flex-wrap items-center gap-3 border-t border-slate-200">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Delete purchase</button>
        </form>
        <p class="px-5 pb-4 text-xs text-slate-500">Permanently removes this purchase and its item lines. Supplier payments stay on record; products stay in the catalogue.</p>
    @endif
</details>
@endif
@endsection
