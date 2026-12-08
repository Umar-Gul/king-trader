<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')->withSum('batches', 'quantity')
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('sku', 'like', $s)->orWhere('manufacturer', 'like', $s));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->when($request->status === 'low', fn ($q) => $q->lowStock())
            ->when($request->status === 'out', fn ($q) => $q->outOfStock())
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('products.create', $this->formData());
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $this->validated($request, null, true);

        $product = DB::transaction(function () use ($data, $stock) {
            $product = Product::create(Arr::only($data, (new Product)->getFillable()));

            if (blank($product->sku)) {
                $product->update(['sku' => 'KT-' . str_pad((string) $product->id, 6, '0', STR_PAD_LEFT)]);
            }

            if ((int) ($data['opening_qty'] ?? 0) > 0) {
                $stock->receive(
                    $product,
                    $data['opening_batch_no'],
                    $data['opening_expiry'] ?? null,
                    (int) $data['opening_qty'],
                    (float) $product->purchase_price,
                    StockMovement::OPENING,
                    null,
                    null,
                    'Opening stock'
                );
            }

            return $product;
        });

        return redirect()->route('products.show', $product)->with('success', 'Product added.');
    }

    public function show(Product $product)
    {
        $product->load('category')->loadSum('batches', 'quantity');

        return view('products.show', [
            'product' => $product,
            'batches' => $product->batches()->orderByRaw('quantity = 0')->orderByRaw('expiry_date is null')->orderBy('expiry_date')->get(),
            'movements' => $product->movements()->with(['batch', 'user'])->latest('id')->limit(15)->get(),
        ]);
    }

    public function edit(Product $product)
    {
        return view('products.edit', $this->formData() + ['product' => $product]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product->id, false);
        $product->update(Arr::only($data, (new Product)->getFillable()));

        return redirect()->route('products.show', $product)->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        if ($product->batches()->exists() || $product->movements()->exists()) {
            return back()->with('error', 'This product has stock history and cannot be deleted. Mark it inactive instead.');
        }
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    private function formData(): array
    {
        return [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'units' => config('kingtrader.units'),
        ];
    }

    private function validated(Request $request, ?int $ignoreId, bool $creating): array
    {
        $request->merge([
            'has_expiry' => $request->boolean('has_expiry'),
            'is_active' => $request->boolean('is_active'),
        ]);

        $rules = [
            'name' => ['required', 'string', 'max:200'],
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'category_id' => ['required', 'exists:categories,id'],
            'manufacturer' => ['nullable', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:30'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'wholesale_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:10000000'],
            'has_expiry' => ['boolean'],
            'is_active' => ['boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if ($creating) {
            $hasOpening = (int) $request->input('opening_qty') > 0;
            $rules += [
                'opening_qty' => ['nullable', 'integer', 'min:0', 'max:10000000'],
                'opening_batch_no' => [Rule::requiredIf($hasOpening), 'nullable', 'string', 'max:50'],
                'opening_expiry' => [
                    Rule::requiredIf($hasOpening && $request->boolean('has_expiry')),
                    'nullable', 'date', 'after_or_equal:today',
                ],
            ];
        }

        return $request->validate($rules, [
            'opening_expiry.after_or_equal' => 'Expired stock cannot be added. Enter a future expiry date.',
            'opening_expiry.required' => 'Expiry date is required for products that expire.',
        ]);
    }
}
