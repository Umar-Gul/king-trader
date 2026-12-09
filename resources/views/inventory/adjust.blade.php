@extends('layouts.app')
@section('title', 'Adjust stock')

@section('content')
@php
    $oldDirection = old('direction', 'decrease');
    $oldReason = old('reason');
    $unitCost = (float) $batch->purchase_price;
    $unit = $batch->product->unit;
@endphp

<x-page-header title="Adjust stock" :subtitle="$batch->product->name . ' · Batch ' . $batch->batch_no">
    <a href="{{ route('products.show', $batch->product_id) }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back to product</a>
</x-page-header>

{{-- Batch summary --}}
<div class="grid gap-4 sm:grid-cols-3">
    <div class="card relative flex items-start gap-4 overflow-hidden p-5">
        <span class="absolute inset-y-0 left-0 w-1 bg-navy-800" aria-hidden="true"></span>
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-navy-800 text-gold-300" aria-hidden="true"><x-icon name="archive" class="h-6 w-6" /></span>
        <span class="min-w-0">
            <span class="block text-xs font-medium uppercase tracking-wide text-slate-500">In this batch</span>
            <span class="mt-1 block text-2xl font-semibold tabular-nums text-navy-900">{{ number_format($batch->quantity) }} <span class="text-base font-medium text-slate-500">{{ $unit }}</span></span>
        </span>
    </div>
    <div class="card relative flex items-start gap-4 overflow-hidden p-5">
        <span class="absolute inset-y-0 left-0 w-1 bg-amber-500" aria-hidden="true"></span>
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700" aria-hidden="true"><x-icon name="clock" class="h-6 w-6" /></span>
        <span class="min-w-0">
            <span class="block text-xs font-medium uppercase tracking-wide text-slate-500">Expiry</span>
            <span class="mt-1 block text-base font-semibold text-navy-900">@include('inventory._expiry', ['batch' => $batch])</span>
        </span>
    </div>
    <div class="card relative flex items-start gap-4 overflow-hidden p-5">
        <span class="absolute inset-y-0 left-0 w-1 bg-gold-500" aria-hidden="true"></span>
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gold-100 text-gold-700" aria-hidden="true"><x-icon name="cash" class="h-6 w-6" /></span>
        <span class="min-w-0">
            <span class="block text-xs font-medium uppercase tracking-wide text-slate-500">Unit cost</span>
            <span class="mt-1 block text-2xl font-semibold tabular-nums text-navy-900">Rs {{ number_format($unitCost, 2) }}</span>
        </span>
    </div>
</div>

