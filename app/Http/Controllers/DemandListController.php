<?php

namespace App\Http\Controllers;

use App\Models\DemandList;
use App\Models\DemandListItem;
use App\Models\Product;
use App\Services\ProductMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Demand lists: the products the shop plans to buy, with the prices already known. */
class DemandListController extends Controller
{
    public function index()
    {
        return view('purchases.demand-index', [
            'lists' => DemandList::withCount('items')->latest('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['title' => ['nullable', 'string', 'max:120']]);

        $list = DemandList::create([
            'title' => filled($data['title'] ?? null) ? $data['title'] : 'Demand list ' . now()->format('d M Y'),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('demand-lists.show', $list)->with('success', 'List created. Now add the products.');
    }

    public function show(DemandList $list)
    {
        $list->load('items.product');

        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit', 'purchase_price', 'wholesale_price']);

        // Last paid is needed for every product in the picker and for every line already on the list.
        $lastPaid = $this->lastPaid($products->pluck('id')
            ->merge($list->items->pluck('product_id'))
            ->unique()
            ->values()
            ->all());

        return view('purchases.demand-show', [
            'list' => $list,
            'products' => $products,
            'productData' => $products->map(fn ($p) => [
                'id' => $p->id,
                'label' => $p->name . ' (' . $p->sku . ')',
                'unit' => $p->unit,
                'cost' => (float) $p->purchase_price,
                'wholesale' => (float) $p->wholesale_price,
                'last_paid' => isset($lastPaid[$p->id]) ? (float) $lastPaid[$p->id] : null,
            ])->values(),
            'lastPaid' => $lastPaid,
        ]);
    }

    /**
     * Quick Buy-style entry: several product rows saved together.
     * Every row is checked first; if any row is wrong, nothing is saved.
     */
    public function addLines(Request $request, DemandList $list)
    {
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.product' => ['required', 'string', 'max:200'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.pack_qty' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], [
            'lines.required' => 'Add at least one product before saving.',
            'lines.*.product.required' => 'Pick a product in every row, or remove the empty row.',
            'lines.*.quantity.required' => 'Enter a quantity in every row.',
            'lines.*.quantity.min' => 'Quantity must be at least 1.',
        ]);

        $errors = [];
        $picked = [];   // product id => ['quantity' => int, 'pack' => ?int]
        $rowOf = [];    // product id => row number, for duplicate messages
        $row = 0;

        foreach ($data['lines'] as $line) {
            $row++;
            $product = $this->resolveProduct($line['product']);

            // findByName() does not load is_active, so the flag is checked with a fresh query.
            $active = $product !== null && Product::whereKey($product->id)->where('is_active', true)->exists();
            if (! $active) {
                $errors[] = 'Row ' . $row . ': "' . $line['product'] . '" is not an active product. Pick it from the list.';
                continue;
            }
            if (isset($picked[$product->id])) {
                $errors[] = 'Row ' . $row . ': ' . $product->name . ' is already in row ' . $rowOf[$product->id] . '. Use one row per product.';
                continue;
            }

            $rowOf[$product->id] = $row;
            $picked[$product->id] = [
                'quantity' => (int) $line['quantity'],
                'pack' => isset($line['pack_qty']) ? (int) $line['pack_qty'] : null,
            ];
        }

        if ($errors) {
            return back()->withInput()->with('line_errors', $errors);
        }

        DB::transaction(function () use ($list, $picked) {
            foreach ($picked as $productId => $line) {
                $item = $list->items()->firstOrNew(['product_id' => $productId]);
                $item->quantity = ($item->exists ? $item->quantity : 0) + $line['quantity'];
                if ($line['pack'] !== null) {
                    $item->pack_qty = $line['pack'];
                }
                $item->save();
            }
            $list->touch();
        });

        $count = count($picked);

        return redirect()->route('demand-lists.show', $list)
            ->with('success', $count . ' product' . ($count === 1 ? '' : 's') . ' saved to the list.');
    }

    /** Adds a product, or adds to its quantity if it is already on the list. */
    public function addItem(Request $request, DemandList $list)
    {
        $data = $request->validate([
            'product' => ['required', 'string', 'max:200'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'pack_qty' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], ['product.required' => 'Pick a product from the list.']);

        $product = $this->resolveProduct($data['product']);
        if (! $product) {
            return back()->withInput()->with('error', 'That product was not found. Pick it from the list, or add it on the Products screen first.');
        }

        $item = $list->items()->firstOrNew(['product_id' => $product->id]);
        $item->quantity = ($item->exists ? $item->quantity : 0) + $data['quantity'];
        if (isset($data['pack_qty'])) {
            $item->pack_qty = $data['pack_qty'];
        }
        $item->save();
        $list->touch();

        return back()->with('success', $product->name . ' is on the list. Quantity: ' . $item->quantity . '.');
    }

    /** Saves unit quantities and, when sent, pack quantities. A blank pack quantity clears it. */
    public function updateItems(Request $request, DemandList $list)
    {
        $data = $request->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:1', 'max:100000'],
            'packs' => ['nullable', 'array'],
            'packs.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $packs = $data['packs'] ?? [];
        foreach ($data['quantities'] as $id => $qty) {
            $update = ['quantity' => (int) $qty];
            if (array_key_exists($id, $packs)) {
                $update['pack_qty'] = $packs[$id] === null ? null : (int) $packs[$id];
            }
            $list->items()->whereKey((int) $id)->update($update);
        }
        $list->touch();

        return back()->with('success', 'Quantities saved.');
    }

    public function removeItem(DemandList $list, DemandListItem $item)
    {
        abort_unless($item->demand_list_id === $list->id, 404);
        $item->delete();

        return back()->with('success', 'Removed from the list.');
    }

    /** Printable sheet in the same layout as the hospital's demand list. */
    public function sheet(DemandList $list): View
    {
        $items = $list->load('items.product')->items
            ->sortBy(fn ($i) => $i->product->name)
            ->values();

        return view('purchases.demand-print', [
            'list' => $list,
            'items' => $items,
            'lastPaid' => $this->lastPaid($items->pluck('product_id')->all()),
        ]);
    }

    public function export(DemandList $list): StreamedResponse
    {
        $list->load('items.product');
        $lastPaid = $this->lastPaid($list->items->pluck('product_id')->all());
        $name = 'demand-' . \Illuminate\Support\Str::slug($list->title) . '-' . today()->toDateString() . '.csv';

        return response()->streamDownload(function () use ($list, $lastPaid) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['S.No', 'Product', 'SKU', 'Unit', 'Required unit qty', 'Required pack qty', 'Current cost', 'Last paid', 'Wholesale', 'Line cost']);
            foreach ($list->items->sortBy(fn ($i) => $i->product->name) as $n => $item) {
                $p = $item->product;
                $cost = (float) $p->purchase_price;
                fputcsv($out, [
                    $n + 1,
                    $this->safe($p->name),
                    $this->safe((string) $p->sku),
                    $this->safe((string) $p->unit),
                    $item->quantity,
                    $item->pack_qty ?? '',
                    number_format($cost, 2, '.', ''),
                    isset($lastPaid[$p->id]) ? number_format($lastPaid[$p->id], 2, '.', '') : '',
                    number_format((float) $p->wholesale_price, 2, '.', ''),
                    number_format(\App\Services\DemandPricing::lineTotal($item->quantity, $item->pack_qty, $cost), 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Accepts "Name (SKU)" from the picker, or a plain name. */
    private function resolveProduct(string $label): ?Product
    {
        if (preg_match('/\(([^()]+)\)\s*$/', $label, $m)) {
            $bySku = Product::where('sku', trim($m[1]))->first();
            if ($bySku) {
                return $bySku;
            }
        }

        return ProductMatcher::findByName(preg_replace('/\s*\([^()]*\)\s*$/', '', $label));
    }

    /** Price each product was last bought at on a posted purchase, keyed by product id. */
    private function lastPaid(array $productIds): Collection
    {
        if (! $productIds) {
            return collect();
        }

        return DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchases.status', 'posted')
            ->whereIn('purchase_items.product_id', $productIds)
            ->orderBy('purchases.id')
            ->get(['purchase_items.product_id', 'purchase_items.unit_cost'])
            ->groupBy('product_id')
            ->map(fn ($rows) => (float) $rows->last()->unit_cost);
    }

    /** Guards against spreadsheet formula injection from product names. */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
