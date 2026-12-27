@extends('layouts.app')
@section('title', $list->title)

@section('content')
@php
    $items = $list->items->sortBy(fn ($i) => $i->product->name)->values();
    $totalQty = (int) $items->sum('quantity');
    $total = (float) $items->sum(fn ($i) => \App\Services\DemandPricing::lineTotal($i->quantity, $i->pack_qty, (float) $i->product->purchase_price));
    $newCount = $items->filter(fn ($i) => ! isset($lastPaid[$i->product_id]))->count();
    $lineErrors = session('line_errors', []);
@endphp

<x-page-header :title="$list->title" subtitle="Plan what to buy. Last paid and current cost are shown for every product.">
    <a href="{{ route('demand-lists.index') }}" class="btn btn-outline">All lists</a>
    <a href="{{ route('demand-lists.import', $list) }}" class="btn btn-outline">Import hospital sheet</a>
    @if ($items->isNotEmpty())
        <a href="{{ route('demand-lists.sheet', $list) }}" target="_blank" class="btn btn-outline">Print sheet</a>
        <a href="{{ route('demand-lists.export', $list) }}" class="btn btn-outline">Download CSV</a>
        <a href="{{ route('purchases.quick', ['demand' => $list->id]) }}" class="btn btn-gold">Buy these now</a>
    @endif
</x-page-header>

{{-- Summary --}}
<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <div class="card card-body">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Products</p>
        <p class="mt-1 text-2xl font-semibold text-navy-800">{{ $items->count() }}</p>
    </div>
    <div class="card card-body">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total units</p>
        <p class="mt-1 text-2xl font-semibold text-navy-800">{{ number_format($totalQty) }}</p>
    </div>
    <div class="card card-body">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Estimated cost</p>
        <p class="mt-1 text-2xl font-semibold text-navy-800">Rs {{ number_format($total, 2) }}</p>
    </div>
    <div class="card card-body">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Not bought before</p>
        <p class="mt-1 text-2xl font-semibold {{ $newCount ? 'text-amber-700' : 'text-navy-800' }}">{{ $newCount }}</p>
    </div>
</div>

{{-- Add several products at once, the same way as Quick Buy --}}
<form id="lines-form" method="POST" action="{{ route('demand-lists.lines.add', $list) }}" class="card mb-4 overflow-hidden">
    @csrf
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4">
        <div>
            <h2 class="text-base font-semibold text-navy-900">Add products</h2>
            <p class="mt-1 text-sm text-slate-500">Type a name or SKU and pick it from the list. Prices fill in automatically.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" id="new-product-btn" class="btn btn-outline btn-sm"><x-icon name="plus" class="h-4 w-4" /> New product</button>
            <button type="button" id="add-line" class="btn btn-outline btn-sm"><x-icon name="plus" class="h-4 w-4" /> Add row</button>
        </div>
    </div>

    @if ($lineErrors)
        <div role="alert" class="border-b border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <p class="font-semibold">Nothing was saved. Fix these rows and try again:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($lineErrors as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="num">Unit qty</th>
                    <th class="num">Pack qty</th>
                    <th class="num">Current cost (Rs)</th>
                    <th class="num">Last paid (Rs)</th>
                    <th class="num">Line total (Rs)</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody id="lines"></tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-4">
        <p class="text-sm text-slate-600">New rows total: <strong class="text-navy-800">Rs <span id="new-total">0.00</span></strong></p>
        <button type="submit" id="lines-submit" class="btn btn-primary">Add to list</button>
    </div>
</form>

