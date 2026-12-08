<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $purchases = Purchase::with('supplier')
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('invoice_no', 'like', $s)->orWhere('supplier_ref', 'like', $s)
                    ->orWhereHas('supplier', fn ($c) => $c->where('name', 'like', $s)));
            })
            ->when($request->filled('supplier'), fn ($q) => $q->where('supplier_id', $request->supplier))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('invoice_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('invoice_date', '<=', $request->to))
            ->latest('invoice_date')->latest('id')
            ->paginate(20)->withQueryString();

        return view('purchases.index', ['purchases' => $purchases]);
    }

    public function create(Request $request)
    {
        $oldLines = collect(old('lines', []))->map(function ($l) {
            $p = Product::find($l['product_id'] ?? 0);

            return $p ? [
                'product_id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'unit' => $p->unit, 'has_expiry' => (bool) $p->has_expiry,
                'quantity' => $l['quantity'] ?? 1, 'unit_cost' => $l['unit_cost'] ?? $p->purchase_price,
                'batch_no' => $l['batch_no'] ?? '', 'expiry_date' => $l['expiry_date'] ?? '',
            ] : null;
        })->filter()->values();

        return view('purchases.create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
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
            'discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'exists:products,id'],
            'lines.*.batch_no' => ['required', 'string', 'max:50'],
            'lines.*.expiry_date' => ['nullable', 'date', 'after_or_equal:today'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'lines.required' => 'Add at least one product to the purchase.',
            'lines.*.expiry_date.after_or_equal' => 'Expired stock cannot be received. Check the expiry dates.',
            'lines.*.batch_no.required' => 'Every line needs a batch number.',
        ]);

        try {
            $purchase = $service->create($data);
        } catch (BusinessException $e) {
            return back()->withInput()->withErrors(['invoice' => $e->getMessage()]);
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase ' . $purchase->invoice_no . ' posted and stock received.');
    }

    public function show(Purchase $purchase)
    {
        $purchase->load(['supplier', 'user', 'items.product', 'returns', 'payments']);

        return view('purchases.show', ['purchase' => $purchase]);
    }

    public function print(Purchase $purchase)
    {
        $purchase->load(['supplier', 'user', 'items.product']);

        return view('purchases.print', ['purchase' => $purchase]);
    }

    public function void(Request $request, Purchase $purchase, PurchaseService $service)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can cancel a purchase.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $service->void($purchase, $data['reason']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('purchases.show', $purchase)->with('success', 'Purchase cancelled. Stock and balance were reversed.');
    }
}
