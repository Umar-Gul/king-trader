@extends('layouts.app')
@section('title', 'Business settings')

@section('content')
<x-page-header title="Business settings" subtitle="These details are printed at the top of every invoice, voucher and credit note." />

<form method="POST" action="{{ route('settings.update') }}" class="card card-body grid max-w-3xl gap-4 sm:grid-cols-2">
    @csrf @method('PUT')
    <div class="sm:col-span-2">
        <label for="business_name" class="label">Business name</label>
        <input id="business_name" name="business_name" value="{{ old('business_name', $biz['name']) }}" required class="input @error('business_name') input-error @enderror">
        @error('business_name') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="business_address" class="label">Address</label>
        <input id="business_address" name="business_address" value="{{ old('business_address', $biz['address']) }}" class="input">
    </div>
    <div>
        <label for="business_phone" class="label">Phone</label>
        <input id="business_phone" name="business_phone" value="{{ old('business_phone', $biz['phone']) }}" class="input">
    </div>
    <div>
        <label for="business_email" class="label">Email</label>
        <input id="business_email" name="business_email" type="email" value="{{ old('business_email', $biz['email']) }}" class="input @error('business_email') input-error @enderror">
        @error('business_email') <p class="field-error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label for="business_tax_no" class="label">NTN / tax registration number</label>
        <input id="business_tax_no" name="business_tax_no" value="{{ old('business_tax_no', $biz['tax_no']) }}" class="input">
    </div>
    <div class="sm:col-span-2">
        <label for="invoice_terms" class="label">Invoice terms (printed at the bottom)</label>
        <textarea id="invoice_terms" name="invoice_terms" rows="3" class="input">{{ old('invoice_terms', $biz['terms']) }}</textarea>
    </div>
    <div class="sm:col-span-2"><button type="submit" class="btn btn-gold">Save settings</button></div>
</form>
@endsection
