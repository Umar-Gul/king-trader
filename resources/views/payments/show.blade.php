@extends('print.layout')
@section('title', $payment->voucher_no)
@section('back', route('payments.index'))
@section('doc_title', $payment->isReceipt() ? 'RECEIPT VOUCHER' : 'PAYMENT VOUCHER')
@section('doc_meta')
    <p><strong>{{ $payment->voucher_no }}</strong></p>
    <p>Date: {{ $payment->payment_date->format('d M Y') }}</p>
@endsection
@section('stamp')
    @if ($payment->isVoid())<div class="stamp">CANCELLED</div>@endif
@endsection

@section('body')
<div class="meta">
    <div class="box">
        <h3>{{ $payment->isReceipt() ? 'Received from' : 'Paid to' }}</h3>
        <p><strong>{{ $payment->party?->name }}</strong></p>
        @if ($payment->party?->phone)<p>Tel: {{ $payment->party->phone }}</p>@endif
    </div>
    <div class="box">
        <h3>Details</h3>
        <p>Method: {{ $payment->method_label }}</p>
        @if ($payment->reference)<p>Against: {{ $payment->reference->invoice_no }}</p>@endif
        <p>Entered by: {{ $payment->user?->name ?? '—' }}</p>
    </div>
</div>

<table>
    <thead><tr><th>Description</th><th class="r">Amount</th></tr></thead>
    <tbody>
        <tr>
            <td>{{ $payment->notes ?: ($payment->isReceipt() ? 'Payment received on account' : 'Payment made on account') }}</td>
            <td class="r">{{ config('kingtrader.currency') }} {{ number_format($payment->amount, 2) }}</td>
        </tr>
    </tbody>
</table>

<div class="totals">
    <div class="grand"><span>Amount</span><span>{{ config('kingtrader.currency') }} {{ number_format($payment->amount, 2) }}</span></div>
</div>

@if ($payment->isVoid())<p class="note"><strong>Cancelled:</strong> {{ $payment->void_reason }}</p>@endif

@auth
@if (auth()->user()->isAdmin() && ! $payment->isVoid() && ! $payment->reference_id)
<form method="POST" action="{{ route('payments.void', $payment) }}" class="no-print" style="margin-top:24px;border-top:1px dashed #cbd5e1;padding-top:12px" onsubmit="return confirm('Cancel this voucher and restore the balance?')">
    @csrf
    <label style="font-weight:600">Cancel this voucher (administrator)</label><br>
    <input name="reason" required maxlength="255" placeholder="Reason" style="padding:6px 8px;width:320px;border:1px solid #cbd5e1;border-radius:6px">
    <button style="padding:6px 12px;border:1px solid #b91c1c;color:#b91c1c;background:#fff;border-radius:6px;cursor:pointer">Cancel voucher</button>
</form>
@endif
@endauth
@endsection
