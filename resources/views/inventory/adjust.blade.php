@extends('layouts.app')
@section('title', 'Adjust stock')

@section('content')
<x-page-header title="Adjust stock" :subtitle="$batch->product->name . ' · batch ' . $batch->batch_no">
    <a href="{{ route('products.show', $batch->product_id) }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<div class="grid max-w-3xl gap-4 sm:grid-cols-2">
    <x-stat-card title="Quantity in this batch" :value="number_format($batch->quantity) . ' ' . $batch->product->unit" icon="archive" tone="navy" />
    <div class="card flex items-center p-4 text-sm">
        <div>
            <div class="text-slate-500">Expiry</div>
            <div class="font-medium">@include('inventory._expiry', ['batch' => $batch])</div>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('inventory.adjust.store', $batch) }}" class="card card-body mt-4 grid max-w-3xl gap-4 sm:grid-cols-2">
    @csrf
    <div>
        <label for="direction" class="label">Adjustment</label>
        <select id="direction" name="direction" class="input">
            <option value="decrease" @selected(old('direction') === 'decrease')>Remove stock (damage, loss, count correction)</option>
            <option value="increase" @selected(old('direction') === 'increase')>Add stock (count correction)</option>
        </select>
    </div>
    <div>
        <label for="quantity" class="label">Quantity</label>
        <input id="quantity" name="quantity" type="number" min="1" value="{{ old('quantity') }}" required class="input @error('quantity') input-error @enderror">
        @error('quantity') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="notes" class="label">Reason</label>
        <input id="notes" name="notes" value="{{ old('notes') }}" required class="input @error('notes') input-error @enderror">
        @error('notes') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="flex gap-2 sm:col-span-2">
        <button type="submit" class="btn btn-gold">Save adjustment</button>
        <a href="{{ route('products.show', $batch->product_id) }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
@endsection
