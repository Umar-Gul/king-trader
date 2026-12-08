@extends('print.layout')
@section('title', $sale->invoice_no)
@section('back', route('sales.show', $sale))
@section('doc_title', 'SALES INVOICE')
@section('doc_meta')
    <p><strong>{{ $sale->invoice_no }}</strong></p>
    <p>Date: {{ $sale->invoice_date->format('d M Y') }}</p>
    @if ($sale->due_date)<p>Due: {{ $sale->due_date->format('d M Y') }}</p>@endif
@endsection
@section('stamp')
    @if ($sale->isVoid())<div class="stamp">CANCELLED</div>@endif
@endsection

@section('body')
<div class="meta">
    <div class="box">
        <h3>Bill to</h3>
        <p><strong>{{ $sale->customer->name }}</strong></p>
        @if ($sale->customer->address)<p>{{ $sale->customer->address }}</p>@endif
        @if ($sale->customer->city)<p>{{ $sale->customer->city }}</p>@endif
        @if ($sale->customer->phone)<p>Tel: {{ $sale->customer->phone }}</p>@endif
    </div>
    <div class="box">
        <h3>Payment</h3>
        <p>{{ $sale->paid >= $sale->total ? 'Paid in full' : ((float) $sale->paid > 0 ? 'Partly paid' : 'On credit') }}</p>
        @if ($sale->customer->credit_days > 0)<p>Terms: Net {{ $sale->customer->credit_days }} days</p>@endif
        <p>Served by: {{ $sale->user?->name ?? '—' }}</p>
    </div>
</div>

<table>
    <thead><tr><th>#</th><th>Product</th><th>Batch</th><th>Expiry</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Amount</th></tr></thead>
    <tbody>
    @foreach ($sale->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->product->name }}<br><small style="color:#64748b">{{ $item->product->sku }}</small></td>
            <td>{{ $item->batch->batch_no }}</td>
            <td>{{ $item->batch->expiry_date?->format('M Y') ?? '—' }}</td>
            <td class="r">{{ number_format($item->quantity) }} {{ $item->product->unit }}</td>
            <td class="r">{{ number_format($item->unit_price, 2) }}</td>
            <td class="r">{{ number_format($item->total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="totals">
    <div><span>Subtotal</span><span>{{ config('kingtrader.currency') }} {{ number_format($sale->subtotal, 2) }}</span></div>
    @if ((float) $sale->discount > 0)<div><span>Discount</span><span>- {{ number_format($sale->discount, 2) }}</span></div>@endif
    <div class="grand"><span>Total</span><span>{{ config('kingtrader.currency') }} {{ number_format($sale->total, 2) }}</span></div>
    <div><span>Paid</span><span>{{ number_format($sale->paid, 2) }}</span></div>
    @if ((float) $sale->returned > 0)<div><span>Returns credited</span><span>- {{ number_format($sale->returned, 2) }}</span></div>@endif
    <div class="due"><span>Balance due on this invoice</span><span>{{ number_format(max($sale->due, 0), 2) }}</span></div>
</div>

@if ($sale->notes)<p class="note"><strong>Note:</strong> {{ $sale->notes }}</p>@endif
@endsection
