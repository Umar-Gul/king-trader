@php
    $isSale = $kind === 'sale';
    $doc = $isSale ? $return->sale : $return->purchase;
    $party = $isSale ? $return->customer : $return->supplier;
@endphp
@extends('print.layout')
@section('title', $return->return_no)
@section('back', $isSale ? route('sale-returns.index') : route('purchase-returns.index'))
@section('doc_title', $isSale ? 'SALES RETURN (CREDIT NOTE)' : 'PURCHASE RETURN (DEBIT NOTE)')
@section('doc_meta')
    <p><strong>{{ $return->return_no }}</strong></p>
    <p>Date: {{ $return->return_date->format('d M Y') }}</p>
    <p>Against: {{ $doc->invoice_no }}</p>
@endsection

@section('body')
<div class="meta">
    <div class="box">
        <h3>{{ $isSale ? 'Customer' : 'Supplier' }}</h3>
        <p><strong>{{ $party->name }}</strong></p>
        @if ($party->phone)<p>Tel: {{ $party->phone }}</p>@endif
    </div>
    <div class="box">
        <h3>Settlement</h3>
        <p>Credited to account: {{ config('kingtrader.currency') }} {{ number_format($return->total - $return->refund_amount, 2) }}</p>
        <p>Cash {{ $isSale ? 'refunded' : 'received back' }}: {{ config('kingtrader.currency') }} {{ number_format($return->refund_amount, 2) }}</p>
        <p>Entered by: {{ $return->user?->name ?? '—' }}</p>
    </div>
</div>

<table>
    <thead><tr><th>#</th><th>Product</th><th>Batch</th><th class="r">Qty</th><th class="r">{{ $isSale ? 'Rate' : 'Cost' }}</th><th class="r">Credit</th></tr></thead>
    <tbody>
    @foreach ($return->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->product->name }}</td>
            <td>{{ $item->batch->batch_no }}</td>
            <td class="r">{{ number_format($item->quantity) }} {{ $item->product->unit }}</td>
            <td class="r">{{ number_format($isSale ? $item->unit_price : $item->unit_cost, 2) }}</td>
            <td class="r">{{ number_format($item->total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="totals">
    <div class="grand"><span>Return value</span><span>{{ config('kingtrader.currency') }} {{ number_format($return->total, 2) }}</span></div>
</div>
@if ($return->notes)<p class="note"><strong>Note:</strong> {{ $return->notes }}</p>@endif
@endsection