<template id="row-template">
    <tr data-row>
        <td>
            <label class="sr-only" for="line-__I__">Product</label>
            <input id="line-__I__" name="lines[__I__][product]" list="product-options" class="input" placeholder="Type a name or SKU" autocomplete="off" required data-field="label">
            <p class="mt-1 text-xs text-slate-500" data-field="info"></p>
            <p class="mt-1 text-xs font-medium text-rose-700" data-field="warn"></p>
        </td>
        <td class="num">
            <label class="sr-only" for="unit-__I__">Unit quantity</label>
            <input id="unit-__I__" type="number" name="lines[__I__][quantity]" min="1" max="100000" step="1" inputmode="numeric" value="1" class="input w-24 text-right" required data-field="quantity">
        </td>
        <td class="num">
            <label class="sr-only" for="pack-__I__">Pack quantity</label>
            <input id="pack-__I__" type="number" name="lines[__I__][pack_qty]" min="0" max="100000" step="1" inputmode="numeric" class="input w-24 text-right" placeholder="—" data-field="pack">
        </td>
        <td class="num" data-field="cost">—</td>
        <td class="num" data-field="last">—</td>
        <td class="num font-medium" data-field="total">0.00</td>
        <td class="text-right">
            <button type="button" class="btn btn-outline btn-sm" data-remove>Remove</button>
        </td>
    </tr>
</template>

<datalist id="product-options">
    @foreach ($productData as $p)
        <option value="{{ $p['label'] }}"></option>
    @endforeach
</datalist>

{{-- New product dialog: the same one Quick Buy uses --}}
<dialog id="new-product-dialog" data-url="{{ route('products.quick') }}" class="w-full max-w-md rounded-xl p-0 shadow-xl backdrop:bg-navy-950/60">
    <form id="new-product-form" class="space-y-4 p-6">
        <div>
            <h2 class="text-lg font-semibold text-navy-900">New product</h2>
            <p class="mt-1 text-sm text-slate-500">Only the name and wholesale price are needed. The product goes into the General category, and you can complete its details later.</p>
        </div>
        <div>
            <label for="np-name" class="label">Product name</label>
            <input id="np-name" name="name" required maxlength="200" class="input">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="np-wholesale" class="label">Wholesale price (Rs)</label>
                <input id="np-wholesale" name="wholesale_price" type="number" step="0.01" min="0" required class="input">
            </div>
            <div>
                <label for="np-cost" class="label">Cost price (Rs) <span class="font-normal text-slate-500">optional</span></label>
                <input id="np-cost" name="purchase_price" type="number" step="0.01" min="0" class="input">
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="has_expiry" value="1" checked class="rounded border-slate-300"> This product has an expiry date
        </label>
        <p id="new-product-error" role="alert" class="text-sm text-rose-700"></p>
        <div class="flex flex-wrap justify-end gap-2">
            <button type="button" class="btn btn-outline" data-close>Cancel</button>
            <button type="submit" id="new-product-save" class="btn btn-gold">Save and add to list</button>
        </div>
    </form>
</dialog>

{{-- Remove forms sit outside the table form, so they are not nested --}}
@foreach ($items as $item)
    <form id="remove-{{ $item->id }}" method="POST" action="{{ route('demand-lists.items.remove', [$list, $item]) }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
@endforeach

