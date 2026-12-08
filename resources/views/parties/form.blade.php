@extends('layouts.app')
@section('title', ($party ? 'Edit ' : 'Add ') . $type)

@php $creating = ! $party; @endphp

@section('content')
<x-page-header :title="$creating ? 'Add ' . $type : 'Edit ' . $party->name" />

<form method="POST" action="{{ $creating ? route($routeBase . '.store') : route($routeBase . '.update', $party) }}" class="max-w-4xl space-y-6">
    @csrf
    @unless ($creating) @method('PUT') @endunless

    <div class="card">
        <div class="card-header"><h2 class="card-title">Contact details</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="label">{{ $label }} name</label>
                <input id="name" name="name" value="{{ old('name', $party->name ?? '') }}" required class="input @error('name') input-error @enderror">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="contact_person" class="label">Contact person</label>
                <input id="contact_person" name="contact_person" value="{{ old('contact_person', $party->contact_person ?? '') }}" class="input">
            </div>
            <div>
                <label for="phone" class="label">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $party->phone ?? '') }}" class="input">
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $party->email ?? '') }}" class="input @error('email') input-error @enderror">
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="city" class="label">City</label>
                <input id="city" name="city" value="{{ old('city', $party->city ?? '') }}" class="input">
            </div>
            <div class="sm:col-span-2">
                <label for="address" class="label">Address</label>
                <input id="address" name="address" value="{{ old('address', $party->address ?? '') }}" class="input">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Terms and balance</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div>
                <label for="credit_days" class="label">Credit days</label>
                <input id="credit_days" name="credit_days" type="number" min="0" max="365" value="{{ old('credit_days', $party->credit_days ?? 0) }}" required class="input @error('credit_days') input-error @enderror">
                <p class="hint">0 means cash. Otherwise payment is due this many days after the invoice.</p>
                @error('credit_days') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            @if ($type === 'customer')
                <div>
                    <label for="credit_limit" class="label">Credit limit</label>
                    <input id="credit_limit" name="credit_limit" type="number" step="0.01" min="0" value="{{ old('credit_limit', $party->credit_limit ?? '0.00') }}" required class="input @error('credit_limit') input-error @enderror">
                    <p class="hint">0 means no limit is enforced.</p>
                    @error('credit_limit') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            @endif
            <div>
                <label for="opening_balance" class="label">Opening balance ({{ $balanceLabel }})</label>
                @if ($creating)
                    <input id="opening_balance" name="opening_balance" type="number" step="0.01" min="0" value="{{ old('opening_balance', '0.00') }}" required class="input @error('opening_balance') input-error @enderror">
                    <p class="hint">Amount already {{ $type === 'supplier' ? 'owed to this supplier' : 'owed by this customer' }} when you start using the system.</p>
                    @error('opening_balance') <p class="field-error">{{ $message }}</p> @enderror
                @else
                    <input id="opening_balance" type="text" value="{{ number_format($party->opening_balance, 2) }}" disabled class="input">
                    <p class="hint">Fixed after creation. Balances change only through invoices, payments and returns.</p>
                @endif
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="label">Notes</label>
                <textarea id="notes" name="notes" rows="2" class="input">{{ old('notes', $party->notes ?? '') }}</textarea>
            </div>
            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $party->is_active ?? true))> Active
            </label>
        </div>
    </div>

    <div class="flex gap-2">
        <button type="submit" class="btn btn-gold">{{ $creating ? 'Save ' . $type : 'Save changes' }}</button>
        <a href="{{ route($routeBase . '.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
@endsection
