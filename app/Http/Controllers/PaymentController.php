<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Supplier;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::with(['customer', 'supplier'])
            ->select('payments.*')
            ->leftJoin('customers', 'customers.id', '=', 'payments.customer_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'payments.supplier_id')
            ->when($request->filled('type'), fn ($q) => $q->where('payments.type', $request->type))
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('payments.voucher_no', 'like', $s)
                    ->orWhere('customers.name', 'like', $s)
                    ->orWhere('suppliers.name', 'like', $s));
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('payments.payment_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('payments.payment_date', '<=', $request->to))
            ->orderByRaw('COALESCE(customers.name, suppliers.name) IS NULL')
            ->orderByRaw('LOWER(COALESCE(customers.name, suppliers.name))')
            ->orderByDesc('payments.payment_date')
            ->orderByDesc('payments.id')
            ->paginate(25)->withQueryString();

        return view('payments.index', ['payments' => $payments]);
    }

    public function create(Request $request, string $type)
    {
        $isReceipt = $type === 'receipt';
        $parties = ($isReceipt ? Customer::query() : Supplier::query())
            ->where('balance', '>', 0)->orderBy('name')->get();

        return view('payments.create', [
            'type' => $type,
            'parties' => $parties,
            'selected' => old('party_id', $request->query('party')),
        ]);
    }

    public function store(Request $request, PaymentService $service)
    {
        $data = $request->validate([
            'type' => ['required', 'in:receipt,payment'],
            'party_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'method' => ['required', 'in:cash,bank,cheque'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $party = $data['type'] === 'receipt' ? Customer::findOrFail($data['party_id']) : Supplier::findOrFail($data['party_id']);

        try {
            $payment = $service->record($data['type'], $party, (float) $data['amount'], $data['method'], $data['payment_date'], $data['notes'] ?? null, null, true);
        } catch (BusinessException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('payments.show', $payment)->with('success', ($payment->isReceipt() ? 'Receipt ' : 'Payment ') . $payment->voucher_no . ' recorded.');
    }

    public function show(Payment $payment)
    {
        $payment->load(['customer', 'supplier', 'user', 'reference']);

        return view('payments.show', ['payment' => $payment]);
    }

    public function void(Request $request, Payment $payment, PaymentService $service)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can cancel a payment.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        try {
            $service->void($payment, $data['reason']);
        } catch (BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('payments.show', $payment)->with('success', 'Cancelled. The balance was restored.');
    }
}
