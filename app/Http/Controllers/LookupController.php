<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    /** Product search for invoice forms. ?for=sale returns sellable (non-expired) stock and the wholesale price. */
    public function products(Request $request): JsonResponse
    {
        $s = '%' . trim((string) $request->query('q')) . '%';
        $sellable = '(select coalesce(sum(b.quantity), 0) from batches b where b.product_id = products.id and (b.expiry_date is null or b.expiry_date >= ?))';

        $products = Product::query()
            ->where('is_active', true)
            ->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('sku', 'like', $s)->orWhere('manufacturer', 'like', $s))
            ->selectRaw("products.*, {$sellable} as sellable_stock", [today()->toDateString()])
            ->orderBy('name')
            ->limit(12)
            ->get();

        return response()->json($products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'unit' => $p->unit,
            'has_expiry' => (bool) $p->has_expiry,
            'stock' => (int) $p->sellable_stock,
            'price' => (float) ($request->query('for') === 'purchase' ? $p->purchase_price : $p->wholesale_price),
        ]));
    }
}
