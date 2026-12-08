<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $sales = Sale::with('customer')
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('invoice_no', 'like', $s)->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $s)));
            })
            ->when($request->filled('customer'), fn ($q) => $q->where('customer_id', $request->customer))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('invoice_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('invoice_date', '<=', $request->to))
            ->latest('invoice_date')->latest('id')
            ->paginate(20)->withQueryString();

        return view('sales.index', ['sales' => $sales]);
    }

    public function create(Request $request)
    {
        $oldLines = collect(old('lines', []))->map(function ($l) {
            $p = Product::find($l['product_id'] ?? 0);

            return $p ? [
                'product_id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'unit' => $p->unit,
                'stock' => $p->batches()->where(fn ($w) => $w->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))->sum('quantity'),
                'quantity' => $l['quantity'] ?? 1, 'unit_price' => $l['unit_price'] ?? $p->wholesale_price,
            ] : null;
        })->filter()->values();

        return view('sales.create', [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'selectedCustomer' => old('customer_id', $request->query('customer')),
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
