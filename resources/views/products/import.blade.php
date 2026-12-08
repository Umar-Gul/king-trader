@extends('layouts.app')
@section('title', 'Import products')

@section('content')
<x-page-header title="Import products" subtitle="Add many products at once from a CSV file.">
    <a href="{{ route('products.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back to products</a>
    <a href="{{ route('products.import.template') }}" class="btn btn-outline">Download template</a>
</x-page-header>

@if ($result)
    @if ($result['warnings'])
        <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <ul class="list-inside list-disc">@foreach ($result['warnings'] as $w)<li>{{ $w }}</li>@endforeach</ul>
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

<form method="POST" action="{{ route('products.import.store') }}" enctype="multipart/form-data" class="card card-body max-w-2xl space-y-4">
    @csrf
    <div>
        <label for="file" class="label">CSV file</label>
        <input id="file" name="file" type="file" accept=".csv,text/csv" required class="input @error('file') input-error @enderror">
        @error('file') <p class="field-error">{{ $message }}</p> @enderror
        <p class="hint">Up to 2,000 rows. If any row has a problem, nothing is imported, so you can fix the file and upload it again safely.</p>
    </div>
    <button type="submit" class="btn btn-gold">Import products</button>
</form>

<div class="card mt-6 overflow-hidden">
    <div class="card-header"><h2 class="card-title">Columns</h2></div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Column</th><th>Needed</th><th>What to enter</th></tr></thead>
            <tbody>
                <tr><td class="font-medium">name</td><td>Yes</td><td>Product name. Must not already exist.</td></tr>
                <tr><td class="font-medium">category</td><td>Yes</td><td>The exact name of an existing category.</td></tr>
                <tr><td class="font-medium">purchase_price</td><td>Yes</td><td>Cost per unit, for example 340 or 980.40.</td></tr>
                <tr><td class="font-medium">wholesale_price</td><td>No</td><td>Selling price. If blank it starts equal to the purchase price.</td></tr>
                <tr><td class="font-medium">unit</td><td>No</td><td>{{ implode(', ', config('kingtrader.units')) }}. Default is Piece.</td></tr>
                <tr><td class="font-medium">sku</td><td>No</td><td>Leave blank to generate one automatically.</td></tr>
                <tr><td class="font-medium">reorder_level</td><td>No</td><td>Low-stock alert quantity. Default 0.</td></tr>
                <tr><td class="font-medium">has_expiry</td><td>No</td><td>yes or no. Default yes.</td></tr>
                <tr><td class="font-medium">manufacturer, notes</td><td>No</td><td>Free text.</td></tr>
                <tr><td class="font-medium">opening_qty, batch_no, expiry_date</td><td>No</td><td>Only if you want opening stock now. Batch number is needed, and a future expiry date (YYYY-MM-DD) for products that expire. Otherwise receive stock with a purchase.</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
