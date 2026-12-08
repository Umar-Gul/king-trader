@extends('layouts.app')
@section('title', 'Receipts & payments')

@section('content')
<x-page-header title="Receipts and payments" subtitle="Money received from customers and paid to suppliers.">
    <a href="{{ route('payments.create', 'receipt') }}" class="btn btn-gold"><x-icon name="plus" class="h-4 w-4" /> Receive from customer</a>
    <a href="{{ route('payments.create', 'payment') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Pay supplier</a>
</x-page-header>

<form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-5">
    <div class="sm:col-span-2">
        <label for="q" class="label">Search</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Voucher number or party name" class="input">
    </div>
    <div>
        <label for="type" class="label">Type</label>
        <select id="type" name="type" class="input">
            <option value="">All</option>
            <option value="receipt" @selected(request('type') === 'receipt')>Receipts</option>
            <option value="payment" @selected(request('type') === 'payment')>Payments</option>
        </select>
    </div>
    <div><label for="from" class="label">From</label><input id="from" name="from" type="date" value="{{ request('from') }}" class="input"></div>
    <div><label for="to" class="label">To</label><input id="to" name="to" type="date" value="{{ request('to') }}" class="input"></div>
    <div class="flex gap-2 sm:col-span-5">
        <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Filter</button>
        <a href="{{ route('payments.index') }}" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Voucher</th><th>Date</th><th>Type</th><th>Party</th><th>Method</th><th class="num">Amount</th><th>Status</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr class="{{ $p->isVoid() ? 'opacity-60' : '' }}">
                    <td><a href="{{ route('payments.show', $p) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $p->voucher_no }}</a></td>
                    <td class="whitespace-nowrap">{{ $p->payment_date->format('d M Y') }}</td>
                    <td><span class="badge {{ $p->isReceipt() ? 'badge-green' : 'badge-navy' }}">{{ $p->isReceipt() ? 'Receipt' : 'Payment' }}</span></td>
                    <td>{{ $p->party?->name }}@if ($p->reference_id)<div class="text-xs text-slate-500">With invoice</div>@endif</td>
                    <td>{{ $p->method_label }}</td>
                    <td class="num"><x-money :value="$p->amount" /></td>
                    <td><span class="badge {{ $p->isVoid() ? 'badge-gray' : 'badge-green' }}">{{ $p->isVoid() ? 'Cancelled' : 'Posted' }}</span></td>
                    <td class="num"><a href="{{ route('payments.show', $p) }}" class="btn btn-outline btn-sm"><x-icon name="eye" class="h-4 w-4" /> Open</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center text-slate-500">No receipts or payments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($payments->hasPages())<div class="border-t border-slate-200 p-4">{{ $payments->links() }}</div>@endif
</div>
@endsection
