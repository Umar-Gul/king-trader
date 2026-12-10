@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $me = auth()->user();
    $attentionCount = (int) $lowStockCount + (int) $expiredCount + (int) $nearExpiryCount;
    $sparkSales = collect($trend)->pluck('sales')->all();
    $sparkPurch = collect($trend)->pluck('purchases')->all();
    // Change vs the 7 days before the latest 7 (needs at least 14 days of data)
    $changeOf = function ($key) use ($trend) {
        $s = collect($trend)->pluck($key)->map(fn ($v) => (float) $v)->values();
        $last = $s->slice(-7)->sum();
        $prev = $s->slice(-14, 7)->sum();
        return $s->count() >= 14 && $prev > 0 ? round(($last - $prev) / $prev * 100, 1) : null;
    };
    $salesDelta = $changeOf('sales');
    $purchDelta = $changeOf('purchases');
@endphp

<style>
    @keyframes kt-rise {
        from { opacity: 0; transform: translateY(14px); }
        to { opacity: 1; transform: none; }
    }
    .kt-rise { animation: kt-rise .6s cubic-bezier(.2, .7, .2, 1) both; animation-delay: var(--d, 0ms); }
    @media (prefers-reduced-motion: reduce) { .kt-rise { animation: none; } }
    @keyframes kt-draw { to { stroke-dashoffset: 0; } }
    @keyframes kt-grow { to { transform: scaleX(1); } }
    @keyframes kt-fade { to { opacity: 1; } }
    .kt-draw { stroke-dasharray: 1; stroke-dashoffset: 1; animation: kt-draw 1.4s cubic-bezier(.4, 0, .2, 1) forwards; }
    .kt-grow { transform-origin: left center; transform: scaleX(0); animation: kt-grow .9s cubic-bezier(.2, .7, .2, 1) forwards; }
    .kt-fade { opacity: 0; animation: kt-fade .8s .4s ease-out forwards; }
    @media (prefers-reduced-motion: reduce) {
        .kt-draw { stroke-dasharray: none; stroke-dashoffset: 0; animation: none; }
        .kt-grow { transform: none; animation: none; }
        .kt-fade { opacity: 1; animation: none; }
    }
</style>

{{-- Header --}}
<section class="kt-rise card kt-hero overflow-hidden" style="--d:0ms" aria-labelledby="hero-title">
    <div class="flex flex-col gap-5 p-6 sm:p-7 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <p class="kt-eyebrow">{{ now()->format('l, d F Y') }}</p>
            <h1 id="hero-title" class="kt-title mt-2 text-4xl lg:whitespace-nowrap">{{ $greeting }}, {{ $me->name }}</h1>
            <div class="mt-4 flex flex-wrap items-center gap-3">
            @if ($attentionCount)
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-sm text-amber-100 ring-1 ring-white/15">
                    <span class="h-2 w-2 rounded-full bg-amber-400 shadow-[0_0_10px_rgb(251_191_36/0.9)]" aria-hidden="true"></span>
                    {{ $attentionCount }} {{ \Illuminate\Support\Str::plural('item', $attentionCount) }} need attention
                </p>
            @else
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-sm text-emerald-100 ring-1 ring-white/15">
                    <span class="h-2 w-2 rounded-full bg-emerald-400 shadow-[0_0_10px_rgb(52_211_153/0.9)]" aria-hidden="true"></span>
                    Stock and expiry are on track
                </p>
            @endif
                <div class="flex flex-wrap items-center gap-2">
            @if ($me->hasPermission('sales'))
                <a href="{{ route('sales.create') }}" class="btn btn-gold"><x-icon name="cart" class="h-4 w-4" /> New sale</a>
            @endif
            @if ($me->hasPermission('purchases'))
                <a href="{{ route('purchases.quick') }}" class="btn btn-glass"><x-icon name="plus" class="h-4 w-4" /> Quick buy</a>
                <a href="{{ route('purchases.create') }}" class="btn btn-glass"><x-icon name="truck" class="h-4 w-4" /> New purchase</a>
            @endif
            @if ($me->hasPermission('payments'))
                <a href="{{ route('payments.create', 'receipt') }}" class="btn btn-glass"><x-icon name="cash" class="h-4 w-4" /> Receive payment</a>
            @endif
            @if ($me->hasPermission('products'))
                <a href="{{ route('price-list.index') }}" class="btn btn-glass"><x-icon name="cash" class="h-4 w-4" /> Price list</a>
            @endif
            </div>
            </div>
        </div>

    </div>
