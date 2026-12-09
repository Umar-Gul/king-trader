<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%230a1c38'/%3E%3Ctext x='32' y='43' font-family='Arial' font-weight='700' font-size='30' text-anchor='middle' fill='%23ebcc55'%3EKT%3C/text%3E%3C/svg%3E">
    <title>@yield('title', 'Dashboard') | {{ config('kingtrader.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
@php
    $user = auth()->user();
    $menu = [
        'Overview' => [
            ['Dashboard', 'dashboard', 'home', 'dashboard', null],
        ],
        'Trading' => [
            ['Sales invoices', 'sales.index', 'cart', 'sales.*', 'sales'],
            ['Purchases', 'purchases.index', 'truck', 'purchases.*', 'purchases'],
            ['Quick buy', 'purchases.quick', 'plus', 'purchases.quick*', 'purchases'],
            ['Demand lists', 'demand-lists.index', 'plus', 'demand-lists*', 'purchases'],
            ['Sales returns', 'sale-returns.index', 'swap', 'sale-returns.*', 'returns'],
            ['Purchase returns', 'purchase-returns.index', 'swap', 'purchase-returns.*', 'returns'],
        ],
        'Accounts' => [
            ['Receipts & payments', 'payments.index', 'cash', 'payments.*', 'payments'],
        ],
        'Reports' => [
            ['Reports', 'reports.index', 'chart', 'reports.*', 'reports'],
        ],
        'Inventory' => [
            ['Products', 'products.index', 'cube', 'products.*', 'products'],
            ['Price list', 'price-list.index', 'cash', 'price-list.*', 'products'],
            ['Categories', 'categories.index', 'tag', 'categories.*', 'products'],
            ['Stock & batches', 'inventory.index', 'archive', 'inventory.*', 'inventory'],
        ],
        'Parties' => [
            ['Suppliers', 'suppliers.index', 'truck', 'suppliers.*', 'suppliers'],
            ['Customers', 'customers.index', 'users', 'customers.*', 'customers'],
        ],
        'System' => [
            ['Users', 'users.index', 'users', 'users.*', 'settings'],
            ['Business settings', 'settings.edit', 'pencil', 'settings.*', 'settings'],
        ],
    ];
@endphp

<div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-navy-950/60 lg:hidden"></div>

<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-navy-900 transition-transform duration-200 lg:translate-x-0 print:hidden">
    <div class="flex items-center gap-3 border-b border-navy-700 px-5 py-4">
        <img src="{{ asset('images/king-trader-logo-transparent.png') }}" alt="King Trader Surgical Supplier" class="h-12 w-auto max-w-full">
        <button type="button" data-sidebar-toggle class="ml-auto text-navy-200 hover:text-white lg:hidden" aria-label="Close menu">
            <x-icon name="close" />
        </button>
    </div>

    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
        @foreach ($menu as $group => $items)
            @php $visible = collect($items)->filter(fn ($i) => $i[4] === null || $user->hasPermission($i[4])); @endphp
            @if ($visible->isNotEmpty())
                <div>
                    <p class="mb-1 px-3 text-xs font-medium text-navy-300">{{ $group }}</p>
                    <div class="space-y-0.5">
                        @foreach ($visible as [$label, $route, $icon, $pattern])
                            <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($pattern) ? 'nav-link-active' : '' }}">
                                <x-icon :name="$icon" class="h-5 w-5 shrink-0" />
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-navy-700 p-4">
        <div class="mb-3 flex items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-navy-700 text-sm font-semibold text-gold-300">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 leading-tight">
                <a href="{{ route('account.edit') }}" title="My account and password" class="block truncate text-sm font-medium text-white hover:text-gold-300">{{ $user->name }}</a>
                <span class="block text-xs text-navy-300">{{ $user->isAdmin() ? 'Administrator' : 'Staff' }}</span>
            </span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link w-full cursor-pointer"><x-icon name="logout" class="h-5 w-5" /> Sign out</button>
        </form>
    </div>
</aside>

<div class="lg:pl-64 print:pl-0">
    <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 lg:hidden print:hidden">
        <button type="button" data-sidebar-toggle class="rounded-md p-1.5 text-navy-800 hover:bg-slate-100" aria-label="Open menu">
            <x-icon name="menu" class="h-6 w-6" />
        </button>
        <span class="text-sm font-semibold text-navy-900">{{ config('kingtrader.name') }}</span>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if (session('success'))
            <div data-autodismiss class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-medium">Please fix the following:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
