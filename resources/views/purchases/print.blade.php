@extends('print.layout')
@section('title', $purchase->invoice_no)
@section('back', route('purchases.show', $purchase))
@section('doc_title', 'PURCHASE INVOICE')

@section('doc_kv')
    <b>Invoice No</b><span>{{ $purchase->invoice_no }}</span>
    <b>Date</b><span>{{ $purchase->invoice_date->format('d-M-Y') }}</span>
    <b>Payment</b><span>{{ $purchase->paid >= $purchase->total ? 'Paid in full' : ((float) $purchase->paid > 0 ? 'Partly paid' : 'On credit') }}</span>
    @if ($purchase->supplier_ref)<b>Supplier ref</b><span>{{ $purchase->supplier_ref }}</span>@endif
    @if ($purchase->due_date)<b>Due date</b><span>{{ $purchase->due_date->format('d-M-Y') }}</span>@endif
@endsection

@section('bill_tag', 'SUPPLIER')
@section('bill_to')
    <p class="name">{{ $purchase->supplier->name }}</p>
    @if ($purchase->supplier->address)<p class="sub">{{ $purchase->supplier->address }}</p>@endif
    @if ($purchase->supplier->phone)<p class="sub">Tel: {{ $purchase->supplier->phone }}</p>@endif
    <p class="sub">Received by: {{ $purchase->user?->name ?? '—' }}</p>
@endsection

@section('stamp')
    @if ($purchase->isVoid())<div class="stamp">CANCELLED</div>@endif
@endsection

@section('body')
<div class="card">
    <table>
        <colgroup><col class="a"><col class="b"><col class="c"><col class="d"><col class="e"></colgroup>
        <thead>
            <tr><th>S.#</th><th class="l">Description</th><th>Qty</th><th>Unit Cost ({{ config('kingtrader.currency') }})</th><th>Total ({{ config('kingtrader.currency') }})</th></tr>
        </thead>
        <tbody>
        @foreach ($purchase->items as $i => $item)
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td class="n">{{ $item->product->name }} <small>{{ $item->product->sku }} · Batch {{ $item->batch_no }} · Exp {{ $item->expiry_date?->format('M Y') ?? '—' }}</small></td>
                <td class="c">{{ number_format($item->quantity) }} {{ $item->product->unit }}</td>
                <td class="r">{{ number_format($item->unit_cost, 2) }}</td>
                <td class="r">{{ number_format($item->total, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection

@section('foot')
<div class="foot">
    <div class="notes">
        <h3><span class="ico"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="2" width="16" height="20" rx="2.5" fill="#c98a1b"/><rect x="7" y="7" width="10" height="1.6" rx=".8" fill="#fff"/><rect x="7" y="11" width="10" height="1.6" rx=".8" fill="#fff"/><rect x="7" y="15" width="10" height="1.6" rx=".8" fill="#fff"/></svg></span>NOTES</h3>
        <ul>
            <li>All amounts are in {{ config('kingtrader.currency') }}.</li>
        </ul>
        @if ($purchase->notes)<p class="note-extra"><strong>Note:</strong> {{ $purchase->notes }}</p>@endif
    </div>
    <div class="totals">
        <div class="row"><span class="ico"><svg viewBox="0 0 24 24" aria-hidden="true"><ellipse cx="10" cy="6" rx="6" ry="2.4" fill="#e9c25f"/><path d="M4 6v3c0 1.3 2.7 2.4 6 2.4s6-1.1 6-2.4V6" fill="#d7a53a"/><path d="M4 11.5v3c0 1.3 2.7 2.4 6 2.4s6-1.1 6-2.4v-3" fill="#e9c25f"/><path d="M4 16.5v2c0 1.3 2.7 2.4 6 2.4s6-1.1 6-2.4v-2" fill="#d7a53a"/></svg></span><span class="lbl">SUBTOTAL</span><b>{{ number_format($purchase->subtotal, 2) }}</b></div>
        @if ((float) $purchase->discount > 0)
            <div class="meta-line"><span>Discount</span><span>- {{ number_format($purchase->discount, 2) }}</span></div>
        @endif
        @if ((float) $purchase->returned > 0)
            <div class="meta-line"><span>Returns credited</span><span>- {{ number_format($purchase->returned, 2) }}</span></div>
        @endif
        <div class="row due"><span class="ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4.5A1.5 1.5 0 0 1 4.5 3H11l9.2 9.2a1.5 1.5 0 0 1 0 2.1l-6.7 6.7a1.5 1.5 0 0 1-2.1 0L3 11.1z" fill="#0f1f4b"/><circle cx="8" cy="8" r="1.8" fill="#f6d98a"/></svg></span><span class="lbl">TOTAL DUE</span><i class="sep"></i><b>{{ config('kingtrader.currency') }} {{ number_format($purchase->total, 2) }}</b></div>
    </div>
</div>
@endsection