</section>

{{-- Money --}}
<section aria-labelledby="money-heading" class="mt-6 space-y-3">
    <h2 id="money-heading" class="kt-rise kt-section" style="--d:90ms">Money</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="kt-rise" style="--d:120ms"><x-stat-card title="Today's sales" :money="$todaySales" icon="cart" tone="gold" :spark="$sparkSales" :delta="$salesDelta" /></div>
        <div class="kt-rise" style="--d:180ms"><x-stat-card title="Today's purchases" :money="$todayPurchases" icon="truck" tone="navy" :spark="$sparkPurch" :delta="$purchDelta" /></div>
        <div class="kt-rise" style="--d:240ms"><x-stat-card title="Customers owe us" :money="$customerDues" icon="users" tone="amber" :href="route('customers.index', ['status' => 'due'])" :sub="'Owed to us by customers'" /></div>
        <div class="kt-rise" style="--d:300ms"><x-stat-card title="We owe suppliers" :money="$supplierDues" icon="cash" tone="red" :href="route('suppliers.index', ['status' => 'due'])" :sub="'Owed by us to suppliers'" /></div>
    </div>
</section>

{{-- Stock health --}}
<section aria-labelledby="stock-heading" class="mt-6 space-y-3">
    <h2 id="stock-heading" class="kt-rise kt-section" style="--d:330ms">Stock health</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="kt-rise" style="--d:360ms"><x-stat-card title="Low stock" :value="$lowStockCount" icon="alert" tone="amber" :href="route('products.index', ['status' => 'low'])" :sub="$outOfStockCount . ' out of stock'" /></div>
        <div class="kt-rise" style="--d:420ms"><x-stat-card title="Expired batches" :value="$expiredCount" icon="clock" tone="red" :href="route('inventory.index', ['status' => 'expired'])" :sub="'Past their expiry date'" /></div>
        <div class="kt-rise" style="--d:480ms"><x-stat-card title="Expiring soon" :value="$nearExpiryCount" icon="clock" tone="amber" :href="route('inventory.index', ['status' => 'near'])" :sub="'Within ' . $nearDays . ' days'" /></div>
        <div class="kt-rise" style="--d:540ms"><x-stat-card title="Stock value at cost" :money="$inventoryValue" icon="archive" tone="green" :href="route('inventory.index')" :sub="'At purchase cost'" /></div>
    </div>
</section>

@include('dashboard-charts')

