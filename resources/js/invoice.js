// Interactive line items for the sales and purchase invoice forms.
const form = document.getElementById('invoice-form');

if (form) {
    const kind = form.dataset.kind; // 'sale' | 'purchase'
    const body = document.getElementById('lines');
    const search = document.getElementById('product-search');
    const results = document.getElementById('search-results');
    const empty = document.getElementById('lines-empty');
    const $ = (id) => document.getElementById(id);
    const money = (n) => (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let index = 0;
    let timer;

    function addRow(p, old = {}) {
        const i = index++;
        const tr = document.createElement('tr');
        tr.dataset.product = p.product_id ?? p.id;
        const pid = p.product_id ?? p.id;
        const priceName = kind === 'sale' ? 'unit_price' : 'list_cost';
        const price = old.unit_price ?? old.list_cost ?? old.unit_cost ?? p.price ?? 0;
        const qty = old.quantity ?? 1;

        let cells = `
            <td class="min-w-48">
                <input type="hidden" name="lines[${i}][product_id]" value="${pid}">
                <div class="font-medium text-navy-900">${esc(p.name)}</div>
                <div class="text-xs text-slate-500">${esc(p.sku)}${kind === 'sale' ? ` · Available: ${Number(p.stock ?? 0)} ${esc(p.unit)}` : ''}</div>
            </td>`;
        if (kind === 'purchase') {
            cells += `
            <td><input name="lines[${i}][batch_no]" value="${esc(old.batch_no)}" class="input w-32" placeholder="Optional"></td>
            <td><input type="date" name="lines[${i}][expiry_date]" value="${esc(old.expiry_date)}" class="input w-40"></td>`;
        }
        cells += `
            <td><input type="number" min="1" ${kind === 'sale' && p.stock ? `max="${p.stock}"` : ''} step="1" name="lines[${i}][quantity]" value="${qty}" required data-calc class="input w-24 text-right"></td>
            <td><input type="number" min="0" step="0.01" name="lines[${i}][${priceName}]" value="${price}" required data-calc class="input w-28 text-right"></td>
            ${kind === 'purchase' ? `<td><input type="number" min="0" max="100" step="0.01" name="lines[${i}][discount_pct]" value="${old.discount_pct ?? 0}" data-calc class="input w-20 text-right" aria-label="Discount percent"><input type="hidden" name="lines[${i}][unit_cost]" value="${price}" data-net></td>` : ''}
            <td class="num font-medium" data-line-total>0.00</td>
            <td class="text-right"><button type="button" data-remove class="btn btn-danger btn-sm" aria-label="Remove line">Remove</button></td>`;
        tr.innerHTML = cells;
        if (kind === 'purchase') {
            body.prepend(tr);
        } else {
            body.appendChild(tr);
        }
        recalc();
    }

    function recalc() {
        let subtotal = 0;
        body.querySelectorAll('tr').forEach((tr) => {
            const inputs = tr.querySelectorAll('[data-calc]');
            const q = inputs[0];
            let unit = Number(inputs[1].value) || 0;
            if (inputs[2]) {
                // Purchase rows: the net cost after the line discount is what gets saved and costed.
                const pct = Math.min(Math.max(Number(inputs[2].value) || 0, 0), 100);
                unit = Math.round(unit * (1 - pct / 100) * 100) / 100;
                tr.querySelector('[data-net]').value = unit;
            }
            const line = (Number(q.value) || 0) * unit;
            tr.querySelector('[data-line-total]').textContent = money(line);
            subtotal += line;
        });
        const discount = Math.min(Number($('discount').value) || 0, subtotal);
        const total = subtotal - discount;
        const type = $('payment_type').value;
        const paid = type === 'cash' ? total : type === 'credit' ? 0 : Math.min(Number($('paid').value) || 0, total);
        $('t-subtotal').textContent = money(subtotal);
        $('t-total').textContent = money(total);
        $('t-paid').textContent = money(paid);
        $('t-due').textContent = money(total - paid);
        $('paid-wrap').classList.toggle('hidden', type !== 'partial');
        $('method-wrap').classList.toggle('hidden', type === 'credit');
        if (empty) empty.classList.toggle('hidden', body.children.length > 0);
    }

    function showResults(items) {
        results.innerHTML = '';
        if (!items.length) {
            results.innerHTML = '<div class="px-3 py-2 text-sm text-slate-500">No products found.</div>';
        }
        items.forEach((p) => {
            const b = document.createElement('button');
            b.type = 'button';
            const blocked = kind === 'sale' && p.stock < 1;
            b.disabled = blocked;
            b.className = 'flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-gold-50 disabled:cursor-not-allowed disabled:opacity-50';
            b.innerHTML = `<span><span class="font-medium text-navy-900">${esc(p.name)}</span><span class="block text-xs text-slate-500">${esc(p.sku)} · ${esc(p.unit)}</span></span>
                <span class="text-xs ${blocked ? 'text-red-600' : 'text-slate-600'}">${kind === 'sale' ? (blocked ? 'No sellable stock' : `${p.stock} in stock`) : ''} · ${money(p.price)}</span>`;
            b.addEventListener('click', () => {
                const existing = kind === 'sale' ? body.querySelector(`tr[data-product="${p.id}"]`) : null;
                if (existing) {
                    const q = existing.querySelector('[data-calc]');
                    q.value = Number(q.value) + 1;
                    recalc();
                } else {
                    addRow(p);
                }
                search.value = '';
                results.classList.add('hidden');
                search.focus();
            });
            results.appendChild(b);
        });
        results.classList.remove('hidden');
    }

    search.addEventListener('input', () => {
        clearTimeout(timer);
        const q = search.value.trim();
        if (q.length < 1) { results.classList.add('hidden'); return; }
        timer = setTimeout(async () => {
            try {
                const res = await fetch(`${form.dataset.lookup}?for=${kind}&q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                showResults(await res.json());
            } catch (e) {
                results.innerHTML = '<div class="px-3 py-2 text-sm text-red-600">Search failed. Check your connection and try again.</div>';
                results.classList.remove('hidden');
            }
        }, 200);
    });
    search.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
    document.addEventListener('click', (e) => { if (!results.contains(e.target) && e.target !== search) results.classList.add('hidden'); });

    body.addEventListener('input', (e) => { if (e.target.matches('[data-calc]')) recalc(); });
    body.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-remove]');
        if (btn) { btn.closest('tr').remove(); recalc(); }
    });
    ['discount', 'payment_type', 'paid'].forEach((id) => $(id).addEventListener('input', recalc));
    form.addEventListener('submit', (e) => {
        if (!body.children.length) { e.preventDefault(); alert('Add at least one product to the invoice.'); }
    });

    JSON.parse(form.dataset.old || '[]').forEach((l) => addRow(l, l));
    recalc();

    if (kind === 'purchase' && $('np-add')) {
        const npAdd = $('np-add');
        const npName = $('np-name');
        const npCost = $('np-cost');
        const npQty = $('np-qty');
        const npList = $('np-list');
        const npNewList = $('np-new-list');
        const npFeedback = $('np-feedback');
        const showNp = (message, ok) => {
            npFeedback.textContent = message;
            npFeedback.className = `text-sm ${ok ? 'text-green-700' : 'text-red-600'}`;
        };

        npList.addEventListener('change', () => npNewList.classList.toggle('hidden', npList.value !== 'new'));

        npAdd.addEventListener('click', async () => {
            const chosen = npList.value;
            npAdd.disabled = true;
            showNp('Adding…', true);
            try {
                const token = form.querySelector('input[name="_token"]').value;
                const response = await fetch(form.dataset.newProduct, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({
                        name: npName.value.trim(),
                        unit_cost: npCost.value,
                        quantity: npQty.value,
                        list_id: chosen && chosen !== 'new' ? chosen : null,
                        new_list: chosen === 'new' ? npNewList.value.trim() : '',
                    }),
                });
                const result = await response.json();
                if (!response.ok) {
                    const first = result.errors ? Object.values(result.errors).flat()[0] : null;
                    showNp(first || result.message || 'The product could not be added.', false);
                    return;
                }
                addRow(result.product, result.product);
                npName.value = '';
                npCost.value = '';
                npQty.value = '1';
                npNewList.value = '';
                showNp(`${result.product.name} added to this purchase and to the list.`, true);
            } catch (error) {
                showNp('Could not reach the server. Check your connection and try again.', false);
            } finally {
                npAdd.disabled = false;
            }
        });
    }

    if (kind === 'purchase') {
        const csvInput = $('purchase-csv');
        const csvButton = $('purchase-csv-load');
        const csvFeedback = $('purchase-csv-feedback');

        const showCsvFeedback = (message, errors = [], success = false) => {
            csvFeedback.replaceChildren();
            csvFeedback.className = `rounded-md p-3 text-sm ${success ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-700'}`;
            const summary = document.createElement('p');
            summary.textContent = message;
            csvFeedback.appendChild(summary);
            if (errors.length) {
                const list = document.createElement('ul');
                list.className = 'mt-2 list-inside list-disc space-y-1';
                errors.forEach((error) => {
                    const item = document.createElement('li');
                    item.textContent = `Row ${error.row}${error.product ? ` (${error.product})` : ''}: ${error.messages.join(' ')}`;
                    list.appendChild(item);
                });
                csvFeedback.appendChild(list);
            }
        };

        csvButton.addEventListener('click', async () => {
            const file = csvInput.files?.[0];
            if (!file) {
                showCsvFeedback('Choose a CSV file first.');
                return;
            }
            if (body.children.length && !window.confirm('Replace the purchase items currently listed with the rows from this CSV?')) {
                return;
            }

            csvButton.disabled = true;
            csvButton.textContent = 'Loading…';
            csvFeedback.classList.add('hidden');
            try {
                const payload = new FormData();
                payload.append('file', file);
                const token = form.querySelector('input[name="_token"]').value;
                const response = await fetch(form.dataset.csvImport, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    body: payload,
                });
                const result = await response.json();
                if (!response.ok) {
                    const validationMessage = result.errors?.file?.join(' ');
                    showCsvFeedback(validationMessage || result.message || 'The CSV could not be loaded.', result.row_errors || []);
                    return;
                }

                body.replaceChildren();
                index = 0;
                [...result.rows].reverse().forEach((row) => addRow(row, row));
                csvInput.value = '';
                showCsvFeedback(`${result.count} purchase item(s) loaded. Review the list, then post the purchase.`, [], true);
            } catch (error) {
                showCsvFeedback('The CSV could not be uploaded. Check your connection and try again.');
            } finally {
                csvButton.disabled = false;
                csvButton.textContent = 'Load purchase items';
            }
        });
    }
}
