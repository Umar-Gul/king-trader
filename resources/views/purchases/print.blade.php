@extends('print.layout')
@section('title', $purchase->invoice_no)
@section('back', route('purchases.show', $purchase))
@section('doc_title', 'PURCHASE INVOICE')
@section('doc_meta')
    <p><strong>{{ $purchase->invoice_no }}</strong></p>
    <p>Date: {{ $purchase->invoice_date->format('d M Y') }}</p>
    @if ($purchase->supplier_ref)<p>Supplier ref: {{ $purchase->supplier_ref }}</p>@endif
    @if ($purchase->due_date)<p>Due: {{ $purchase->due_date->format('d M Y') }}</p>@endif
@endsection
@section('stamp')
    @if ($purchase->isVoid())<div class="stamp">CANCELLED</div>@endif
@endsection

@section('body')
<div class="meta">
    <div class="box">
        <h3>Supplier</h3>
        <p><strong>{{ $purchase->supplier->name }}</strong></p>
        @if ($purchase->supplier->address)<p>{{ $purchase->supplier->address }}</p>@endif
        @if ($purchase->supplier->phone)<p>Tel: {{ $purchase->supplier->phone }}</p>@endif
    </div>
    <div class="box">
        <h3>Payment</h3>
        <p>{{ $purchase->paid >= $purchase->total ? 'Paid in full' : ((float) $purchase->paid > 0 ? 'Partly paid' : 'On credit') }}</p>
        <p>Received by: {{ $purchase->user?->name ?? '—' }}</p>
    </div>
</div>

<table>
    <thead><tr><th>#</th><th>Product</th><th>Batch</th><th>Expiry</th><th class="r">Qty</th><th class="r">Cost</th><th class="r">Amount</th></tr></thead>
    <tbody>
    @foreach ($purchase->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->product->name }}<br><small style="color:#64748b">{{ $item->product->sku }}</small></td>
            <td>{{ $item->batch_no }}</td>
            <td>{{ $item->expiry_date?->format('M Y') ?? '—' }}</td>
            <td class="r">{{ number_format($item->quantity) }} {{ $item->product->unit }}</td>
            <td class="r">{{ number_format($item->unit_cost, 2) }}</td>
            <td class="r">{{ number_format($item->total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="totals">
    <div><span>Subtotal</span><span>{{ config('kingtrader.currency') }} {{ number_format($purchase->subtotal, 2) }}</span></div>
    @if ((float) $purchase->discount > 0)<div><span>Discount</span><span>- {{ number_format($purchase->discount, 2) }}</span></div>@endif
    <div class="grand"><span>Total</span><span>{{ config('kingtrader.currency') }} {{ number_format($purchase->total, 2) }}</span></div>
    <div><span>Paid</span><span>{{ number_format($purchase->paid, 2) }}</span></div>
    @if ((float) $purchase->returned > 0)<div><span>Returns credited</span><span>- {{ number_format($purchase->returned, 2) }}</span></div>@endif
    <div class="due"><span>Balance payable</span><span>{{ number_format(max($purchase->due, 0), 2) }}</span></div>
</div>

@if ($purchase->notes)<p class="note"><strong>Note:</strong> {{ $purchase->notes }}</p>@endif
@endsection
