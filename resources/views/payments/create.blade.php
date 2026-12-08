@php $isReceipt = $type === 'receipt'; @endphp
@extends('layouts.app')
@section('title', $isReceipt ? 'Receive payment' : 'Pay supplier')

@section('content')
<x-page-header :title="$isReceipt ? 'Receive payment from customer' : 'Pay supplier'" :subtitle="$isReceipt ? 'Reduces what the customer owes you.' : 'Reduces what you owe the supplier.'">
    <a href="{{ route('payments.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<form method="POST" action="{{ route('payments.store') }}" class="card card-body grid max-w-3xl gap-4 sm:grid-cols-2">
    @csrf
    <input type="hidden" name="type" value="{{ $type }}">
    <div class="sm:col-span-2">
        <label for="party_id" class="label">{{ $isReceipt ? 'Customer' : 'Supplier' }}</label>
        <select id="party_id" name="party_id" required class="input @error('party_id') input-error @enderror">
            <option value="">Select {{ $isReceipt ? 'customer' : 'supplier' }}</option>
            @foreach ($parties as $p)
                <option value="{{ $p->id }}" @selected($selected == $p->id)>{{ $p->name }} — outstanding {{ number_format($p->balance, 2) }}</option>
            @endforeach
        </select>
        <p class="hint">Only {{ $isReceipt ? 'customers' : 'suppliers' }} with an outstanding balance are listed.</p>
        @error('party_id') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="amount" class="label">Amount</label>
        <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required class="input @error('amount') input-error @enderror">
        @error('amount') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="method" class="label">Method</label>
        <select id="method" name="method" class="input">
            @foreach (\App\Models\Payment::METHODS as $key => $text)
                <option value="{{ $key }}" @selected(old('method', 'cash') === $key)>{{ $text }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="payment_date" class="label">Date</label>
        <input id="payment_date" name="payment_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('payment_date', today()->toDateString()) }}" required class="input">
    </div>
    <div>
        <label for="notes" class="label">Note</label>
        <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255" placeholder="Cheque number, reference..." class="input">
    </div>
    <div class="flex gap-2 sm:col-span-2">
        <button type="submit" class="btn btn-gold">{{ $isReceipt ? 'Record receipt' : 'Record payment' }}</button>
        <a href="{{ route('payments.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
@endsection
