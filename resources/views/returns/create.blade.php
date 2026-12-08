@php
    $isSale = $kind === 'sale';
    $base = $isSale ? 'sale-returns' : 'purchase-returns';
    $party = $isSale ? $doc->customer : $doc->supplier;
    $refundable = max(round((float) $doc->paid - (float) $doc->refunded, 2), 0);
@endphp
@extends('layouts.app')
@section('title', $isSale ? 'Sales return' : 'Purchase return')

@section('content')
<x-page-header :title="($isSale ? 'Return against ' : 'Return to supplier against ') . $doc->invoice_no" :subtitle="$party->name . ' · ' . $doc->invoice_date->format('d M Y')">
    <a href="{{ route($isSale ? 'sales.show' : 'purchases.show', $doc) }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back to invoice</a>
</x-page-header>

<form method="POST" action="{{ route($base . '.store') }}" class="space-y-6">
    @csrf
    <input type="hidden" name="{{ $isSale ? 'sale_id' : 'purchase_id' }}" value="{{ $doc->id }}">

    <div class="card overflow-hidden">
        <div class="card-header"><h2 class="card-title">Quantity to return</h2></div>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Product</th><th>Batch</th><th class="num">{{ $isSale ? 'Sold' : 'Bought' }}</th><th class="num">Already returned</th><th class="num">{{ $isSale ? 'Price' : 'Cost' }}</th><th class="num">Return qty</th></tr></thead>
                <tbody>
                @foreach ($items as $item)
                    @php $batchNo = $isSale ? $item->batch->batch_no : $item->batch_no; @endphp
                    <tr>
                        <td class="font-medium">{{ $item->product->name }}</td>
                        <td>{{ $batchNo }}</td>
                        <td class="num">{{ number_format($item->quantity) }}</td>
                        <td class="num">{{ number_format($item->returned_qty) }}</td>
                        <td class="num">{{ number_format($isSale ? $item->unit_price : $item->unit_cost, 2) }}</td>
                        <td class="num">
                            @if ($item->returnable > 0)
                                <input type="number" min="0" max="{{ $item->returnable }}" name="qty[{{ $item->id }}]" value="{{ old('qty.' . $item->id, 0) }}" class="input ml-auto w-24 text-right">
                            @else
                                <span class="text-slate-400">Fully returned</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-body grid max-w-3xl gap-4 sm:grid-cols-2">
        <div>
            <label for="return_date" class="label">Return date</label>
            <input id="return_date" name="return_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('return_date', today()->toDateString()) }}" required class="input">
        </div>
        <div>
            <label for="refund_amount" class="label">Cash {{ $isSale ? 'refunded to the customer' : 'received from the supplier' }}</label>
            <input id="refund_amount" name="refund_amount" type="number" step="0.01" min="0" value="{{ old('refund_amount', '0') }}" class="input">
            <p class="hint">Leave at 0 to credit the full value to the {{ $isSale ? 'customer' : 'supplier' }}'s account. Up to {{ number_format($refundable, 2) }} can be paid back in cash (the amount paid on this invoice).</p>
        </div>
        <div class="sm:col-span-2">
            <label for="notes" class="label">Reason</label>
            <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255" placeholder="Damaged, wrong item, near expiry..." class="input">
        </div>
        <div class="flex gap-2 sm:col-span-2">
            <button type="submit" class="btn btn-gold">Post return</button>
            <a href="{{ route($isSale ? 'sales.show' : 'purchases.show', $doc) }}" class="btn btn-outline">Cancel</a>
        </div>
    </div>
</form>
@endsection
