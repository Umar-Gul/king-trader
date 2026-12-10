@extends('layouts.app')
@section('title', 'Import products')

@section('content')
<x-page-header title="Import products" subtitle="Add many products at once from a CSV file.">
    <a href="{{ route('products.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back to products</a>
    <a href="{{ route('products.import.template') }}" class="btn btn-outline">Download template</a>
</x-page-header>

@if (auth()->user()->hasPermission('purchases'))
    <p class="mb-4 text-sm text-slate-600">Have a supplier purchase list? <a href="{{ route('purchases.create') }}" class="font-medium text-navy-700 underline">Upload it on the New purchase page</a>.</p>
@endif

@if ($preview)
    <div class="card mb-6 overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Review CSV import</h2>
            <p class="mt-1 text-sm text-slate-600">Nothing has been saved yet. {{ $preview['new_count'] }} new product(s); {{ count($preview['duplicates']) }} duplicate row(s) will be skipped.</p>
        </div>

        @if ($preview['warnings'])
            <div class="border-b border-slate-200 bg-amber-50 px-5 py-3 text-sm text-amber-900">
                <ul class="list-inside list-disc">@foreach ($preview['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($preview['duplicates'])
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Row</th><th>Product</th><th>Matched by</th><th class="num">Current purchase</th><th class="num">CSV purchase</th><th class="num">Current wholesale</th><th class="num">CSV wholesale</th><th>Action</th></tr></thead>
                    <tbody>
                    @foreach ($preview['duplicates'] as $duplicate)
                        <tr>
                            <td class="whitespace-nowrap">{{ $duplicate['row'] }}</td>
                            <td class="font-medium">
                                {{ $duplicate['name'] }}
                                @if ($duplicate['incoming_name'] !== $duplicate['name'])<div class="text-xs text-slate-500">CSV name: {{ $duplicate['incoming_name'] }}</div>@endif
                            </td>
                            <td>{{ $duplicate['matched_by'] }}</td>
                            <td class="num">{{ $duplicate['existing_purchase_price'] === null || $duplicate['existing_purchase_price'] === '' ? '—' : number_format((float) $duplicate['existing_purchase_price'], 2) }}</td>
                            <td class="num">{{ $duplicate['incoming_purchase_price'] === '' ? '—' : number_format((float) $duplicate['incoming_purchase_price'], 2) }}</td>
                            <td class="num">{{ $duplicate['existing_wholesale_price'] === null || $duplicate['existing_wholesale_price'] === '' ? '—' : number_format((float) $duplicate['existing_wholesale_price'], 2) }}</td>
                            <td class="num">{{ $duplicate['incoming_wholesale_price'] === '' ? '—' : number_format((float) $duplicate['incoming_wholesale_price'], 2) }}</td>
                            <td>Skip duplicate</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($preview['errors'])
            <div class="border-t border-slate-200 p-5">
                <h3 class="font-semibold text-red-700">Fix these rows before importing</h3>
                <ul class="mt-2 list-inside list-disc text-sm text-red-700">
                    @foreach ($preview['errors'] as $error)
                        <li>Row {{ $error['row'] }} ({{ $error['name'] ?: 'unnamed product' }}): {{ implode(' ', $error['messages']) }}</li>
                    @endforeach
                </ul>
            </div>
        @else
            <form method="POST" action="{{ route('products.import.commit') }}" class="border-t border-slate-200 p-5">
                @csrf
                <input type="hidden" name="token" value="{{ $previewToken }}">
                <button type="submit" class="btn btn-gold">
                    @if ($preview['duplicates']) Skip duplicates and import {{ $preview['new_count'] }} new product(s) @else Import {{ $preview['new_count'] }} product(s) @endif
                </button>
            </form>
        @endif
    </div>
@endif

@if ($result)
    @if ($result['warnings'])
        <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <ul class="list-inside list-disc">@foreach ($result['warnings'] as $w)<li>{{ $w }}</li>@endforeach</ul>
        </div>
    @endif

    @if (!empty($result['duplicates']))
        <div class="card mb-6 overflow-hidden">
            <div class="card-header">
                <h2 class="card-title">{{ count($result['duplicates']) }} duplicate row(s) {{ empty($result['errors']) ? 'skipped' : 'will be skipped' }}</h2>
                <p class="mt-1 text-sm text-slate-600">Existing products were not created again. Their quantities are still included in Purchase All. Compare the saved prices with the prices in your CSV.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Row</th><th>Product</th><th>Matched by</th><th class="num">Current purchase</th><th class="num">CSV purchase</th><th class="num">Current wholesale</th><th class="num">CSV wholesale</th><th>Action</th></tr></thead>
                    <tbody>
                    @foreach ($result['duplicates'] as $duplicate)
                        <tr>
                            <td class="whitespace-nowrap">{{ $duplicate['row'] }}</td>
                            <td class="font-medium">
                                {{ $duplicate['name'] }}
                                @if ($duplicate['incoming_name'] !== $duplicate['name'])<div class="text-xs text-slate-500">CSV name: {{ $duplicate['incoming_name'] }}</div>@endif
                            </td>
                            <td>{{ $duplicate['matched_by'] }}</td>
                            <td class="num">{{ $duplicate['existing_purchase_price'] === null || $duplicate['existing_purchase_price'] === '' ? '—' : number_format((float) $duplicate['existing_purchase_price'], 2) }}</td>
                            <td class="num">{{ $duplicate['incoming_purchase_price'] === '' ? '—' : number_format((float) $duplicate['incoming_purchase_price'], 2) }}</td>
                            <td class="num">{{ $duplicate['existing_wholesale_price'] === null || $duplicate['existing_wholesale_price'] === '' ? '—' : number_format((float) $duplicate['existing_wholesale_price'], 2) }}</td>
                            <td class="num">{{ $duplicate['incoming_wholesale_price'] === '' ? '—' : number_format((float) $duplicate['incoming_wholesale_price'], 2) }}</td>
                            <td>{{ empty($result['errors']) ? 'Skipped' : 'Will skip' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($result['errors'])
        <div class="card mb-6 overflow-hidden">
            <div class="card-header"><h2 class="card-title">{{ count($result['errors']) }} row(s) need fixing</h2></div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Row</th><th>Product</th><th>Problem</th></tr></thead>
                    <tbody>
                    @foreach ($result['errors'] as $e)
                        <tr>
                            <td class="whitespace-nowrap">{{ $e['row'] }}</td>
                            <td class="font-medium">{{ $e['name'] ?: '—' }}</td>
                            <td><ul class="list-inside list-disc text-red-700">@foreach ($e['messages'] as $msg)<li>{{ $msg }}</li>@endforeach</ul></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500">Row numbers match the line in your file, counting the header as row 1.</p>
        </div>
    @else
        <div class="mb-6 flex flex-wrap gap-3">
            <a href="{{ route('products.index') }}" class="btn btn-gold">View products</a>
            <a href="{{ route('purchases.create') }}" class="btn btn-outline">Receive stock with a purchase</a>
        </div>
    @endif
@endif

@if (! empty($purchaseLines) && auth()->user()->hasPermission('purchases'))
<div class="card card-body mb-6 flex max-w-2xl flex-wrap items-center justify-between gap-3">
    <div>
        <p class="font-semibold">{{ count($purchaseLines) }} imported product(s) ready to purchase</p>
        <p class="text-sm text-slate-600">Opens the purchase form with the same products, quantities and costs. Choose the supplier and post it to receive the stock.</p>
    </div>
    <a href="{{ route('purchases.create', ['from_import' => 1]) }}" class="btn btn-gold">Purchase All</a>
</div>
@endif

<form method="POST" action="{{ route('products.import.store') }}" enctype="multipart/form-data" class="card card-body max-w-2xl space-y-4">
    @csrf
    <div>
        <label for="file" class="label">CSV file</label>
        <input id="file" name="file" type="file" accept=".csv,text/csv" required class="input @error('file') input-error @enderror">
        @error('file') <p class="field-error">{{ $message }}</p> @enderror
        <p class="hint">Up to 2,000 rows. Required columns: name, purchase_price, opening_qty. Existing products are skipped. Fix any errors, then import.</p>
    </div>
    <button type="submit" class="btn btn-gold">Review CSV before import</button>
</form>

<div class="card mt-6 overflow-hidden">
    <div class="card-header"><h2 class="card-title">Columns</h2></div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Column</th><th>Needed</th><th>What to enter</th></tr></thead>
            <tbody>
                <tr><td class="font-medium">name</td><td>Yes</td><td>Product name.</td></tr>
                <tr><td class="font-medium">purchase_price</td><td>Yes</td><td>Cost per unit, for example 340 or 980.40.</td></tr>
                <tr><td class="font-medium">opening_qty</td><td>Yes</td><td>Quantity you are buying. After importing, click Purchase All to receive it.</td></tr>
            </tbody>
        </table>
    </div>
    <p class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500">Everything else is automatic: category General, unit Piece, sale price equal to cost (change it on the product later), and a generated SKU. Other columns are optional.</p>
</div>
@endsection
