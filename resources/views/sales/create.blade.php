@extends('layouts.app')
@section('title', 'New sales invoice')

@section('content')
<x-page-header title="New sales invoice" subtitle="Pick a product. The price starts at this customer's last price and you can change it. Stock is taken from the batches that expire first.">
    <a href="{{ route('sales.index') }}" class="btn btn-outline"><x-icon name="back" class="h-4 w-4" /> Back</a>
</x-page-header>

<form id="sale-form" method="POST" action="{{ route('sales.store') }}" class="space-y-6">
    @csrf

    {{-- Customer and date --}}
    <div class="card">
        <div class="card-header"><h2 class="card-title">1. Customer and date</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="customer_id" class="label">Customer</label>
                <select id="customer_id" name="customer_id" required class="input @error('customer_id') input-error @enderror">
                    <option value="">Select customer first</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" data-balance="{{ $c->balance }}" data-limit="{{ $c->credit_limit }}" @selected($selectedCustomer == $c->id)>{{ $c->name }}@if ($c->balance > 0) — owes {{ number_format($c->balance, 2) }}@endif</option>
                    @endforeach
                </select>
                @error('customer_id') <p class="field-error">{{ $message }}</p> @enderror
                <p id="customer-info" class="hint"></p>
            </div>
            <div>
                <label for="invoice_date" class="label">Invoice date</label>
                <input id="invoice_date" name="invoice_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('invoice_date', today()->toDateString()) }}" required class="input">
            </div>
        </div>
    </div>

    {{-- Items --}}
    <div class="card overflow-hidden">
        <div class="card-header flex flex-wrap items-center justify-between gap-2">
            <h2 class="card-title">2. Items</h2>
            <p class="text-xs text-slate-500">Last sale price = what this customer paid last time. Red quantity = more than available. Red price = below current cost.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="tbl" id="sale-lines">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="num">Available</th>
                        <th class="num">Last sale price (Rs)</th>
                        <th class="num">Qty</th>
                        <th class="num">List price (Rs)</th>
                        <th class="num">Disc %</th>
                        <th class="num">Line total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="lines"></tbody>
            </table>
        </div>
        <p id="lines-empty" class="px-5 py-6 text-center text-sm text-slate-500">Type a product name below to add it to this invoice.</p>
        <div class="card-body flex flex-wrap items-center gap-3">
            <button type="button" id="add-line" class="btn btn-outline">+ Add another product</button>
        </div>
    </div>

    {{-- Discount, payment and totals (shared markup) --}}
    @include('partials.invoice-payment', ['submit' => 'Post invoice'])

    @error('invoice')
        <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ $message }}</div>
    @enderror
</form>

<datalist id="product-options">
    @foreach ($productData as $p)
        <option value="{{ $p['label'] }}"></option>
    @endforeach
</datalist>

