<?php

namespace App\Http\Controllers;

use App\Exceptions\StockException;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'instock');

        $batches = Batch::with('product.category')
            ->select('batches.*')
            ->join('products', 'products.id', '=', 'batches.product_id')
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('batch_no', 'like', $s)
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $s)->orWhere('sku', 'like', $s)));
            })
            ->when($status === 'instock', fn ($q) => $q->inStock())
            ->when($status === 'expired', fn ($q) => $q->inStock()->expired())
            ->when($status === 'near', fn ($q) => $q->inStock()->nearExpiry())
            ->when($status === 'empty', fn ($q) => $q->where('batches.quantity', 0))
            ->orderByRaw('LOWER(products.name)')
            ->orderByRaw('batches.expiry_date is null')
            ->orderBy('batches.expiry_date')
            ->orderBy('batches.id')
            ->paginate(25)
            ->withQueryString();

        return view('inventory.index', [
            'batches' => $batches,
            'status' => $status,
            'stockValue' => (float) DB::table('batches')->sum(DB::raw('quantity * purchase_price')),
            'expiredCount' => Batch::inStock()->expired()->count(),
            'nearCount' => Batch::inStock()->nearExpiry()->count(),
            'lowCount' => Product::lowStock()->count(),
        ]);
    }

    public function movements(Request $request)
    {
        $movements = StockMovement::with(['product', 'batch', 'user'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->whereHas('product', fn ($p) => $p->where('name', 'like', $s)->orWhere('sku', 'like', $s));
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('inventory.movements', ['movements' => $movements]);
    }

    public function create(Request $request)
    {
        return view('inventory.add-stock', [
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku', 'unit', 'purchase_price', 'has_expiry']),
            'selected' => $request->input('product'),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'batch_no' => ['required', 'string', 'max:50'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'expiry_date.after_or_equal' => 'Expired stock cannot be added. Enter a future expiry date.',
        ]);

        $product = Product::findOrFail($data['product_id']);

        if ($product->has_expiry && empty($data['expiry_date'])) {
            return back()->withInput()->withErrors(['expiry_date' => 'Expiry date is required for this product.']);
        }

        try {
            $stock->receive(
                $product, $data['batch_no'], $data['expiry_date'] ?? null, (int) $data['quantity'],
                (float) $data['purchase_price'], StockMovement::ADJUSTMENT_IN, null, null,
                $data['notes'] ?? 'Manual stock addition'
            );
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['batch_no' => $e->getMessage()]);
        }

        return redirect()->route('products.show', $product)->with('success', 'Stock added to batch ' . $data['batch_no'] . '.');
    }

    public function adjust(Batch $batch)
    {
        return view('inventory.adjust', ['batch' => $batch->load('product')]);
    }

    public function adjustStore(Request $request, Batch $batch, StockService $stock)
    {
        $data = $request->validate([
            'direction' => ['required', 'in:increase,decrease'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'notes' => ['required', 'string', 'max:255'],
        ], ['notes.required' => 'Enter a reason for this adjustment (damage, count correction, etc.).']);

        $delta = (int) $data['quantity'] * ($data['direction'] === 'decrease' ? -1 : 1);

        try {
            $stock->adjust($batch, $delta, $data['notes']);
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()->route('products.show', $batch->product_id)->with('success', 'Stock adjusted.');
    }
}
