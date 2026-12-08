@extends('layouts.app')
@section('title', $report['title'])

@section('content')
<x-page-header :title="$report['title']" :subtitle="$report['subtitle']">
    <a href="{{ route('reports.index') }}" class="btn btn-outline print:hidden"><x-icon name="back" class="h-4 w-4" /> All reports</a>
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline print:hidden">Export CSV</a>
    <button type="button" onclick="window.print()" class="btn btn-primary print:hidden">Print</button>
</x-page-header>

@if ($report['filters'])
<form method="GET" class="card card-body mb-4 flex flex-wrap items-end gap-3 print:hidden">
    @if (in_array('date', $report['filters']))
        <div><label for="from" class="label">From</label><input id="from" name="from" type="date" value="{{ $from }}" class="input"></div>
        <div><label for="to" class="label">To</label><input id="to" name="to" type="date" value="{{ $to }}" class="input"></div>
    @endif
    @if (in_array('customer', $report['filters']))
        <div class="min-w-48">
            <label for="customer" class="label">Customer</label>
            <select id="customer" name="customer" class="input">
                <option value="">All customers</option>
                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(request('customer') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
    @endif
    @if (in_array('supplier', $report['filters']))
        <div class="min-w-48">
            <label for="supplier" class="label">Supplier</label>
            <select id="supplier" name="supplier" class="input">
                <option value="">All suppliers</option>
                @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier') == $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </div>
    @endif
    @if (in_array('category', $report['filters']))
        <div class="min-w-48">
            <label for="category" class="label">Category</label>
            <select id="category" name="category" class="input">
                <option value="">All categories</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
    @endif
    @if (in_array('days', $report['filters']))
        <div>
            <label for="days" class="label">Expiring within (days)</label>
            <input id="days" name="days" type="number" min="1" max="3650" value="{{ $report['values']['days'] ?? 90 }}" class="input w-36">
        </div>
    @endif
    @if (in_array('in_stock', $report['filters']))
        <label class="flex items-center gap-2 pb-2 text-sm">
            <input type="checkbox" name="in_stock" value="1" class="rounded border-slate-300" @checked(request('in_stock'))> Only products in stock
        </label>
    @endif
    <button class="btn btn-primary" type="submit"><x-icon name="search" class="h-4 w-4" /> Show report</button>
</form>
@endif

@if ($report['summary'])
<div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($report['summary'] as $s)
        @php
            $display = match ($s['type']) {
                'money' => config('kingtrader.currency') . ' ' . number_format((float) $s['value'], 2),
                'pct' => number_format((float) $s['value'], 1) . '%',
                default => number_format((float) $s['value']),
            };
        @endphp
        <x-stat-card :title="$s['label']" :value="$display" icon="chart" :tone="$s['tone'] ?? 'navy'" />
    @endforeach
</div>
@endif

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    @foreach ($report['columns'] as $col)
                        <th class="{{ in_array($col['type'], ['money', 'int', 'pct']) ? 'num' : '' }}">{{ $col['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($report['columns'] as $col)
                        @php $v = $row[$col['key']] ?? null; @endphp
                        <td class="{{ in_array($col['type'], ['money', 'int', 'pct']) ? 'num' : '' }}">
                            @if ($v === null || $v === '')
                                <span class="text-slate-300">—</span>
                            @elseif ($col['type'] === 'money')
                                {{ number_format((float) $v, 2) }}
                            @elseif ($col['type'] === 'int')
                                {{ number_format((int) $v) }}
                            @elseif ($col['type'] === 'pct')
                                {{ number_format((float) $v, 1) }}%
                            @elseif ($col['type'] === 'date')
                                <span class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($v)->format('d M Y') }}</span>
                            @elseif ($col['type'] === 'status')
                                <span class="badge {{ $row[$col['key'] . '_class'] ?? 'badge-gray' }}">{{ $v }}</span>
                            @elseif (isset($col['link'], $row[$col['link']]))
                                <a href="{{ $row[$col['link']] }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $v }}</a>
                            @else
                                {{ $v }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) }}" class="py-10 text-center text-slate-500">Nothing to show for these filters.</td></tr>
            @endforelse
            </tbody>
            @if ($report['totals'] && $report['rows']->isNotEmpty())
                <tfoot>
                    <tr class="bg-slate-50 font-semibold">
                        @foreach ($report['columns'] as $i => $col)
                            <td class="px-4 py-3 {{ in_array($col['type'], ['money', 'int', 'pct']) ? 'num' : '' }}">
                                @if ($i === 0) Total @elseif (isset($report['totals'][$col['key']])) {{ number_format($report['totals'][$col['key']], 2) }} @endif
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
<p class="mt-3 hidden text-xs text-slate-500 print:block">Printed {{ now()->format('d M Y, H:i') }} by {{ auth()->user()->name }}</p>
@endsection
