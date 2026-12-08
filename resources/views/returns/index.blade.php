@php
    $isSale = $kind === 'sale';
    $base = $isSale ? 'sale-returns' : 'purchase-returns';
@endphp
@extends('layouts.app')
@section('title', $isSale ? 'Sales returns' : 'Purchase returns')

@section('content')
<x-page-header :title="$isSale ? 'Sales returns' : 'Purchase returns'" :subtitle="$isSale ? 'Goods customers sent back. Start a return from the sales invoice.' : 'Goods sent back to suppliers. Start a return from the purchase invoice.'">
    <a href="{{ route($isSale ? 'sales.index' : 'purchases.index') }}" class="btn btn-gold">Find an invoice to return against</a>
</x-page-header>

<form method="GET" class="card card-body mb-4 flex flex-wrap items-end gap-3">
    <div class="grow">
        <label for="q" class="label">Search</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Return number or {{ $isSale ? 'customer' : 'supplier' }}" class="input">
    </div>
    <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Filter</button>
    <a href="{{ route($base . '.index') }}" class="btn btn-outline">Reset</a>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Return</th><th>Date</th><th>Invoice</th><th>{{ $isSale ? 'Customer' : 'Supplier' }}</th><th class="num">Value</th><th class="num">Cash {{ $isSale ? 'refunded' : 'received' }}</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($returns as $r)
                @php $doc = $isSale ? $r->sale : $r->purchase; $party = $isSale ? $r->customer : $r->supplier; @endphp
                <tr>
                    <td><a href="{{ route($base . '.show', $r) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $r->return_no }}</a></td>
                    <td class="whitespace-nowrap">{{ $r->return_date->format('d M Y') }}</td>
                    <td><a href="{{ route($isSale ? 'sales.show' : 'purchases.show', $doc) }}" class="text-navy-700 hover:text-gold-600">{{ $doc->invoice_no }}</a></td>
                    <td>{{ $party->name }}</td>
                    <td class="num"><x-money :value="$r->total" /></td>
                    <td class="num"><x-money :value="$r->refund_amount" /></td>
                    <td class="num"><a href="{{ route($base . '.show', $r) }}" class="btn btn-outline btn-sm"><x-icon name="eye" class="h-4 w-4" /> Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-slate-500">No returns recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($returns->hasPages())<div class="border-t border-slate-200 p-4">{{ $returns->links() }}</div>@endif
</div>
@endsection
