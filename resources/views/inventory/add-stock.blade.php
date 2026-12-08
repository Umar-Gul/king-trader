@extends('layouts.app')
@section('title', 'Add stock')

@section('content')
<x-page-header title="Add stock" subtitle="Record stock that is already on your shelves. Supplier purchases will be received through purchase invoices.">
    <a href="{{ route('inventory.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<form method="POST" action="{{ route('inventory.store') }}" class="card card-body max-w-3xl grid gap-4 sm:grid-cols-2">
    @csrf
    <div class="sm:col-span-2">
        <label for="product_id" class="label">Product</label>
        <select id="product_id" name="product_id" data-fill="1" required class="input @error('product_id') input-error @enderror">
            <option value="">Select product</option>
            @foreach ($products as $p)
                <option value="{{ $p->id }}" data-cost="{{ $p->purchase_price }}" data-expiry="{{ $p->has_expiry ? 1 : 0 }}" @selected(old('product_id', $selected) == $p->id)>{{ $p->name }} ({{ $p->sku }})</option>
            @endforeach
        </select>
        @error('product_id') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="batch_no" class="label">Batch number</label>
        <input id="batch_no" name="batch_no" value="{{ old('batch_no') }}" required class="input @error('batch_no') input-error @enderror">
        <p class="hint">Use an existing batch number to top up that batch.</p>
        @error('batch_no') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="expiry_date" class="label">Expiry date</label>
        <input id="expiry_date" name="expiry_date" type="date" value="{{ old('expiry_date') }}" class="input @error('expiry_date') input-error @enderror">
        <p id="expiry_note" class="hint">Select a product first.</p>
        @error('expiry_date') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="quantity" class="label">Quantity</label>
        <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity') }}" required class="input @error('quantity') input-error @enderror">
        @error('quantity') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="purchase_price" class="label">Cost per unit</label>
        <input id="purchase_price" name="purchase_price" type="number" step="0.01" min="0" value="{{ old('purchase_price') }}" @if (old('purchase_price') !== null) data-touched="1" @endif required class="input @error('purchase_price') input-error @enderror">
        @error('purchase_price') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="notes" class="label">Note</label>
        <input id="notes" name="notes" value="{{ old('notes') }}" placeholder="Optional" class="input">
    </div>
    <div class="flex gap-2 sm:col-span-2">
        <button type="submit" class="btn btn-gold">Add stock</button>
        <a href="{{ route('inventory.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
@endsection