<form method="POST" action="{{ route('inventory.adjust.store', $batch) }}" id="adjust-form" class="mt-6 grid gap-6 lg:grid-cols-3">
    @csrf

    <div class="space-y-6 lg:col-span-2">
        {{-- Step 1 --}}
        <section class="card overflow-hidden" aria-labelledby="step1">
            <div class="card-header">
                <h2 id="step1" class="card-title"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-navy-800 text-xs text-gold-300">1</span>What do you want to do?</h2>
            </div>
            <div class="card-body">
                <fieldset>
                    <legend class="sr-only">Add or remove stock</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-slate-200 p-4 transition hover:border-rose-300 has-[:checked]:border-rose-500 has-[:checked]:bg-rose-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-gold-400">
                            <input type="radio" name="direction" value="decrease" class="mt-1 accent-rose-600" @checked($oldDirection === 'decrease')>
                            <span>
                                <span class="block font-semibold text-slate-900">Remove stock</span>
                                <span class="mt-0.5 block text-sm text-slate-500">Damaged, expired, lost, or the count was too high.</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-slate-200 p-4 transition hover:border-emerald-300 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-gold-400">
                            <input type="radio" name="direction" value="increase" class="mt-1 accent-emerald-600" @checked($oldDirection === 'increase')>
                            <span>
                                <span class="block font-semibold text-slate-900">Add stock</span>
                                <span class="mt-0.5 block text-sm text-slate-500">The count was too low, or stock was found on the shelf.</span>
                            </span>
                        </label>
                    </div>
                </fieldset>
                @error('direction') <p class="field-error mt-2">{{ $message }}</p> @enderror
            </div>
        </section>

        {{-- Step 2 --}}
        <section class="card overflow-hidden" aria-labelledby="step2">
            <div class="card-header">
                <h2 id="step2" class="card-title"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full bg-navy-800 text-xs text-gold-300">2</span>How much and why?</h2>
            </div>
            <div class="card-body grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="quantity" class="label">Quantity ({{ $unit }})</label>
                    <input id="quantity" name="quantity" type="number" min="1" inputmode="numeric" value="{{ old('quantity') }}" required class="input @error('quantity') input-error @enderror" placeholder="0">
                    <p class="hint">Whole units only.</p>
                    @error('quantity') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="reason" class="label">Reason</label>
                    <select id="reason" name="reason" required class="input @error('reason') input-error @enderror">
                        <option value="">Choose a reason</option>
                        <optgroup label="Remove stock" data-group="decrease">
                            @foreach ($removeReasons as $key => $label)
                                <option value="{{ $key }}" @selected($oldReason === $key)>{{ $label }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Add stock" data-group="increase">
                            @foreach ($addReasons as $key => $label)
                                <option value="{{ $key }}" @selected($oldReason === $key)>{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                    @error('reason') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="note" class="label">Note <span class="font-normal text-slate-500">(required for "Other")</span></label>
                    <input id="note" name="note" value="{{ old('note') }}" maxlength="200" class="input @error('note') input-error @enderror" placeholder="For example: bottle broke on the shelf">
                    @error('note') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        @unless ($isAdmin)
            <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="note">
                <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                <p>Staff can write off up to <strong>Rs {{ number_format($writeOffLimit, 2) }}</strong> per entry. Larger write-offs need an administrator.</p>
            </div>
        @endunless
    </div>

    {{-- Preview and actions --}}
    <aside class="lg:sticky lg:top-6 lg:self-start">
        <section class="card overflow-hidden" aria-labelledby="preview-heading" aria-live="polite">
            <div class="card-header"><h2 id="preview-heading" class="card-title">Preview</h2></div>
            <div class="card-body space-y-4">
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-slate-500">Now</dt>
                        <dd id="pv-before" class="mt-1 text-lg font-semibold tabular-nums text-navy-900">{{ number_format($batch->quantity) }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Change</dt>
                        <dd id="pv-change" class="mt-1 text-lg font-semibold tabular-nums text-slate-400">—</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">After saving</dt>
                        <dd id="pv-after" class="mt-1 text-lg font-semibold tabular-nums text-slate-400">—</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Value at cost</dt>
                        <dd id="pv-value" class="mt-1 text-lg font-semibold tabular-nums text-slate-400">—</dd>
                    </div>
                </dl>
                <p id="pv-message" class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">Enter a quantity to see the new stock level.</p>

                <div class="flex flex-col gap-2 pt-2">
                    <button type="submit" class="btn btn-gold w-full">Save adjustment</button>
                    <a href="{{ route('products.show', $batch->product_id) }}" class="btn btn-outline w-full">Cancel</a>
                </div>
            </div>
        </section>
    </aside>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('adjust-form');
        if (!form) return;

        var current = {{ (int) $batch->quantity }};
        var unitCost = {{ json_encode(round($unitCost, 2)) }};
        var unit = {{ json_encode($unit) }};
        var qtyInput = document.getElementById('quantity');
        var reason = document.getElementById('reason');
        var message = document.getElementById('pv-message');
        var pvBefore = document.getElementById('pv-before');
        var pvChange = document.getElementById('pv-change');
        var pvAfter = document.getElementById('pv-after');
        var pvValue = document.getElementById('pv-value');

        function selectedDirection() {
            var checked = form.querySelector('input[name="direction"]:checked');
            return checked ? checked.value : 'decrease';
        }

        function fmt(n) {
            return n.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function setNeutral(text) {
            pvChange.textContent = '—'; pvChange.className = 'mt-1 text-lg font-semibold tabular-nums text-slate-400';
            pvAfter.textContent = '—'; pvAfter.className = 'mt-1 text-lg font-semibold tabular-nums text-slate-400';
            pvValue.textContent = '—'; pvValue.className = 'mt-1 text-lg font-semibold tabular-nums text-slate-400';
            message.textContent = text;
            message.className = 'rounded-lg bg-slate-50 p-3 text-sm text-slate-600';
        }

        function updatePreview() {
            var qty = parseInt(qtyInput.value, 10);
            var dir = selectedDirection();

            // Show only the reasons that match the chosen direction.
            Array.prototype.forEach.call(reason.querySelectorAll('optgroup'), function (group) {
                var show = group.getAttribute('data-group') === dir;
                group.hidden = !show;
                Array.prototype.forEach.call(group.querySelectorAll('option'), function (o) { o.disabled = !show; });
            });
            var chosen = reason.options[reason.selectedIndex];
            if (chosen && chosen.disabled) reason.value = '';

            if (!qty || qty < 1) {
                setNeutral('Enter a quantity to see the new stock level.');
                return;
            }

            var after = dir === 'decrease' ? current - qty : current + qty;
            if (after < 0) {
                setNeutral('There are only ' + current + ' ' + unit + ' in this batch, so you cannot remove ' + qty + '.');
                message.className = 'rounded-lg bg-rose-50 p-3 text-sm font-medium text-rose-700';
                return;
            }

            var isRemove = dir === 'decrease';
            pvChange.textContent = (isRemove ? '−' : '+') + qty;
            pvChange.className = 'mt-1 text-lg font-semibold tabular-nums ' + (isRemove ? 'text-rose-600' : 'text-emerald-700');
            pvAfter.textContent = after.toLocaleString('en-PK');
            pvAfter.className = 'mt-1 text-lg font-semibold tabular-nums text-navy-900';
            pvValue.textContent = 'Rs ' + fmt(qty * unitCost);
            pvValue.className = 'mt-1 text-lg font-semibold tabular-nums text-navy-900';
            message.textContent = (isRemove ? 'Remove ' : 'Add ') + qty + ' ' + unit + ' from batch ' + {{ json_encode($batch->batch_no) }} + '.';
            message.className = 'rounded-lg bg-slate-50 p-3 text-sm text-slate-600';
        }

        Array.prototype.forEach.call(form.querySelectorAll('input[name="direction"]'), function (r) { r.addEventListener('change', updatePreview); });
        qtyInput.addEventListener('input', updatePreview);
        reason.addEventListener('change', updatePreview);
        updatePreview();
    });
</script>
@endsection
