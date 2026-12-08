<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $nearDays = config('kingtrader.near_expiry_days');

        return view('dashboard', [
            'todaySales' => (float) Sale::where('status', 'posted')->whereDate('invoice_date', today())->sum('total'),
            'todayPurchases' => (float) Purchase::where('status', 'posted')->whereDate('invoice_date', today())->sum('total'),
            'customerDues' => (float) Customer::where('balance', '>', 0)->sum('balance'),
            'supplierDues' => (float) Supplier::where('balance', '>', 0)->sum('balance'),
            'inventoryValue' => (float) DB::table('batches')->sum(DB::raw('quantity * purchase_price')),

            'lowStockCount' => Product::lowStock()->count(),
            'outOfStockCount' => Product::where('is_active', true)->outOfStock()->count(),
            'expiredCount' => Batch::inStock()->expired()->count(),
            'nearExpiryCount' => Batch::inStock()->nearExpiry()->count(),
            'nearDays' => $nearDays,

            'lowStockProducts' => Product::lowStock()->with('category')->withSum('batches', 'quantity')
                ->orderByRaw(Product::STOCK_SQL . ' asc')->limit(8)->get(),
            'expiringBatches' => Batch::with('product')->inStock()
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', today()->addDays($nearDays))
                ->orderBy('expiry_date')->limit(8)->get(),
            'recentMovements' => StockMovement::with(['product', 'user'])->latest('id')->limit(8)->get(),
            'recentTransactions' => $this->recentTransactions(),
        ]);
    }

    /** Latest sales, purchases and payments in one list. */
    private function recentTransactions()
    {
        $sales = Sale::with('customer')->latest('id')->limit(6)->get()->map(fn ($s) => [
            'when' => $s->created_at, 'kind' => 'Sale', 'ref' => $s->invoice_no, 'party' => $s->customer->name,
            'amount' => (float) $s->total, 'void' => $s->isVoid(), 'url' => route('sales.show', $s), 'in' => true,
        ]);
        $purchases = Purchase::with('supplier')->latest('id')->limit(6)->get()->map(fn ($p) => [
            'when' => $p->created_at, 'kind' => 'Purchase', 'ref' => $p->invoice_no, 'party' => $p->supplier->name,
            'amount' => (float) $p->total, 'void' => $p->isVoid(), 'url' => route('purchases.show', $p), 'in' => false,
        ]);
        $payments = Payment::with(['customer', 'supplier'])->whereNull('reference_id')->latest('id')->limit(6)->get()->map(fn ($p) => [
            'when' => $p->created_at, 'kind' => $p->isReceipt() ? 'Receipt' : 'Payment', 'ref' => $p->voucher_no,
            'party' => $p->party?->name, 'amount' => (float) $p->amount, 'void' => $p->isVoid(),
            'url' => route('payments.show', $p), 'in' => $p->isReceipt(),
        ]);

        return $sales->concat($purchases)->concat($payments)->sortByDesc('when')->take(8)->values();
    }
}
