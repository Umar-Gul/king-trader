<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\ReturnService;
use Illuminate\Http\Request;

class SaleReturnController extends Controller
{
    public function index(Request $request)
    {
        $returns = SaleReturn::with(['sale', 'customer'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('return_no', 'like', $s)->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $s)));
            })
            ->latest('return_date')->latest('id')->paginate(20)->withQueryString();

        return view('returns.index', ['kind' => 'sale', 'returns' => $returns]);
    }

    public function create(Request $request)
    {
        $sale = Sale::with(['customer', 'items.product', 'items.batch'])->findOrFail($request->query('sale'));
        if ($sale->isVoid()) {
            return redirect()->route('sales.show', $sale)->with('error', 'Returns cannot be made against a cancelled invoice.');
        }

        return view('returns.create', ['kind' => 'sale', 'doc' => $sale, 'items' => $sale->items]);
    }

    public function store(Request $request, ReturnService $service)
    {
        $data = $request->validate([
            'sale_id' => ['required', 'exists:sales,id'],
            'return_date' => ['required', 'date', 'before_or_equal:today'],
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $return = $service->saleReturn(Sale::findOrFail($data['sale_id']), $data['qty'], (float) ($data['refund_amount'] ?? 0), $data['return_date'], $data['notes'] ?? null);
        } catch (BusinessException $e) {
            return back()->withInput()->withErrors(['return' => $e->getMessage()]);
        }

        return redirect()->route('sale-returns.show', $return)->with('success', 'Return ' . $return->return_no . ' recorded and stock restored.');
    }

    public function show(SaleReturn $saleReturn)
    {
        $saleReturn->load(['sale', 'customer', 'user', 'items.product', 'items.batch']);

        return view('returns.show', ['kind' => 'sale', 'return' => $saleReturn]);
    }
}
