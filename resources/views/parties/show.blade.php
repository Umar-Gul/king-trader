@extends('layouts.app')
@section('title', $party->name)

@section('content')
<x-page-header :title="$party->name" :subtitle="$party->contact_person">
    <a href="{{ route($routeBase . '.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
    @if ($type === 'customer')
        @if (auth()->user()->hasPermission('sales') && $party->is_active)
            <a href="{{ route('sales.create', ['customer' => $party->id]) }}" class="btn btn-gold"><x-icon name="cart" class="h-4 w-4" /> New sale</a>
        @endif
        @if (auth()->user()->hasPermission('payments') && $party->balance > 0)
            <a href="{{ route('payments.create', ['type' => 'receipt', 'party' => $party->id]) }}" class="btn btn-primary"><x-icon name="cash" class="h-4 w-4" /> Receive payment</a>
        @endif
    @else
        @if (auth()->user()->hasPermission('purchases') && $party->is_active)
            <a href="{{ route('purchases.create', ['supplier' => $party->id]) }}" class="btn btn-gold"><x-icon name="truck" class="h-4 w-4" /> New purchase</a>
        @endif
        @if (auth()->user()->hasPermission('payments') && $party->balance > 0)
            <a href="{{ route('payments.create', ['type' => 'payment', 'party' => $party->id]) }}" class="btn btn-primary"><x-icon name="cash" class="h-4 w-4" /> Pay supplier</a>
        @endif
    @endif
    <a href="{{ route($routeBase . '.edit', $party) }}" class="btn btn-outline"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
</x-page-header>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <x-stat-card :title="'Outstanding balance (' . $balanceLabel . ')'" :money="$party->balance" icon="cash" :tone="$party->balance > 0 ? 'red' : 'green'" />
    <x-stat-card title="Payment terms" :value="$party->credit_days > 0 ? 'Net ' . $party->credit_days . ' days' : 'Cash'" icon="clock" tone="navy" />
    @if ($type === 'customer')
        <x-stat-card title="Credit limit" :value="$party->credit_limit > 0 ? config('kingtrader.currency') . ' ' . number_format($party->credit_limit, 2) : 'No limit'" icon="users" tone="gold" />
    @else
        <x-stat-card title="Opening balance" :money="$party->opening_balance" icon="archive" tone="gold" />
    @endif
</div>

<div class="card mt-6">
    <div class="card-header">
        <h2 class="card-title">Details</h2>
        <span class="badge {{ $party->is_active ? 'badge-green' : 'badge-gray' }}">{{ $party->is_active ? 'Active' : 'Inactive' }}</span>
    </div>
    <dl class="grid gap-4 p-5 text-sm sm:grid-cols-2">
        <div><dt class="text-slate-500">Phone</dt><dd class="font-medium">{{ $party->phone ?: '—' }}</dd></div>
        <div><dt class="text-slate-500">Email</dt><dd class="font-medium">{{ $party->email ?: '—' }}</dd></div>
        <div><dt class="text-slate-500">City</dt><dd class="font-medium">{{ $party->city ?: '—' }}</dd></div>
        <div><dt class="text-slate-500">Address</dt><dd class="font-medium">{{ $party->address ?: '—' }}</dd></div>
        <div class="sm:col-span-2"><dt class="text-slate-500">Notes</dt><dd class="font-medium">{{ $party->notes ?: '—' }}</dd></div>
    </dl>
</div>

<div class="card mt-6 overflow-hidden">
    <div class="card-header">
        <h2 class="card-title">Statement of account</h2>
        <span class="text-xs text-slate-500">Cancelled documents are not shown.</span>
    </div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Date</th><th>Reference</th><th>Description</th>
                    <th class="num">{{ $type === 'customer' ? 'Charges' : 'Purchases' }}</th>
                    <th class="num">{{ $type === 'customer' ? 'Payments / credits' : 'Payments / credits' }}</th>
                    <th class="num">Balance</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($statement as $row)
                <tr>
                    <td class="whitespace-nowrap text-slate-500">{{ $row['ts'] === 0 ? '—' : $row['date']->format('d M Y') }}</td>
                    <td>@if ($row['url'])<a href="{{ $row['url'] }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $row['ref'] }}</a>@else{{ $row['ref'] }}@endif</td>
                    <td>{{ $row['text'] }}</td>
                    <td class="num">{{ $row['increase'] > 0 ? number_format($row['increase'], 2) : '' }}</td>
                    <td class="num">{{ $row['decrease'] > 0 ? number_format($row['decrease'], 2) : '' }}</td>
                    <td class="num font-medium">{{ number_format($row['balance'], 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
