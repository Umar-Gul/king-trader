<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Quick buy: a simpler purchase screen for everyday buying.
 * It posts through PurchaseService, so every quick buy is a normal purchase
 * with batches, stock movements and supplier balance, exactly like the full form.
 */
class QuickPurchaseController extends Controller
{
    public function create(Request $request)
    {
        // Last price this product was sold for (any customer, posted invoices), for reference while buying.
        $lastSale = '(select si.unit_price from sale_items si join sales s on s.id = si.sale_id where si.product_id = products.id and s.status = ? order by s.invoice_date desc, s.id desc limit 1)';

        $products = Product::where('is_active', true)->orderBy('name')
            ->selectRaw("products.id, products.name, products.sku, products.unit, products.has_expiry, products.purchase_price, products.wholesale_price, {$lastSale} as last_sale", ['posted'])
            ->get();

        $productData = $products->map(fn ($p) => [
            'id' => $p->id,
            'label' => $p->name . ($p->sku ? " ({$p->sku})" : ''),
            'unit' => $p->unit,
            'has_expiry' => (bool) $p->has_expiry,
            'cost' => (float) $p->purchase_price,
            'wholesale' => (float) $p->wholesale_price,
            'last_sale' => $p->last_sale === null ? null : (float) $p->last_sale,
        ])->values();

        // Lines to restore after a validation error.
        $byId = $productData->keyBy('id');
        $oldLines = collect(old('lines', []))->map(function ($l) use ($byId) {
            $p = $byId->get((int) ($l['product_id'] ?? 0));

            return $p ? [
                'label' => $p['label'],
                'product_id' => $p['id'],
                'quantity' => $l['quantity'] ?? 1,
                'unit_cost' => $l['unit_cost'] ?? $p['cost'],
                'wholesale_price' => $l['wholesale_price'] ?? $p['wholesale'],
                'batch_no' => $l['batch_no'] ?? '',
                'expiry_date' => $l['expiry_date'] ?? '',
            ] : null;
        })->filter()->values();

        return view('purchases.quick', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name', 'balance']),
            'productData' => $productData,
            'selectedSupplier' => old('supplier_id', $request->query('supplier')),
            'oldLines' => $oldLines,
        ]);
    }

    public function store(Request $request, PurchaseService $service)
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'supplier_ref' => ['nullable', 'string', 'max:60'],
            'payment_type' => ['required', 'in:cash,credit,partial'],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'exists:products,id'],
            'lines.*.batch_no' => ['nullable', 'string', 'max:50'],
            'lines.*.expiry_date' => ['nullable', 'date', 'after_or_equal:today'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.wholesale_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'lines.required' => 'Add at least one product to the purchase.',
            'lines.*.expiry_date.after_or_equal' => 'Expired stock cannot be received. Check the expiry dates.',
        ]);

                // Products that track expiry must have an expiry date on every line.
        $productsById = Product::whereIn('id', collect($data['lines'])->pluck('product_id'))->get()->keyBy('id');
        foreach ($data['lines'] as $line) {
            $product = $productsById->get((int) $line['product_id']);
            if ($product && $product->has_expiry && empty($line['expiry_date'])) {
                return back()->withInput()->withErrors([
                    'lines' => $product->name . ' tracks expiry, so an expiry date is required on this line.',
                ]);
            }
        }


        // The purchase service only needs the purchase fields, not the wholesale prices.
        $purchaseData = $data;
                // Keep every line key the purchase service expects, even when the form did not send it.
        $purchaseData['lines'] = array_map(
            fn ($line) => array_merge(['batch_no' => null, 'expiry_date' => null], Arr::except($line, ['wholesale_price'])),
            $data['lines']
        );

        try {
            $purchase = $service->create($purchaseData);
        } catch (BusinessException $e) {
            return back()->withInput()->withErrors(['invoice' => $e->getMessage()]);
        }

        // Update wholesale prices only after the purchase has posted successfully.
        // This changes the product's price, never its stock.
        DB::transaction(function () use ($data) {
            foreach ($data['lines'] as $line) {
                if (isset($line['wholesale_price']) && $line['wholesale_price'] !== '') {
                    Product::whereKey($line['product_id'])->update([
                        'wholesale_price' => round((float) $line['wholesale_price'], 2),
                    ]);
                }
            }
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Purchase ' . $purchase->invoice_no . ' posted and stock received.');
    }
}
