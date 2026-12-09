@extends('layouts.app')
@section('title', 'Quick buy')

@section('content')
<x-page-header title="Quick buy" subtitle="For everyday purchases. Each line shows the wholesale price and margin while you type.">
    <a href="{{ route('purchases.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Purchases</a>
    <a href="{{ route('purchases.create') }}" class="btn btn-outline">Full purchase form or CSV</a>
</x-page-header>

<form id="quick-form" method="POST" action="{{ route('purchases.quick.store') }}" class="space-y-6">
    @csrf

    {{-- Supplier and date --}}
    <div class="card">
        <div class="card-header"><h2 class="card-title">1. Supplier and date</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-3">
            <div>
                <label for="supplier_id" class="label">Supplier</label>
                <select id="supplier_id" name="supplier_id" required class="input @error('supplier_id') input-error @enderror">
                    <option value="">Choose a supplier</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected($selectedSupplier == $s->id)>{{ $s->name }}@if ($s->balance > 0) (we owe {{ number_format($s->balance, 2) }})@endif</option>
                    @endforeach
                </select>
                @error('supplier_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="invoice_date" class="label">Date of purchase</label>
                <input id="invoice_date" name="invoice_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('invoice_date', today()->toDateString()) }}" required class="input">
                <p class="hint">Dates cannot be in the future.</p>
            </div>
            <div>
                <label for="supplier_ref" class="label">Supplier's bill number <span class="font-normal text-slate-500">(optional)</span></label>
                <input id="supplier_ref" name="supplier_ref" value="{{ old('supplier_ref') }}" maxlength="60" class="input">
            </div>
        </div>
    </div>

    {{-- Items --}}
    <div class="card overflow-hidden">
        <div class="card-header flex flex-wrap items-center justify-between gap-2">
            <h2 class="card-title">2. Items</h2>
            <p class="text-xs text-slate-500">Batch number is created automatically if you leave it blank.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="tbl" id="quick-lines">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="num">Qty</th>
                        <th class="num">Cost each (Rs)</th>
                        <th class="num">Wholesale each (Rs)</th>
                        <th class="num">Margin</th>
                        <th class="num">Last sale (Rs)</th>
                        <th>Batch</th>
                        <th>Expiry</th>
                        <th class="num">Line total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="lines"></tbody>
                <tfoot>
                    <tr class="bg-slate-50 font-semibold">
                        <td colspan="8" class="px-4 py-3 text-right">Total</td>
                        <td class="num px-4 py-3" id="grand-total">0.00</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-body flex flex-wrap items-center gap-3">
            <button type="button" id="add-line" class="btn btn-outline">+ Add another product</button>
            <p class="text-xs text-slate-500">Margin = (wholesale − cost) ÷ wholesale. Red rows cost the same as or more than the wholesale price.</p>
        </div>
    </div>

    {{-- Payment --}}
    <div class="card">
        <div class="card-header"><h2 class="card-title">3. Payment</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <fieldset class="sm:col-span-2">
                <legend class="label mb-2">How are you paying?</legend>
                <div class="flex flex-wrap gap-3">
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2"><input type="radio" name="payment_type" value="cash" @checked(old('payment_type', 'cash') === 'cash')> Paid in full</label>
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2"><input type="radio" name="payment_type" value="partial" @checked(old('payment_type') === 'partial')> Part payment</label>
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2"><input type="radio" name="payment_type" value="credit" @checked(old('payment_type') === 'credit')> On credit (pay later)</label>
                </div>
            </fieldset>
            <div>
                <label for="method" class="label">Paid by</label>
                <select id="method" name="method" class="input">
                    <option value="cash" @selected(old('method', 'cash') === 'cash')>Cash</option>
                    <option value="bank" @selected(old('method') === 'bank')>Bank</option>
                    <option value="cheque" @selected(old('method') === 'cheque')>Cheque</option>
                </select>
            </div>
            <div id="paid-wrap" class="hidden">
                <label for="paid" class="label">Amount paid now (Rs)</label>
                <input id="paid" name="paid" type="number" min="0" step="0.01" value="{{ old('paid') }}" class="input">
                <p class="hint">The rest is added to what we owe the supplier.</p>
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="label">Note <span class="font-normal text-slate-500">(optional)</span></label>
                <input id="notes" name="notes" value="{{ old('notes') }}" maxlength="255" class="input">
            </div>
        </div>
    </div>

    @error('invoice')
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ $message }}</div>
    @enderror

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" id="quick-submit" class="btn btn-gold">Post purchase and receive stock</button>
        <a href="{{ route('purchases.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>

