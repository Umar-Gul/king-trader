@extends('layouts.app')
@section('title', 'New purchase')

@section('content')
<x-page-header title="New purchase invoice" subtitle="Posting receives the stock into the batches you enter.">
    <a href="{{ route('purchases.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<form id="invoice-form" method="POST" action="{{ route('purchases.store') }}" data-kind="purchase"
      data-lookup="{{ route('lookup.products') }}" data-new-product="{{ route('purchases.products.quick') }}"
      data-old="{{ json_encode($oldLines) }}" class="space-y-6">
    @csrf
    <div class="card">
        <div class="card-header"><h2 class="card-title">Supplier and date</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-3">
            <div>
                <label for="supplier_id" class="label">Supplier</label>
                <select id="supplier_id" name="supplier_id" required class="input @error('supplier_id') input-error @enderror">
                    <option value="">Select supplier</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected($selectedSupplier == $s->id)>{{ $s->name }}@if ($s->balance > 0) — we owe {{ number_format($s->balance, 2) }}@endif</option>
                    @endforeach
                </select>
                @error('supplier_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="invoice_date" class="label">Invoice date</label>
                <input id="invoice_date" name="invoice_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('invoice_date', today()->toDateString()) }}" required class="input">
            </div>
            <div>
                <label for="supplier_ref" class="label">Supplier's invoice number</label>
                <input id="supplier_ref" name="supplier_ref" value="{{ old('supplier_ref') }}" maxlength="60" class="input">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Product not in the list?</h2>
            <p class="mt-1 text-sm text-slate-600">Create it here. It is saved to the products list you choose and added to this purchase.</p>
        </div>
        <div class="card-body grid gap-4 sm:grid-cols-5">
            <div class="sm:col-span-2">
                <label for="np-name" class="label">Product name</label>
                <input id="np-name" type="text" maxlength="200" class="input">
            </div>
            <div>
                <label for="np-cost" class="label">Unit cost</label>
                <input id="np-cost" type="number" min="0" step="0.01" class="input">
            </div>
            <div>
                <label for="np-qty" class="label">Quantity</label>
                <input id="np-qty" type="number" min="1" step="1" value="1" class="input">
            </div>
            <div>
                <label for="np-list" class="label">Product list</label>
                <select id="np-list" class="input">
                    <option value="">Choose a list</option>
                    @foreach ($productLists as $list)
                        <option value="{{ $list->id }}">{{ $list->name }}</option>
                    @endforeach
                    <option value="new">+ New list…</option>
                </select>
                <input id="np-new-list" type="text" maxlength="100" placeholder="New list name" class="input mt-2 hidden">
            </div>
        </div>
        <div class="card-body flex flex-wrap items-center gap-3 border-t border-slate-200">
            <button type="button" id="np-add" class="btn btn-outline">Add product to list and this purchase</button>
            <p id="np-feedback" class="text-sm"></p>
        </div>
    </div>

    @include('partials.invoice-items', ['kind' => 'purchase'])
    @include('partials.invoice-payment', ['submit' => 'Post purchase and receive stock'])
</form>
@endsection