{{-- Needs attention --}}
<section aria-labelledby="attention-heading" class="mt-6 space-y-3">
    <h2 id="attention-heading" class="kt-rise kt-section" style="--d:600ms">Needs attention</h2>
    <div class="grid gap-6 xl:grid-cols-2">
        <div class="kt-rise card overflow-hidden transition-shadow hover:shadow-md" style="--d:640ms">
            <div class="card-header">
                <h3 class="card-title">Low stock products</h3>
                <a href="{{ route('products.index', ['status' => 'low']) }}" class="text-sm font-semibold text-navy-700 underline-offset-4 hover:text-gold-600 hover:underline">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Product</th><th class="num">In stock</th><th class="num hidden sm:table-cell">Reorder at</th></tr></thead>
                    <tbody>
                    @forelse ($lowStockProducts as $p)
                        <tr>
                            <td>
                                <a href="{{ route('products.show', $p) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $p->name }}</a>
                                <div class="text-xs text-slate-500">{{ $p->sku }}</div>
                            </td>
                            <td class="num"><span class="badge {{ $p->stock_status === 'out' ? 'badge-red' : 'badge-amber' }}">{{ number_format($p->stock) }} {{ $p->unit }}</span></td>
                            <td class="num hidden text-slate-600 sm:table-cell">{{ number_format($p->reorder_level) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-8">
                            <div class="mx-auto max-w-xs rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 px-4 py-5 text-center text-sm text-emerald-800">All products are above their reorder level.</div>
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="kt-rise card overflow-hidden transition-shadow hover:shadow-md" style="--d:700ms">
            <div class="card-header">
                <h3 class="card-title">Expired and expiring batches</h3>
                <a href="{{ route('inventory.index', ['status' => 'near']) }}" class="text-sm font-semibold text-navy-700 underline-offset-4 hover:text-gold-600 hover:underline">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Product</th><th class="hidden sm:table-cell">Batch</th><th>Expiry</th><th class="num">Qty</th></tr></thead>
                    <tbody>
                    @forelse ($expiringBatches as $b)
                        <tr>
                            <td><a href="{{ route('products.show', $b->product_id) }}" class="font-medium text-navy-800 hover:text-gold-600">{{ $b->product->name }}</a></td>
                            <td class="hidden text-slate-600 sm:table-cell">{{ $b->batch_no }}</td>
                            <td>@include('inventory._expiry', ['batch' => $b])</td>
                            <td class="num">{{ number_format($b->quantity) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8">
                            <div class="mx-auto max-w-xs rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 px-4 py-5 text-center text-sm text-emerald-800">No batches are expired or close to expiry.</div>
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

{{-- Activity --}}
<section aria-labelledby="activity-heading" class="mt-6 space-y-3">
    <h2 id="activity-heading" class="kt-rise kt-section" style="--d:0ms">Activity</h2>

    <div class="grid gap-6 xl:grid-cols-2">
        {{-- Recent transactions --}}
        <div class="kt-rise card flex flex-col p-5" style="--d:60ms">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="card-title">Recent transactions</h3>
                    <p class="text-xs text-slate-500">Latest sales, purchases and payments</p>
                </div>
                <a href="{{ route('sales.index') }}" class="text-sm font-semibold text-navy-700 underline-offset-4 hover:text-gold-600 hover:underline">View sales</a>
            </div>

            <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($recentTransactions as $t)
                @php
                    $icon = match ($t['kind']) { 'Sale' => 'cart', 'Purchase' => 'truck', default => 'cash' };
                @endphp
                <li class="flex items-center gap-3 py-3 {{ $t['void'] ? 'opacity-50' : '' }}">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $t['in'] ? 'bg-emerald-50 text-emerald-700' : 'bg-navy-50 text-navy-800' }}" aria-hidden="true">
                        <x-icon :name="$icon" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ $t['url'] }}" class="block truncate text-sm font-semibold text-navy-900 hover:text-gold-600">{{ $t['ref'] }}
                            @if ($t['void'])<span class="badge badge-gray ml-1 align-middle">Cancelled</span>@endif
                        </a>
                        <p class="truncate text-xs text-slate-500">{{ $t['kind'] }} · {{ $t['party'] ?? '—' }} · {{ $t['when']->diffForHumans() }}</p>
                    </div>
                    <span class="shrink-0 text-sm font-semibold tabular-nums {{ $t['in'] ? 'text-emerald-700' : 'text-navy-900' }}"><x-money :value="$t['amount']" /></span>
                </li>
            @empty
                <li class="py-10">
                    <div class="mx-auto max-w-xs rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">No transactions yet. Create a purchase to receive stock, then a sales invoice.</div>
                </li>
            @endforelse
            </ul>
        </div>

        {{-- Recent stock activity --}}
        <div class="kt-rise card flex flex-col p-5" style="--d:140ms">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="card-title">Recent stock activity</h3>
                    <p class="text-xs text-slate-500">Latest stock movements</p>
                </div>
                @if ($me->hasPermission('inventory'))
                    <a href="{{ route('inventory.movements') }}" class="text-sm font-semibold text-navy-700 underline-offset-4 hover:text-gold-600 hover:underline">All movements</a>
                @endif
            </div>

            <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($recentMovements as $m)
                <li class="flex items-center gap-3 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $m->quantity < 0 ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-700' }}" aria-hidden="true">
                        <x-icon name="archive" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-navy-900">{{ $m->product->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $m->label }} · {{ $m->user?->name ?? '—' }} · {{ $m->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums {{ $m->quantity < 0 ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ number_format($m->quantity) }}</span>
                </li>
            @empty
                <li class="py-10">
                    <div class="mx-auto max-w-xs rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">No stock activity yet. Add a product with opening stock to get started.</div>
                </li>
            @endforelse
            </ul>
        </div>
    </div>
</section>
@endsection
