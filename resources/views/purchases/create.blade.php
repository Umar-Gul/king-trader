@extends('layouts.app')
@section('title', 'New purchase')

@section('content')
<x-page-header title="New purchase invoice" subtitle="Posting receives the stock into the batches you enter.">
    <a href="{{ route('purchases.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<form id="invoice-form" method="POST" action="{{ route('purchases.store') }}" data-kind="purchase"
      data-lookup="{{ route('lookup.products') }}" data-old="{{ json_encode($oldLines) }}" class="space-y-6">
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

    @include('partials.invoice-items', ['kind' => 'purchase'])
    @include('partials.invoice-payment', ['submit' => 'Post purchase and receive stock'])
</form>
@endsection
