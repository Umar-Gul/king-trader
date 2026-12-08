@extends('layouts.app')
@section('title', 'New sales invoice')

@section('content')
<x-page-header title="New sales invoice" subtitle="Stock is taken automatically from the batches that expire first.">
    <a href="{{ route('sales.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<form id="invoice-form" method="POST" action="{{ route('sales.store') }}" data-kind="sale"
      data-lookup="{{ route('lookup.products') }}" data-old="{{ json_encode($oldLines) }}" class="space-y-6">
    @csrf
    <div class="card">
        <div class="card-header"><h2 class="card-title">Customer and date</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="customer_id" class="label">Customer</label>
                <select id="customer_id" name="customer_id" required class="input @error('customer_id') input-error @enderror">
                    <option value="">Select customer</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected($selectedCustomer == $c->id)>{{ $c->name }}@if ($c->balance > 0) — owes {{ number_format($c->balance, 2) }}@endif</option>
                    @endforeach
                </select>
                @error('customer_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="invoice_date" class="label">Invoice date</label>
                <input id="invoice_date" name="invoice_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('invoice_date', today()->toDateString()) }}" required class="input">
            </div>
        </div>
    </div>

    @include('partials.invoice-items', ['kind' => 'sale'])
    @include('partials.invoice-payment', ['submit' => 'Post invoice'])
</form>
@endsection
