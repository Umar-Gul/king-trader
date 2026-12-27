<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\PriceHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Price list and order list. Changes only wholesale prices (never stock),
 * and exports or prints the same rows.
 */
class PriceListController extends Controller
{
    public function index(Request $request)
    {
        return view('products.price-list', [
            'rows' => $this->query($request)->paginate(50)->withQueryString(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'filters' => $this->filters($request),
        ]);
    }

    /** Saves the wholesale prices that were changed on the page. Stock is never touched. */
    public function update(Request $request)
    {
        $data = $request->validate([
            'prices' => ['required', 'array', 'max:500'],
            'prices.*' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ], ['prices.required' => 'There are no prices to save.']);

        $changed = 0;

        DB::transaction(function () use ($data, &$changed) {
            $products = Product::whereIn('id', array_keys($data['prices']))->lockForUpdate()->get()->keyBy('id');

            foreach ($data['prices'] as $id => $value) {
                $product = $products->get((int) $id);
                if (! $product || $value === null || $value === '') {
                    continue;
                }

                $new = round((float) $value, 2);
                if (round((float) $product->wholesale_price, 2) !== $new) {
                    $product->update(['wholesale_price' => $new]);
                    PriceHistoryService::recordIfChanged($product, 'price list');
                    $changed++;
                }
            }
        });

        return back()->with('success', $changed === 0
            ? 'No prices changed.'
            : $changed . ($changed === 1 ? ' wholesale price' : ' wholesale prices') . ' saved.');
    }

    public function export(Request $request): StreamedResponse
    {
        $name = ($request->boolean('order') ? 'order-list' : 'price-list') . '-' . today()->toDateString() . '.csv';

        return response()->streamDownload(function () use ($request) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads UTF-8 correctly
            fputcsv($out, ['S.No', 'Product', 'SKU', 'Unit', 'Wholesale price', 'Current stock', 'Order qty']);

            $number = 0;
            foreach ($this->query($request)->get() as $product) {
                fputcsv($out, [
                    ++$number,
                    $this->safe($product->name),
                    $this->safe((string) $product->sku),
                    $this->safe((string) $product->unit),
                    number_format((float) $product->wholesale_price, 2, '.', ''),
                    $this->stock($product),
                    '', // Order qty is filled in by hand
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function print(Request $request)
    {
        return view('products.price-list-print', [
            'rows' => $this->query($request)->get(),
            'order' => $request->boolean('order'),
            'filters' => $this->filters($request),
        ]);
    }

    /** Products matching the filters. The order list is products at zero stock or at/below their alert level. */
    private function query(Request $request)
    {
        $search = '%' . $request->input('q') . '%';

        return Product::with('category')->withSum('batches', 'quantity')
            ->where('is_active', true)
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', $search)->orWhere('sku', 'like', $search)))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', (int) $request->input('category')))
            ->when($request->boolean('order'), fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw(Product::STOCK_SQL . ' = 0')
                ->orWhere(fn ($x) => $x->where('reorder_level', '>', 0)
                    ->whereRaw(Product::STOCK_SQL . ' <= products.reorder_level'))))
            ->orderBy('name');
    }

    private function filters(Request $request): array
    {
        return [
            'q' => (string) $request->input('q', ''),
            'category' => (string) $request->input('category', ''),
            'order' => $request->boolean('order'),
        ];
    }

    private function stock(Product $product): int
    {
        return (int) ($product->batches_sum_quantity ?? 0);
    }

    /** Guard against spreadsheet formula injection from product names. */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
