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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Periods the trend and profit charts can show, in days. */
    public const PERIODS = [7, 30, 90];

    public function __invoke(Request $request)
    {
        $nearDays = config('kingtrader.near_expiry_days');

        $period = $request->integer('period', 30);
        if (! in_array($period, self::PERIODS, true)) {
            $period = 30;
        }

        return view('dashboard', [
            'todaySales' => (float) Sale::where('status', 'posted')->whereDate('invoice_date', today())->sum(DB::raw('total - returned')),
            'todayPurchases' => (float) Purchase::where('status', 'posted')->whereDate('invoice_date', today())->sum(DB::raw('total - returned')),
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
        ] + $this->chartData($period));
    }

    /**
     * Series for the dashboard charts: daily sales, purchases and gross profit for the chosen period,
     * stock value by category, and top products this month.
     */
    private function chartData(int $days): array
    {
        $start = today()->subDays($days - 1);
        $from = $start->toDateString();

        $sales = Sale::where('status', 'posted')->whereDate('invoice_date', '>=', $from)
            ->selectRaw('DATE(invoice_date) as d, SUM(total) as t')->groupBy('d')->pluck('t', 'd');
        $purchases = Purchase::where('status', 'posted')->whereDate('invoice_date', '>=', $from)
            ->selectRaw('DATE(invoice_date) as d, SUM(total) as t')->groupBy('d')->pluck('t', 'd');

        // Same definition as the profit report: revenue is net of the invoice discount and returned quantities,
        // cost is the batch cost at the time of sale.
        $profit = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->where('s.status', 'posted')
            ->whereDate('s.invoice_date', '>=', $from)
            ->selectRaw('DATE(s.invoice_date) as d,
                SUM((si.quantity - si.returned_qty) * si.unit_price * (s.total / NULLIF(s.subtotal, 0))) as revenue,
                SUM((si.quantity - si.returned_qty) * si.unit_cost) as cost')
            ->groupBy('d')->get()->keyBy('d');

        $trend = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i);
            $key = $date->toDateString();
            $revenue = round((float) ($profit[$key]->revenue ?? 0), 2);
            $cost = round((float) ($profit[$key]->cost ?? 0), 2);

            $trend[] = [
                'label' => $date->format('d M'),
                'sales' => (float) ($sales[$key] ?? 0),
                'purchases' => (float) ($purchases[$key] ?? 0),
                'revenue' => $revenue,
                'cost' => $cost,
                'profit' => round($revenue - $cost, 2),
            ];
        }

        // Stock value at cost, grouped by category. The top five are shown and the rest is grouped as "Other".
        $categories = DB::table('batches')
            ->join('products', 'products.id', '=', 'batches.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('batches.quantity', '>', 0)
                      ->selectRaw("COALESCE(categories.name, 'Uncategorised') as category_name, SUM(batches.quantity * batches.purchase_price) as value")
            ->groupBy('category_name')->orderByDesc('value')->get()
            ->map(fn ($r) => ['name' => $r->category_name, 'value' => (float) $r->value])
            ->filter(fn ($r) => $r['value'] > 0)->values();

        $top = $categories->take(5)->values()->all();
        $rest = $categories->slice(5)->sum('value');
        if ($rest > 0) {
            $top[] = ['name' => 'Other', 'value' => (float) $rest];
        }

        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'posted')
            ->whereDate('sales.invoice_date', '>=', now()->startOfMonth()->toDateString())
            ->selectRaw('products.name as name, SUM(sale_items.quantity) as qty, SUM(sale_items.quantity * sale_items.unit_price) as amount')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('amount')->limit(5)->get()
            ->map(fn ($r) => ['name' => $r->name, 'qty' => (int) $r->qty, 'amount' => (float) $r->amount])
            ->values()->all();

        return [
            'period' => $days,
            'trend' => $trend,
            'categoryMix' => $top,
            'topProducts' => $topProducts,
            'monthLabel' => now()->format('F Y'),
        ];
    }

    /** Latest sales, purchases and payments in one list. */
    private function recentTransactions()
    {
        $sales = Sale::with('customer')->where('status', '!=', 'void')->latest('id')->limit(6)->get()->map(fn ($s) => [
            'when' => $s->created_at, 'kind' => 'Sale', 'ref' => $s->invoice_no, 'party' => $s->customer->name,
            'amount' => (float) $s->total, 'void' => $s->isVoid(), 'url' => route('sales.show', $s), 'in' => true,
        ]);
        $purchases = Purchase::with('supplier')->where('status', '!=', 'void')->latest('id')->limit(6)->get()->map(fn ($p) => [
            'when' => $p->created_at, 'kind' => 'Purchase', 'ref' => $p->invoice_no, 'party' => $p->supplier->name,
            'amount' => (float) $p->total, 'void' => $p->isVoid(), 'url' => route('purchases.show', $p), 'in' => false,
        ]);
        $payments = Payment::with(['customer', 'supplier'])->whereNull('reference_id')->where('status', '!=', 'void')->latest('id')->limit(6)->get()->map(fn ($p) => [
            'when' => $p->created_at, 'kind' => $p->isReceipt() ? 'Receipt' : 'Payment', 'ref' => $p->voucher_no,
            'party' => $p->party?->name, 'amount' => (float) $p->amount, 'void' => $p->isVoid(),
            'url' => route('payments.show', $p), 'in' => $p->isReceipt(),
        ]);

        return $sales->concat($purchases)->concat($payments)->sortByDesc('when')->take(8)->values();
    }
}
