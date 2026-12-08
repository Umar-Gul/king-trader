@php $creating = ! isset($product); @endphp
<form method="POST" action="{{ $creating ? route('products.store') : route('products.update', $product) }}" class="space-y-6">
    @csrf
    @unless ($creating) @method('PUT') @endunless

    <div class="card">
        <div class="card-header"><h2 class="card-title">Product details</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="name" class="label">Product name</label>
                <input id="name" name="name" value="{{ old('name', $product->name ?? '') }}" required class="input @error('name') input-error @enderror">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="sku" class="label">SKU</label>
                <input id="sku" name="sku" value="{{ old('sku', $product->sku ?? '') }}" class="input @error('sku') input-error @enderror">
                <p class="hint">Leave blank to generate one automatically.</p>
                @error('sku') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="category_id" class="label">Category</label>
                <select id="category_id" name="category_id" required class="input @error('category_id') input-error @enderror">
                    <option value="">Select category</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id ?? '') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="manufacturer" class="label">Manufacturer</label>
                <input id="manufacturer" name="manufacturer" value="{{ old('manufacturer', $product->manufacturer ?? '') }}" class="input">
            </div>
            <div>
                <label for="unit" class="label">Unit</label>
                <select id="unit" name="unit" required class="input">
                    @foreach ($units as $u)
                        <option value="{{ $u }}" @selected(old('unit', $product->unit ?? 'Box') === $u)>{{ $u }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="purchase_price" class="label">Purchase price</label>
                <input id="purchase_price" name="purchase_price" type="number" step="0.01" min="0" value="{{ old('purchase_price', $product->purchase_price ?? '0.00') }}" required class="input @error('purchase_price') input-error @enderror">
                @error('purchase_price') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="wholesale_price" class="label">Wholesale price</label>
                <input id="wholesale_price" name="wholesale_price" type="number" step="0.01" min="0" value="{{ old('wholesale_price', $product->wholesale_price ?? '0.00') }}" required class="input @error('wholesale_price') input-error @enderror">
                @error('wholesale_price') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="reorder_level" class="label">Low-stock alert at</label>
                <input id="reorder_level" name="reorder_level" type="number" min="0" value="{{ old('reorder_level', $product->reorder_level ?? 0) }}" required class="input @error('reorder_level') input-error @enderror">
                <p class="hint">Alert when total stock falls to this quantity. Use 0 for no alert.</p>
                @error('reorder_level') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-2 self-end">
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="has_expiry" value="0">
                    <input type="checkbox" name="has_expiry" value="1" class="rounded border-slate-300" @checked(old('has_expiry', $product->has_expiry ?? true))>
                    This product has an expiry date (sold first-expiry-first-out)
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $product->is_active ?? true))>
                    Active
                </label>
            </div>
            <div class="sm:col-span-2">
                <label for="description" class="label">Notes</label>
                <textarea id="description" name="description" rows="2" class="input">{{ old('description', $product->description ?? '') }}</textarea>
            </div>
        </div>
    </div>

    @if ($creating)
        <div class="card">
            <div class="card-header"><h2 class="card-title">Opening stock (optional)</h2></div>
            <div class="card-body grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="opening_qty" class="label">Quantity on hand</label>
                    <input id="opening_qty" name="opening_qty" type="number" min="0" value="{{ old('opening_qty') }}" class="input @error('opening_qty') input-error @enderror">
                    @error('opening_qty') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="opening_batch_no" class="label">Batch number</label>
                    <input id="opening_batch_no" name="opening_batch_no" value="{{ old('opening_batch_no') }}" class="input @error('opening_batch_no') input-error @enderror">
                    @error('opening_batch_no') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="opening_expiry" class="label">Expiry date</label>
                    <input id="opening_expiry" name="opening_expiry" type="date" value="{{ old('opening_expiry') }}" class="input @error('opening_expiry') input-error @enderror">
                    @error('opening_expiry') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <p class="hint sm:col-span-3">Stock is recorded at the purchase price above. Add more batches later from the product page.</p>
            </div>
        </div>
    @endif

    <div class="flex gap-2">
        <button type="submit" class="btn btn-gold">{{ $creating ? 'Save product' : 'Save changes' }}</button>
        <a href="{{ route('products.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
