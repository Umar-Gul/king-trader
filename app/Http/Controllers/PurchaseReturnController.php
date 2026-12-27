<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Services\ReturnService;
use Illuminate\Http\Request;

class PurchaseReturnController extends Controller
{
    public function index(Request $request)
    {
        $returns = PurchaseReturn::with(['purchase', 'supplier'])
            ->select('purchase_returns.*')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'purchase_returns.supplier_id')
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('purchase_returns.return_no', 'like', $s)->orWhere('suppliers.name', 'like', $s));
            })
            ->orderByRaw('suppliers.name IS NULL')
            ->orderByRaw('LOWER(suppliers.name)')
            ->orderByDesc('purchase_returns.return_date')
            ->orderByDesc('purchase_returns.id')
            ->paginate(20)->withQueryString();

        return view('returns.index', ['kind' => 'purchase', 'returns' => $returns]);
    }

    public function create(Request $request)
    {
        $purchase = Purchase::with(['supplier', 'items.product', 'items.batch'])->findOrFail($request->query('purchase'));
        if ($purchase->isVoid()) {
            return redirect()->route('purchases.show', $purchase)->with('error', 'Returns cannot be made against a cancelled purchase.');
        }

        return view('returns.create', ['kind' => 'purchase', 'doc' => $purchase, 'items' => $purchase->items]);
    }

    public function store(Request $request, ReturnService $service)
    {
        $data = $request->validate([
            'purchase_id' => ['required', 'exists:purchases,id'],
            'return_date' => ['required', 'date', 'before_or_equal:today'],
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $return = $service->purchaseReturn(Purchase::findOrFail($data['purchase_id']), $data['qty'], (float) ($data['refund_amount'] ?? 0), $data['return_date'], $data['notes'] ?? null);
        } catch (BusinessException $e) {
            return back()->withInput()->withErrors(['return' => $e->getMessage()]);
        }

        return redirect()->route('purchase-returns.show', $return)->with('success', 'Return ' . $return->return_no . ' recorded and stock removed.');
    }

    public function show(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load(['purchase', 'supplier', 'user', 'items.product', 'items.batch']);

        return view('returns.show', ['kind' => 'purchase', 'return' => $purchaseReturn]);
    }
}
