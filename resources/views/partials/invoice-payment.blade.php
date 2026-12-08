{{-- Discount, payment and live totals shared by the sales and purchase forms. --}}
<div class="grid gap-6 lg:grid-cols-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Discount and payment</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div>
                <label for="discount" class="label">Discount (amount)</label>
                <input id="discount" name="discount" type="number" step="0.01" min="0" value="{{ old('discount', '0') }}" class="input">
            </div>
            <div>
                <label for="payment_type" class="label">Payment type</label>
                <select id="payment_type" name="payment_type" class="input">
                    <option value="cash" @selected(old('payment_type', 'cash') === 'cash')>Cash (paid in full)</option>
                    <option value="credit" @selected(old('payment_type') === 'credit')>Credit (nothing paid now)</option>
                    <option value="partial" @selected(old('payment_type') === 'partial')>Partial payment</option>
                </select>
            </div>
            <div id="paid-wrap" class="hidden">
                <label for="paid" class="label">Amount paid now</label>
                <input id="paid" name="paid" type="number" step="0.01" min="0" value="{{ old('paid') }}" class="input">
            </div>
            <div id="method-wrap">
                <label for="method" class="label">Paid by</label>
                <select id="method" name="method" class="input">
                    @foreach (\App\Models\Payment::METHODS as $key => $text)
                        <option value="{{ $key }}" @selected(old('method', 'cash') === $key)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="label">Note</label>
                <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255" placeholder="Optional" class="input">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">Totals</h2></div>
        <dl class="space-y-2 p-5 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="tabular-nums" id="t-subtotal">0.00</dd></div>
            <div class="flex justify-between border-t border-slate-100 pt-2 text-lg font-semibold text-navy-900"><dt>Invoice total</dt><dd class="tabular-nums" id="t-total">0.00</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Paid now</dt><dd class="tabular-nums" id="t-paid">0.00</dd></div>
            <div class="flex justify-between font-semibold text-red-600"><dt>Added to balance</dt><dd class="tabular-nums" id="t-due">0.00</dd></div>
        </dl>
        <div class="border-t border-slate-200 p-5">
            <button type="submit" class="btn btn-gold w-full">{{ $submit }}</button>
        </div>
    </div>
</div>
