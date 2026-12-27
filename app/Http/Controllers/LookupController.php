<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    /**
     * Product search and price lookup for invoice forms.
     *
     * ?q=      search by name, SKU or manufacturer (up to 12 results)
     * ?ids=    return the same details for these product ids (used to refresh sale rows)
     * ?for=sale      sellable (non-expired) stock and wholesale price
     * ?customer=     adds last_price: the unit price this customer last paid on a posted sale
     */
    public function products(Request $request): JsonResponse
    {
        $sellable = '(select coalesce(sum(b.quantity), 0) from batches b where b.product_id = products.id and (b.expiry_date is null or b.expiry_date >= ?))';
        $lastSold = '(select si.unit_price from sale_items si join sales s on s.id = si.sale_id where si.product_id = products.id and s.customer_id = ? and s.status = ? order by s.invoice_date desc, s.id desc limit 1)';

        $base = Product::query()
            ->where('is_active', true)
            ->selectRaw("products.*, {$sellable} as sellable_stock, {$lastSold} as last_price", [
                today()->toDateString(),
                (int) $request->query('customer'),
                'posted',
            ]);

        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $request->query('ids')))));

        if ($ids) {
            $products = $base->whereIn('products.id', $ids)->orderBy('products.name')->get();
        } else {
            $term = trim((string) $request->query('q'));
            $s = '%' . $term . '%';
            $prefix = $term . '%';

            $products = $base
                ->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('sku', 'like', $s)->orWhere('manufacturer', 'like', $s))
                ->orderByRaw(
                    "CASE
                        WHEN LOWER(products.name) = LOWER(?) THEN 0
                        WHEN LOWER(products.sku) = LOWER(?) THEN 1
                        WHEN LOWER(products.manufacturer) = LOWER(?) THEN 2
                        WHEN LOWER(products.name) LIKE LOWER(?) THEN 3
                        WHEN LOWER(products.sku) LIKE LOWER(?) THEN 4
                        WHEN LOWER(products.manufacturer) LIKE LOWER(?) THEN 5
                        WHEN LOWER(products.name) LIKE LOWER(?) THEN 6
                        WHEN LOWER(products.sku) LIKE LOWER(?) THEN 7
                        ELSE 8
                    END",
                    [$term, $term, $term, $prefix, $prefix, $prefix, $s, $s]
                )
                ->when(
                    in_array($request->query('for'), ['purchase', 'sale'], true),
                    fn ($query) => $query->orderByDesc('products.id'),
                    fn ($query) => $query->orderBy('products.name')
                )
                ->limit(12)
                ->get();
        }

        $forPurchase = $request->query('for') === 'purchase';

        return response()->json($products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'unit' => $p->unit,
            'has_expiry' => (bool) $p->has_expiry,
            'stock' => (int) $p->sellable_stock,
            'price' => (float) ($forPurchase ? $p->purchase_price : $p->wholesale_price),
            'wholesale' => (float) $p->wholesale_price,
            'cost' => (float) $p->purchase_price,
            'last_price' => $p->last_price === null ? null : (float) $p->last_price,
        ])->values());
    }
}