<template id="row-template">
    <tr data-row>
        <td class="min-w-56">
            <input type="text" list="product-options" class="input" data-field="label" placeholder="Type a product name" autocomplete="off">
            <input type="hidden" name="lines[__I__][product_id]" data-field="product_id">
            <p class="mt-1 text-xs text-slate-500" data-field="info"></p>
            <p class="mt-1 text-xs font-medium text-red-600" data-field="warn"></p>
        </td>
        <td class="num whitespace-nowrap text-sm" data-field="available">—</td>
        <td class="num whitespace-nowrap text-sm font-medium" data-field="last">—</td>
        <td class="num"><input type="number" name="lines[__I__][quantity]" value="1" min="1" step="1" inputmode="numeric" class="input w-24 text-right" data-field="quantity"></td>
        <td class="num">
            <input type="number" name="lines[__I__][list_price]" min="0" step="0.01" inputmode="decimal" class="input w-28 text-right" data-field="price">
            <p class="mt-1 text-xs text-slate-500" data-field="price-hint"></p>
            <input type="hidden" name="lines[__I__][unit_price]" data-field="net">
            <p class="mt-1 text-xs text-emerald-700" data-field="net-hint"></p>
        </td>
        <td class="num">
            <input type="number" name="lines[__I__][discount_pct]" value="0" min="0" max="100" step="0.01" inputmode="decimal" class="input w-20 text-right" data-field="disc" aria-label="Discount percent">
        </td>
        <td class="num whitespace-nowrap" data-field="total">0.00</td>
        <td><button type="button" class="btn btn-outline btn-sm" data-remove>Remove</button></td>
    </tr>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var products = @json($productData);
        var initial = @json($oldLines);
        var lookupUrl = @json(route('lookup.products'));
        var form = document.getElementById('sale-form');
        var body = document.getElementById('lines');
        var tpl = document.getElementById('row-template');
        var customer = document.getElementById('customer_id');
        var discount = document.getElementById('discount');
        var paymentType = document.getElementById('payment_type');
        var paidInput = document.getElementById('paid');
        var byLabel = {};
        var byId = {};
        var index = 0;

        products.forEach(function (p) { byLabel[p.label] = p; byId[p.id] = p; });

        function $(id) { return document.getElementById(id); }
        function money(n) { return (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
        function rows() { return Array.prototype.slice.call(body.querySelectorAll('[data-row]')); }
        function field(tr, name) { return tr.querySelector('[data-field="' + name + '"]'); }

        // Adds an empty row, or a row for a known product (used when restoring lines after a validation error).
        function addRow(productId, qty, price, disc) {
            var holder = document.createElement('tbody');
            holder.innerHTML = tpl.innerHTML.replace(/__I__/g, index++);
            var tr = holder.firstElementChild;
            body.appendChild(tr);
            if (productId && byId[productId]) {
                tr.dataset.edited = price !== undefined && price !== null && price !== '' ? '1' : '';
                setProduct(tr, byId[productId]);
                field(tr, 'quantity').value = qty || 1;
                if (tr.dataset.edited) field(tr, 'price').value = price;
                if (disc) field(tr, 'disc').value = disc;
            }
            recalc();
            return tr;
        }

        function setProduct(tr, p) {
            tr.dataset.product = String(p.id);
            field(tr, 'product_id').value = p.id;
            field(tr, 'label').value = p.label;
            field(tr, 'info').textContent = p.unit ? 'Unit: ' + p.unit : '';
        }

        function clearProduct(tr) {
            tr.dataset.product = '';
            tr.dataset.stock = '';
            tr.dataset.cost = '';
            field(tr, 'product_id').value = '';
            field(tr, 'info').textContent = '';
            field(tr, 'available').textContent = '—';
            field(tr, 'last').textContent = '—';
            field(tr, 'price-hint').textContent = '';
        }

        // Choosing a product: merge into an existing row for the same product, or fill this row.
        function chooseProduct(tr, p) {
            var existing = rows().find(function (r) { return r !== tr && r.dataset.product === String(p.id); });
            if (existing) {
                var q = field(existing, 'quantity');
                q.value = (Number(q.value) || 0) + 1;
                tr.remove();
                recalc();
                return;
            }
            if (tr.dataset.product === String(p.id)) return;
            tr.dataset.edited = '';
            setProduct(tr, p);
            field(tr, 'quantity').value = field(tr, 'quantity').value || 1;
            refresh([p.id]);
        }

        // Fetches stock, last price to this customer and cost for the given products, then updates matching rows.
        function refresh(ids) {
            if (!ids.length) { recalc(); return; }
            var url = lookupUrl + '?for=sale&customer=' + encodeURIComponent(customer.value || '0') + '&ids=' + ids.join(',');
            fetch(url, { headers: { Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (list) {
                    list.forEach(function (p) {
                        rows().filter(function (r) { return r.dataset.product === String(p.id); }).forEach(function (tr) {
                            applyStock(tr, p);
                        });
                    });
                    recalc();
                })
                .catch(function () {
                    alert('Could not load stock and prices. Check your connection and choose the product again.');
                });
        }

        function applyStock(tr, p) {
            tr.dataset.stock = p.stock;
            tr.dataset.cost = p.cost;
            field(tr, 'available').textContent = p.stock + ' ' + (p.unit || '');
            var hasLast = p.last_price !== null;
            // The price is only filled automatically. Once you type a price, it is kept.
            if (!tr.dataset.edited) {
                field(tr, 'price').value = hasLast ? p.last_price : p.wholesale;
            }
            field(tr, 'last').textContent = hasLast ? money(p.last_price) : (customer.value ? 'None' : 'Select customer');
            field(tr, 'price-hint').textContent = 'Wholesale: ' + money(p.wholesale);
        }

        // Returns the first problem with a row, or an empty string.
        function rowProblem(tr) {
            if (!tr.dataset.product) return 'Choose a product from the list.';
            var qty = Number(field(tr, 'quantity').value) || 0;
            if (qty < 1 || Math.floor(qty) !== qty) return 'Quantity must be a whole number of 1 or more.';
            if (tr.dataset.stock !== '' && tr.dataset.stock !== undefined && qty > Number(tr.dataset.stock)) {
                return 'Only ' + tr.dataset.stock + ' available.';
            }
            return '';
        }

        function recalc() {
            var subtotal = 0;
            var problems = 0;

            rows().forEach(function (tr) {
                var qtyInput = field(tr, 'quantity');
                var priceInput = field(tr, 'price');
                var qty = Number(qtyInput.value) || 0;
                var listPrice = Number(priceInput.value) || 0;
                var pct = Math.min(Math.max(Number(field(tr, 'disc').value) || 0, 0), 100);
                var price = Math.round(listPrice * (1 - pct / 100) * 100) / 100;
                field(tr, 'net').value = price;
                field(tr, 'net-hint').textContent = pct > 0 ? 'Net ' + money(price) + ' after ' + pct + '% off' : '';
                var line = qty * price;
                subtotal += line;
                field(tr, 'total').textContent = money(line);

                var problem = rowProblem(tr);
                if (problem) problems++;
                field(tr, 'warn').textContent = problem;
                qtyInput.classList.toggle('input-error', problem.indexOf('available') !== -1 || problem.indexOf('whole number') !== -1);

                var cost = tr.dataset.cost !== '' && tr.dataset.cost !== undefined ? Number(tr.dataset.cost) : null;
                var belowCost = cost !== null && price > 0 && price < cost;
                priceInput.classList.toggle('input-error', belowCost);
                if (belowCost && !problem) {
                    field(tr, 'warn').textContent = 'Below cost (' + money(cost) + ').';
                }
            });

            var disc = Math.min(Number(discount.value) || 0, subtotal);
            var total = subtotal - disc;
            var type = paymentType.value;
            var paid = type === 'cash' ? total : type === 'credit' ? 0 : Math.min(Number(paidInput.value) || 0, total);
            var unpaid = total - paid;

            $('t-subtotal').textContent = money(subtotal);
            $('t-total').textContent = money(total);
            $('t-paid').textContent = money(paid);
            $('t-due').textContent = money(unpaid);
            $('paid-wrap').classList.toggle('hidden', type !== 'partial');
            $('method-wrap').classList.toggle('hidden', type === 'credit');

            // Live credit check. The server still makes the final decision.
            var opt = customer.options[customer.selectedIndex];
            var info = $('customer-info');
            if (!customer.value) {
                info.textContent = '';
                info.classList.remove('text-red-600');
            } else {
                var balance = Number(opt.dataset.balance) || 0;
                var limit = Number(opt.dataset.limit) || 0;
                var over = limit > 0 && unpaid > 0 && balance + unpaid > limit;
                info.textContent = 'Current balance ' + money(balance) + (limit > 0 ? ' · credit limit ' + money(limit) : '')
                    + (over ? ' · this invoice would go over the credit limit' : '');
                info.classList.toggle('text-red-600', over);
            }

            $('lines-empty').classList.toggle('hidden', rows().length > 0);
            return problems;
        }

        // Events
        body.addEventListener('input', function (e) {
            var t = e.target;
            if (t.matches('[data-field="label"]')) {
                var tr = t.closest('[data-row]');
                var p = byLabel[t.value.trim()];
                if (p) {
                    if (tr.dataset.product !== String(p.id)) chooseProduct(tr, p);
                } else if (tr.dataset.product) {
                    clearProduct(tr);
                }
            }
            if (t.matches('[data-field="price"]')) {
                t.closest('[data-row]').dataset.edited = '1';
            }
            if (t.matches('[data-field="quantity"], [data-field="price"], [data-field="disc"]')) recalc();
        });

        body.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove]');
            if (btn) { btn.closest('[data-row]').remove(); recalc(); }
        });

        document.getElementById('add-line').addEventListener('click', function () {
            var tr = addRow(null);
            field(tr, 'label').focus();
        });

        customer.addEventListener('change', function () {
            // A new customer means new last prices. Rows whose price was typed by hand keep it.
            var ids = rows().map(function (r) { return r.dataset.product; }).filter(Boolean).map(Number);
            refresh(ids);
            recalc();
        });

        ['discount', 'payment_type', 'paid'].forEach(function (id) {
            $(id).addEventListener('input', recalc);
            $(id).addEventListener('change', recalc);
        });

        form.addEventListener('submit', function (e) {
            if (!rows().length) {
                e.preventDefault();
                alert('Add at least one product to the invoice.');
                return;
            }
            if (recalc() > 0) {
                e.preventDefault();
                alert('Fix the highlighted lines before posting. A quantity cannot be more than the stock available.');
            }
        });

        // Restore lines after a failed save, then refresh their stock and price hints.
        var restoredIds = [];
        initial.forEach(function (l) {
            var tr = addRow(l.product_id, l.quantity, l.list_price, l.discount_pct);
            if (tr.dataset.product) restoredIds.push(Number(l.product_id));
        });
        refresh(restoredIds);
        recalc();
    });
</script>
@endsection
