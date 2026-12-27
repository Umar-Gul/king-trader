<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $sales = Sale::with('customer')
            ->select('sales.*')
            ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('sales.invoice_no', 'like', $s)->orWhere('customers.name', 'like', $s));
            })
            ->when($request->filled('customer'), fn ($q) => $q->where('sales.customer_id', $request->customer))
            ->when($request->filled('status'), fn ($q) => $q->where('sales.status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('sales.invoice_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('sales.invoice_date', '<=', $request->to))
            ->orderByRaw('customers.name IS NULL')
            ->orderByRaw('LOWER(customers.name)')
            ->orderByDesc('sales.invoice_date')
            ->orderByDesc('sales.id')
            ->paginate(20)->withQueryString();

        return view('sales.index', ['sales' => $sales]);
    }

    public function create(Request $request)
    {
        // Lines that failed validation are restored. Stock and prices are refreshed by the page from the lookup.
        $oldLines = collect(old('lines', []))->map(function ($l) {
            $p = Product::find($l['product_id'] ?? 0);

            return $p ? [
                'product_id' => $p->id,
                'quantity' => max(1, (int) ($l['quantity'] ?? 1)),
                'unit_price' => $l['unit_price'] ?? null,
                'list_price' => $l['list_price'] ?? null,
                'discount_pct' => $l['discount_pct'] ?? 0,
            ] : null;
        })->filter()->values();

        // "Sale all" from a purchase: one line per purchased product, capped at the stock that can still be sold.
        // Prices are left blank so the page fills them from the wholesale price.
        if ($request->filled('from_purchase')) {
            $purchase = Purchase::with('items.product')->find($request->integer('from_purchase'));

            if ($purchase && ! $purchase->isVoid()) {
                $oldLines = $purchase->items
                    ->filter(fn ($item) => $item->product && $item->product->is_active)
                    ->map(function ($item) {
                        $sellable = (int) DB::table('batches')
                            ->where('product_id', $item->product_id)
                            ->where('quantity', '>', 0)
                            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
                            ->sum('quantity');
                        $qty = min((int) $item->quantity, $sellable);

                        return $qty > 0 ? ['product_id' => $item->product_id, 'quantity' => $qty, 'unit_price' => null] : null;
                    })
                    ->filter()->values();
            }
        }

        if ($request->filled('from_sale')) {
            $source = Sale::with('items.product')->find($request->integer('from_sale'));

            if ($source && ! $source->isVoid()) {
                $oldLines = $source->items
                    ->filter(fn ($item) => $item->product && $item->product->is_active)
                    ->sortBy(fn ($item) => mb_strtolower($item->product->name))
                    ->map(function ($item) {
                        $sellable = (int) DB::table('batches')
                            ->where('product_id', $item->product_id)
                            ->where('quantity', '>', 0)
                            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
                            ->sum('quantity');
                        $qty = min((int) $item->quantity, $sellable);

                        return $qty > 0 ? ['product_id' => $item->product_id, 'quantity' => $qty, 'unit_price' => null] : null;
                    })
                    ->filter()->values();
            }
        }
        $productData = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'label' => $p->sku ? "{$p->name} ({$p->sku})" : $p->name,
                'name' => $p->name,
                'sku' => $p->sku,
                'unit' => $p->unit,
            ])
            ->values();

        return view('sales.create', [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'selectedCustomer' => old('customer_id', $request->query('customer')),
            'productData' => $productData,
            'oldLines' => $oldLines,
        ]);
    }

    public function store(Request $request, SaleService $service)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_type' => ['required', 'in:cash,credit,partial'],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.list_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], ['lines.required' => 'Add at least one product to the invoice.']);

        try {
            $sale = $service->create($data);
        } catch (BusinessException $e) {
            return back()->withInput()->withErrors(['invoice' => $e->getMessage()]);
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Invoice ' . $sale->invoice_no . ' created.');
    }

    public function show(Sale $sale)
    {
        $sale->load(['customer', 'user', 'items.product', 'items.batch', 'returns', 'payments']);

        return view('sales.show', ['sale' => $sale]);
    }

    public function print(Sale $sale)
    {
        $sale->load(['customer', 'user', 'items.product', 'items.batch']);

        return view('sales.print', ['sale' => $sale]);
    }

    public function changeDate(Request $request, Sale $sale)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can change an invoice date.');
        $data = $request->validate(['invoice_date' => ['required', 'date', 'before_or_equal:today']]);

        if ($sale->isVoid()) {
            return back()->with('error', 'A cancelled invoice cannot be changed.');
        }

        $sale->invoice_date = $data['invoice_date'];
        $sale->save();

        return back()->with('success', 'Invoice date changed to ' . $data['invoice_date'] . '.');
    }
    public function void(Request $request, Sale $sale, SaleService $service)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can cancel an invoice.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $service->void($sale, $data['reason']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $sale)->with('success', 'Invoice cancelled. Stock and balance were reversed.');
    }
}