{{-- Saved list --}}
<form method="POST" action="{{ route('demand-lists.items.update', $list) }}" class="card overflow-hidden">
    @csrf
    @method('PUT')

    <div class="border-b border-slate-200 p-4">
        <h2 class="text-base font-semibold text-navy-900">On this list</h2>
    </div>

    <div class="overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="num">Last paid (Rs)</th>
                    <th class="num">Current cost (Rs)</th>
                    <th class="num">Wholesale (Rs)</th>
                    <th class="num">Unit qty</th>
                    <th class="num">Pack qty</th>
                    <th class="num">Line cost (Rs)</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                @php
                    $p = $item->product;
                    $cost = (float) $p->purchase_price;
                    $line = \App\Services\DemandPricing::lineTotal($item->quantity, $item->pack_qty, $cost);
                    $last = $lastPaid[$p->id] ?? null;
                    $diff = $last === null ? null : $cost - $last;
                @endphp
                <tr>
                    <td>
                        <div class="font-medium text-navy-800">{{ $p->name }}</div>
                        <div class="text-xs text-slate-500">{{ $p->sku }} · {{ $p->unit }}</div>
                    </td>
                    <td class="num">
                        @if ($last === null)
                            <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-amber-200">Not bought before</span>
                        @else
                            {{ number_format($last, 2) }}
                        @endif
                    </td>
                    <td class="num">
                        {{ number_format($cost, 2) }}
                        @if ($diff !== null && abs($diff) >= 0.005)
                            <span class="block text-xs font-medium {{ $diff > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ $diff > 0 ? '▲ Rs ' . number_format($diff, 2) . ' more' : '▼ Rs ' . number_format(abs($diff), 2) . ' less' }}
                            </span>
                        @elseif ($diff !== null)
                            <span class="block text-xs text-slate-500">Same as last time</span>
                        @endif
                    </td>
                    <td class="num">{{ number_format((float) $p->wholesale_price, 2) }}</td>
                    <td class="num">
                        <label class="sr-only" for="qty-{{ $item->id }}">Unit quantity for {{ $p->name }}</label>
                        <input id="qty-{{ $item->id }}" type="number" min="1" max="100000" name="quantities[{{ $item->id }}]" value="{{ $item->quantity }}" class="input w-24 text-right">
                    </td>
                    <td class="num">
                        <label class="sr-only" for="pack-{{ $item->id }}">Pack quantity for {{ $p->name }}</label>
                        <input id="pack-{{ $item->id }}" type="number" min="0" max="100000" name="packs[{{ $item->id }}]" value="{{ $item->pack_qty }}" placeholder="—" class="input w-24 text-right">
                    </td>
                    <td class="num font-medium">{{ number_format($line, 2) }}</td>
                    <td class="text-right">
                        <button type="submit" form="remove-{{ $item->id }}" class="btn btn-outline btn-sm">Remove</button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-6 py-12 text-center">
                        <p class="font-medium text-slate-700">Nothing on this list yet</p>
                        <p class="mt-1 text-sm text-slate-500">Add products above and press Add to list.</p>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-4">
        <p class="text-sm font-semibold text-navy-800">Estimated total at current cost: Rs {{ number_format($total, 2) }}</p>
        @if ($items->isNotEmpty())
            <button type="submit" class="btn btn-gold">Save quantities</button>
        @endif
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var products = @json($productData);
        var onList = @json(array_fill_keys($list->items->pluck('product_id')->all(), true));
        var initial = Object.values(@json(old('lines', [])));
        var body = document.getElementById('lines');
        var tpl = document.getElementById('row-template');
        var form = document.getElementById('lines-form');
        var submit = document.getElementById('lines-submit');
        var csrf = document.querySelector('meta[name="csrf-token"]');
        var byLabel = {};
        var counter = 0;

        products.forEach(function (p) { byLabel[p.label.toLowerCase()] = p; });

        function money(n) {
            return n.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        function field(tr, name) { return tr.querySelector('[data-field="' + name + '"]'); }
        function num(el) { return parseFloat(el.value) || 0; }
        function rows() { return Array.prototype.slice.call(body.querySelectorAll('tr[data-row]')); }
        function productOf(tr) { return byLabel[field(tr, 'label').value.trim().toLowerCase()] || null; }

        // Recalculates every row and the new-rows total. Runs on every change.
        function refreshAll() {
            var counts = {};
            var grand = 0;
            rows().forEach(function (tr) {
                var p = productOf(tr);
                if (p) counts[p.id] = (counts[p.id] || 0) + 1;
            });

            rows().forEach(function (tr) {
                var p = productOf(tr);
                var info = field(tr, 'info');
                var warn = field(tr, 'warn');
                var lineTotal = field(tr, 'total');
                var label = field(tr, 'label').value.trim();
                tr.classList.remove('bg-rose-50');
                warn.textContent = '';

                if (!p) {
                    info.textContent = label ? 'Not a product in the list. Pick one from the suggestions.' : '';
                    field(tr, 'cost').textContent = '—';
                    field(tr, 'last').textContent = '—';
                    lineTotal.textContent = '0.00';
                    if (label) tr.classList.add('bg-rose-50');
                    return;
                }

                info.textContent = 'Unit: ' + p.unit;
                field(tr, 'cost').textContent = money(p.cost);
                field(tr, 'last').textContent = (p.last_paid !== null && p.last_paid !== undefined)
                    ? money(p.last_paid)
                    : 'Not bought before';

                var pack = num(field(tr, 'pack'));
                var units = pack > 0 ? pack : num(field(tr, 'quantity'));
                var total = units * p.cost;
                lineTotal.textContent = money(total);
                grand += total;

                if (counts[p.id] > 1) {
                    warn.textContent = 'Duplicate: this product is in more than one row. Keep one row.';
                    tr.classList.add('bg-rose-50');
                } else if (onList[p.id]) {
                    warn.textContent = 'Already on this list. The quantity will be added to it.';
                }
            });

            document.getElementById('new-total').textContent = money(grand);
        }

        function bindRow(tr) {
            field(tr, 'label').addEventListener('input', refreshAll);
            field(tr, 'label').addEventListener('change', refreshAll);
            field(tr, 'quantity').addEventListener('input', refreshAll);
            field(tr, 'pack').addEventListener('input', refreshAll);
            tr.querySelector('[data-remove]').addEventListener('click', function () {
                tr.remove();
                refreshAll();
            });
        }

        function addRow(saved) {
            var i = counter++;
            var wrap = document.createElement('tbody');
            wrap.innerHTML = tpl.innerHTML.split('__I__').join(String(i));
            var tr = wrap.firstElementChild;
            body.appendChild(tr);

            if (saved) {
                field(tr, 'label').value = saved.product || '';
                field(tr, 'quantity').value = saved.quantity || 1;
                field(tr, 'pack').value = saved.pack_qty || '';
            }

            bindRow(tr);
            refreshAll();
        }

        document.getElementById('add-line').addEventListener('click', function () { addRow(null); });

        form.addEventListener('submit', function (e) {
            var list = rows();
            if (!list.length) {
                e.preventDefault();
                alert('Add at least one row before saving.');
                return;
            }
            if (body.querySelectorAll('tr.bg-rose-50').length) {
                e.preventDefault();
                alert('Fix the highlighted rows first. Each row must be a product from the list, and each product can appear once.');
                return;
            }
            submit.disabled = true;
            submit.textContent = 'Saving…';
        });

        // New product: the same dialog and endpoint as Quick Buy.
        var newBtn = document.getElementById('new-product-btn');
        var dialog = document.getElementById('new-product-dialog');
        var dialogForm = document.getElementById('new-product-form');
        var dialogError = document.getElementById('new-product-error');
        var dialogSave = document.getElementById('new-product-save');

        newBtn.addEventListener('click', function () {
            dialogError.textContent = '';
            dialogForm.reset();
            dialog.showModal();
            dialogForm.querySelector('[name="name"]').focus();
        });
        dialog.querySelector('[data-close]').addEventListener('click', function () { dialog.close(); });

        dialogForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(dialogForm);
            var payload = {
                name: fd.get('name'),
                wholesale_price: fd.get('wholesale_price'),
                purchase_price: fd.get('purchase_price') || null,
                has_expiry: fd.get('has_expiry') === '1'
            };
            dialogSave.disabled = true;
            dialogError.textContent = '';

            fetch(dialog.dataset.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf ? csrf.content : ''
                },
                body: JSON.stringify(payload)
            }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (b) {
                    return { ok: r.ok, status: r.status, body: b };
                });
            }).then(function (res) {
                if (!res.ok) {
                    var msg = res.body.message || 'The product could not be saved.';
                    if (res.status === 403) msg = 'You do not have permission to add products. Ask an administrator.';
                    if (res.body.errors) {
                        var first = Object.values(res.body.errors)[0];
                        if (first && first[0]) msg = first[0];
                    }
                    dialogError.textContent = msg;
                    return;
                }
                var p = res.body.product;
                products.push(p);
                byLabel[p.label.toLowerCase()] = p;
                var option = document.createElement('option');
                option.value = p.label;
                document.getElementById('product-options').appendChild(option);
                addRow({ product: p.label, quantity: 1, pack_qty: '' });
                dialog.close();
            }).catch(function () {
                dialogError.textContent = 'Could not reach the server. Check the connection and try again.';
            }).finally(function () {
                dialogSave.disabled = false;
            });
        });

        if (initial.length) {
            initial.forEach(function (line) { addRow(line); });
        } else {
            addRow(null);
        }
    });
</script>
@endsection
