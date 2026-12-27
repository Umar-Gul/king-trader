@extends('layouts.app')
@section('title', 'Purchases')

@section('content')
<x-page-header title="Purchases" subtitle="Supplier invoices and stock received.">
    <a href="{{ route('purchases.create') }}" class="btn btn-gold"><x-icon name="plus" class="h-4 w-4" /> New purchase</a>
</x-page-header>

<form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-5">
    <div class="sm:col-span-2">
        <label for="q" class="label">Search</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Invoice number, supplier or supplier reference" class="input">
    </div>
    <div><label for="from" class="label">From</label><input id="from" name="from" type="date" value="{{ request('from') }}" class="input"></div>
    <div><label for="to" class="label">To</label><input id="to" name="to" type="date" value="{{ request('to') }}" class="input"></div>
    <div>
        <label for="status" class="label">Status</label>
        <select id="status" name="status" class="input">
            <option value="">All</option>
            <option value="posted" @selected(request('status') === 'posted')>Posted</option>
            <option value="void" @selected(request('status') === 'void')>Cancelled</option>
        </select>
    </div>
    <div class="flex gap-2 sm:col-span-5">
        <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Filter</button>
        <a href="{{ route('purchases.index') }}" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Invoice</th><th>Date</th><th>Supplier</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Payable</th><th>Status</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($purchases as $p)
                <tr class="{{ $p->isVoid() ? 'opacity-60' : '' }}">
                    <td><a href="{{ route('purchases.show', $p) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $p->invoice_no }}</a><div class="text-xs text-slate-500">{{ $p->supplier_ref }}</div></td>
                    <td class="whitespace-nowrap">{{ $p->invoice_date->format('d M Y') }}</td>
                    <td>{{ $p->supplier->name }}</td>
                    <td class="num"><x-money :value="$p->total" /></td>
                    <td class="num"><x-money :value="max((float) $p->paid - (float) $p->refunded, 0)" /></td>
                    <td class="num {{ $p->due > 0 && ! $p->isVoid() ? 'font-semibold text-red-600' : '' }}"><x-money :value="$p->isVoid() ? 0 : $p->due" /></td>
                    <td><span class="badge {{ $p->isVoid() ? 'badge-gray' : ($p->due <= 0 ? 'badge-green' : 'badge-amber') }}">{{ $p->isVoid() ? 'Cancelled' : ($p->due <= 0 ? 'Paid' : ((float) $p->paid > 0 ? 'Partly paid' : 'Due')) }}</span></td>
                    <td class="num whitespace-nowrap">
                        <a href="{{ route('purchases.show', $p) }}" class="btn btn-outline btn-sm"><x-icon name="eye" class="h-4 w-4" /> View</a>
                        <a href="{{ route('purchases.print', $p) }}" target="_blank" class="btn btn-outline btn-sm">Print</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center text-slate-500">No purchases found. <a href="{{ route('purchases.create') }}" class="font-medium text-navy-700 underline">Record the first one</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($purchases->hasPages())<div class="border-t border-slate-200 p-4">{{ $purchases->links() }}</div>@endif
</div>
@endsection
