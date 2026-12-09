{{-- Product search and line items. JavaScript lives in resources/js/invoice.js --}}
<div class="card">
    <div class="card-header"><h2 class="card-title">Items</h2></div>
    <div class="card-body relative">
        <label for="product-search" class="label">Add product</label>
        <input id="product-search" type="search" autocomplete="off" placeholder="Search by name, SKU or manufacturer" class="input">
        <div id="search-results" class="absolute left-5 right-5 z-20 mt-1 hidden max-h-72 overflow-auto rounded-md border border-slate-200 bg-white shadow-lg"></div>
    </div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Product</th>
                    @if ($kind === 'purchase')<th>Batch no. (optional)</th><th>Expiry (optional)</th>@endif
                    <th class="num">Quantity</th>
                    <th class="num">{{ $kind === 'sale' ? 'Price' : 'List cost' }}</th>
                    @if ($kind === 'purchase')<th class="num">Disc %</th>@endif
                    <th class="num">Amount</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="lines"></tbody>
        </table>
    </div>
    <p id="lines-empty" class="p-8 text-center text-sm text-slate-500">Search for a product above to add it to this {{ $kind === 'sale' ? 'invoice' : 'purchase' }}.</p>
</div>
