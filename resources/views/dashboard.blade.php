@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<x-page-header title="Dashboard" :subtitle="now()->format('l, d F Y')">
    @if (auth()->user()->hasPermission('sales'))
        <a href="{{ route('sales.create') }}" class="btn btn-gold"><x-icon name="cart" class="h-4 w-4" /> New sale</a>
    @endif
    @if (auth()->user()->hasPermission('purchases'))
        <a href="{{ route('purchases.create') }}" class="btn btn-primary"><x-icon name="truck" class="h-4 w-4" /> New purchase</a>
    @endif
    @if (auth()->user()->hasPermission('payments'))
        <a href="{{ route('payments.create', 'receipt') }}" class="btn btn-outline"><x-icon name="cash" class="h-4 w-4" /> Receive payment</a>
    @endif
</x-page-header>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card title="Today's sales" :money="$todaySales" icon="cart" tone="gold" />
    <x-stat-card title="Today's purchases" :money="$todayPurchases" icon="truck" tone="navy" />
    <x-stat-card title="Customers owe us" :money="$customerDues" icon="users" tone="amber" :href="route('customers.index', ['status' => 'due'])" />
    <x-stat-card title="We owe suppliers" :money="$supplierDues" icon="cash" tone="red" :href="route('suppliers.index', ['status' => 'due'])" />
</div>

<div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card title="Low stock products" :value="$lowStockCount" icon="alert" tone="amber" :href="route('products.index', ['status' => 'low'])" :sub="$outOfStockCount . ' out of stock'" />
    <x-stat-card title="Expired batches in stock" :value="$expiredCount" icon="clock" tone="red" :href="route('inventory.index', ['status' => 'expired'])" />
    <x-stat-card title="Expiring soon" :value="$nearExpiryCount" icon="clock" tone="amber" :href="route('inventory.index', ['status' => 'near'])" :sub="'Within ' . $nearDays . ' days'" />
    <x-stat-card title="Stock value at cost" :money="$inventoryValue" icon="archive" tone="green" :href="route('inventory.index')" />
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-2">
    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Low stock</h2>
            <a href="{{ route('products.index', ['status' => 'low']) }}" class="text-sm font-medium text-navy-700 hover:text-gold-600">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Product</th><th class="num">In stock</th><th class="num">Reorder at</th></tr></thead>
                <tbody>
                @forelse ($lowStockProducts as $p)
                    <tr>
                        <td><a href="{{ route('products.show', $p) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $p->name }}</a><div class="text-xs text-slate-500">{{ $p->sku }}</div></td>
                        <td class="num"><span class="badge {{ $p->stock_status === 'out' ? 'badge-red' : 'badge-amber' }}">{{ number_format($p->stock) }} {{ $p->unit }}</span></td>
                        <td class="num">{{ number_format($p->reorder_level) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-8 text-center text-slate-500">All products are above their reorder level.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Expired and expiring batches</h2>
            <a href="{{ route('inventory.index', ['status' => 'near']) }}" class="text-sm font-medium text-navy-700 hover:text-gold-600">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="num">Qty</th></tr></thead>
                <tbody>
                @forelse ($expiringBatches as $b)
                    <tr>
                        <td><a href="{{ route('products.show', $b->product_id) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $b->product->name }}</a></td>
                        <td>{{ $b->batch_no }}</td>
                        <td>@include('inventory._expiry', ['batch' => $b])</td>
                        <td class="num">{{ number_format($b->quantity) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-slate-500">No batches are expired or close to expiry.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mt-6 overflow-hidden">
    <div class="card-header"><h2 class="card-title">Recent transactions</h2></div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Party</th><th class="num">Amount</th></tr></thead>
            <tbody>
            @forelse ($recentTransactions as $t)
                <tr class="{{ $t['void'] ? 'opacity-50' : '' }}">
                    <td class="whitespace-nowrap text-slate-500">{{ $t['when']->format('d M Y, H:i') }}</td>
                    <td><span class="badge {{ $t['in'] ? 'badge-green' : 'badge-navy' }}">{{ $t['kind'] }}</span></td>
                    <td><a href="{{ $t['url'] }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $t['ref'] }}</a>@if ($t['void']) <span class="badge badge-gray ml-1">Cancelled</span>@endif</td>
                    <td>{{ $t['party'] }}</td>
                    <td class="num"><x-money :value="$t['amount']" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No transactions yet. Create a purchase to receive stock, then a sales invoice.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-6 overflow-hidden">
    <div class="card-header">
        <h2 class="card-title">Recent stock activity</h2>
        @if (auth()->user()->hasPermission('inventory'))
            <a href="{{ route('inventory.movements') }}" class="text-sm font-medium text-navy-700 hover:text-gold-600">All movements</a>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Date</th><th>Product</th><th>Type</th><th class="num">Quantity</th><th>By</th></tr></thead>
            <tbody>
            @forelse ($recentMovements as $m)
                <tr>
                    <td class="whitespace-nowrap text-slate-500">{{ $m->created_at->format('d M Y, H:i') }}</td>
                    <td class="font-medium">{{ $m->product->name }}</td>
                    <td>{{ $m->label }}</td>
                    <td class="num {{ $m->quantity < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ number_format($m->quantity) }}</td>
                    <td class="text-slate-500">{{ $m->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-500">No stock activity yet. Add a product with opening stock to get started.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
