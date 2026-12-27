@extends('layouts.app')
@section('title', 'Sales invoices')

@section('content')
<x-page-header title="Sales invoices" subtitle="Wholesale invoices to customers.">
    <a href="{{ route('sales.create') }}" class="btn btn-gold"><x-icon name="plus" class="h-4 w-4" /> New invoice</a>
</x-page-header>

<form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-5">
    <div class="sm:col-span-2">
        <label for="q" class="label">Search</label>
        <input id="q" name="q" value="{{ request('q') }}" placeholder="Invoice number or customer" class="input">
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
        <a href="{{ route('sales.index') }}" class="btn btn-outline">Reset</a>
    </div>
</form>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Due</th><th>Status</th><th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($sales as $s)
                <tr class="{{ $s->isVoid() ? 'opacity-60' : '' }}">
                    <td><a href="{{ route('sales.show', $s) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $s->invoice_no }}</a></td>
                    <td class="whitespace-nowrap">{{ $s->invoice_date->format('d M Y') }}</td>
                    <td>{{ $s->customer->name }}</td>
                    <td class="num"><x-money :value="$s->total" /></td>
                    <td class="num"><x-money :value="max((float) $s->paid - (float) $s->refunded, 0)" /></td>
                    <td class="num {{ $s->due > 0 && ! $s->isVoid() ? 'font-semibold text-red-600' : '' }}"><x-money :value="$s->isVoid() ? 0 : $s->due" /></td>
                    <td><span class="badge {{ $s->isVoid() ? 'badge-gray' : ($s->due <= 0 ? 'badge-green' : 'badge-amber') }}">{{ $s->isVoid() ? 'Cancelled' : ($s->due <= 0 ? 'Paid' : ((float) $s->paid > 0 ? 'Partly paid' : 'Due')) }}</span></td>
                    <td class="num whitespace-nowrap">
                        <a href="{{ route('sales.show', $s) }}" class="btn btn-outline btn-sm"><x-icon name="eye" class="h-4 w-4" /> View</a>
                        <a href="{{ route('sales.print', $s) }}" target="_blank" class="btn btn-outline btn-sm">Print</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center text-slate-500">No invoices found. <a href="{{ route('sales.create') }}" class="font-medium text-navy-700 underline">Create the first one</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($sales->hasPages())<div class="border-t border-slate-200 p-4">{{ $sales->links() }}</div>@endif
</div>
@endsection