<datalist id="product-options">
    @foreach ($productData as $p)
        <option value="{{ $p['label'] }}"></option>
    @endforeach
</datalist>

<template id="row-template">
    <tr data-row>
        <td class="min-w-56">
            <input type="text" list="product-options" class="input" data-field="label" placeholder="Type a product name" autocomplete="off" required>
            <input type="hidden" name="lines[__I__][product_id]" data-field="product_id">
            <p class="mt-1 text-xs text-slate-500" data-field="unit"></p>
        </td>
        <td class="num"><input type="number" name="lines[__I__][quantity]" min="1" step="1" inputmode="numeric" class="input w-24 text-right" data-field="quantity" required></td>
        <td class="num"><input type="number" name="lines[__I__][unit_cost]" min="0" step="0.01" inputmode="decimal" class="input w-28 text-right" data-field="unit_cost" required></td>
        <td class="num"><input type="number" name="lines[__I__][wholesale_price]" min="0" step="0.01" inputmode="decimal" class="input w-28 text-right" data-field="wholesale" title="Saved as the product's wholesale price"></td>
        <td class="num"><span class="text-sm" data-field="margin">—</span><p class="text-xs" data-field="warn"></p></td>
        <td class="num text-sm whitespace-nowrap" data-field="last-sale">—</td>
        <td><input type="text" name="lines[__I__][batch_no]" maxlength="50" class="input w-32" placeholder="Automatic" data-field="batch"></td>
        <td data-field="expiry-cell">
            <input type="date" name="lines[__I__][expiry_date]" class="input" data-field="expiry" disabled>
        </td>
        <td class="num whitespace-nowrap" data-field="total">0.00</td>
        <td><button type="button" class="btn btn-outline btn-sm" data-remove>Remove</button></td>
    </tr>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var products = @json($productData);
        var initial = @json($oldLines);
        var form = document.getElementById('quick-form');
        var body = document.getElementById('lines');
        var tpl = document.getElementById('row-template');
        var submit = document.getElementById('quick-submit');
        var byLabel = {};
        var byId = {};
        var counter = 0;

        products.forEach(function (p) {
            byLabel[p.label.toLowerCase()] = p;
            byId[String(p.id)] = p;
        });

        function field(tr, name) { return tr.querySelector('[data-field="' + name + '"]'); }

        function money(n) {
            return n.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function num(el) { return parseFloat(el.value) || 0; }

        function refreshTotals() {
            var total = 0;
            body.querySelectorAll('tr[data-row]').forEach(function (tr) {
                total += num(field(tr, 'quantity')) * num(field(tr, 'unit_cost'));
            });
            document.getElementById('grand-total').textContent = money(total);
        }

        function refreshRow(tr) {
            var qty = num(field(tr, 'quantity'));
            var cost = num(field(tr, 'unit_cost'));
            var whs = num(field(tr, 'wholesale'));
            var marginEl = field(tr, 'margin');
            var warnEl = field(tr, 'warn');

            field(tr, 'total').textContent = money(qty * cost);
            tr.classList.remove('bg-rose-50');
            warnEl.textContent = '';

            if (cost > 0 && whs > 0) {
                var margin = (whs - cost) / whs * 100;
                marginEl.textContent = margin.toFixed(1) + '%';
                if (cost >= whs) {
                    tr.classList.add('bg-rose-50');
                    warnEl.textContent = 'Cost is at or above the wholesale price.';
                    warnEl.className = 'text-xs font-medium text-rose-700';
                    marginEl.className = 'text-sm font-semibold text-rose-700';
                } else if (margin < 5) {
                    marginEl.className = 'text-sm font-medium text-amber-700';
                } else {
                    marginEl.className = 'text-sm text-emerald-700';
                }
            } else {
                marginEl.textContent = '—';
                marginEl.className = 'text-sm';
            }

            refreshTotals();
        }

        function chooseProduct(tr, fromSaved) {
            var label = field(tr, 'label').value.trim().toLowerCase();
            var p = byLabel[label];
            var pidField = field(tr, 'product_id');
            var expiry = field(tr, 'expiry');
            var cell = field(tr, 'expiry-cell');

            if (!p) {
                pidField.value = '';
                field(tr, 'last-sale').textContent = '—';
                field(tr, 'unit').textContent = label ? 'Product not found. Pick one from the list.' : '';
                refreshRow(tr);
                return;
            }

            // A newly chosen product fills in its own cost and wholesale price.
            if (tr.dataset.pid !== String(p.id) && !fromSaved) {
                field(tr, 'unit_cost').value = p.cost || '';
                field(tr, 'wholesale').value = p.wholesale || '';
            }
            tr.dataset.pid = String(p.id);
            pidField.value = p.id;
            field(tr, 'unit').textContent = 'Unit: ' + p.unit + (p.has_expiry ? ' · expiry date required' : '');

            field(tr, 'last-sale').textContent = p.last_sale === null ? '—' : money(p.last_sale);
            cell.classList.toggle('hidden', !p.has_expiry);
            expiry.disabled = !p.has_expiry;
            refreshRow(tr);
        }

        function bindRow(tr) {
            field(tr, 'label').addEventListener('change', function () { chooseProduct(tr, false); });
            field(tr, 'label').addEventListener('input', function () { chooseProduct(tr, false); });
            ['quantity', 'unit_cost', 'wholesale'].forEach(function (n) {
                field(tr, n).addEventListener('input', function () { refreshRow(tr); });
            });
            tr.querySelector('[data-remove]').addEventListener('click', function () {
                tr.remove();
                refreshTotals();
            });
        }

        function addRow(saved) {
            var i = counter++;
            var wrap = document.createElement('tbody');
            wrap.innerHTML = tpl.innerHTML.split('__I__').join(String(i));
            var tr = wrap.firstElementChild;
            body.appendChild(tr);

            if (saved) {
                field(tr, 'label').value = saved.label;
                field(tr, 'quantity').value = saved.quantity;
                field(tr, 'unit_cost').value = saved.unit_cost;
                field(tr, 'wholesale').value = saved.wholesale_price;
                field(tr, 'batch').value = saved.batch_no || '';
                field(tr, 'expiry').value = saved.expiry_date || '';
                tr.dataset.pid = String(saved.product_id);
            }

            bindRow(tr);
            chooseProduct(tr, !!saved);
        }

        // Paid-now amount is needed only for part payments.
        var paidWrap = document.getElementById('paid-wrap');
        function togglePaid() {
            var checked = form.querySelector('input[name="payment_type"]:checked');
            paidWrap.classList.toggle('hidden', !checked || checked.value !== 'partial');
        }
        form.querySelectorAll('input[name="payment_type"]').forEach(function (r) {
            r.addEventListener('change', togglePaid);
        });
        togglePaid();

        document.getElementById('add-line').addEventListener('click', function () { addRow(null); });

        form.addEventListener('submit', function (e) {
            var rows = body.querySelectorAll('tr[data-row]');
            if (!rows.length) {
                e.preventDefault();
                alert('Add at least one product before posting.');
                return;
            }
            var warnings = body.querySelectorAll('tr.bg-rose-50').length;
            if (warnings && !confirm(warnings + ' item(s) cost the same as or more than the wholesale price. Post anyway?')) {
                e.preventDefault();
                return;
            }
            submit.disabled = true;
            submit.textContent = 'Posting…';
        });

        if (initial.length) {
            initial.forEach(function (line) { addRow(line); });
        } else {
            addRow(null);
        }
    });
</script>
@endsection
