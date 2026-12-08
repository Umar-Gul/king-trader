<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds every report as plain data: title, filters, summary cards, columns, rows and totals.
 * One generic view renders them all and the same data feeds the CSV export.
 */
class ReportService
{
    public const REPORTS = [
        'sales' => ['title' => 'Sales report', 'group' => 'Sales and profit', 'icon' => 'cart', 'desc' => 'Invoices in a period with returns, payments and what is still due.'],
        'profit' => ['title' => 'Profit report', 'group' => 'Sales and profit', 'icon' => 'chart', 'desc' => 'Gross profit by product, from batch cost at the time of sale.'],
        'purchases' => ['title' => 'Purchases report', 'group' => 'Sales and profit', 'icon' => 'truck', 'desc' => 'Supplier invoices in a period with payments and what is still payable.'],
        'inventory' => ['title' => 'Current inventory', 'group' => 'Stock', 'icon' => 'archive', 'desc' => 'Stock on hand by product with value at cost and at wholesale price.'],
        'expiry' => ['title' => 'Expired and near-expiry stock', 'group' => 'Stock', 'icon' => 'clock', 'desc' => 'Batches that have expired or will expire soon, with the value at risk.'],
        'low-stock' => ['title' => 'Low and out of stock', 'group' => 'Stock', 'icon' => 'alert', 'desc' => 'Products at or below their reorder level, or with nothing left.'],
        'customer-dues' => ['title' => 'Customer dues', 'group' => 'Balances', 'icon' => 'users', 'desc' => 'Customers who owe money, with last invoice and last payment dates.'],
        'supplier-dues' => ['title' => 'Supplier dues', 'group' => 'Balances', 'icon' => 'cash', 'desc' => 'Suppliers you owe money to, with last purchase and last payment dates.'],
    ];

    public function run(string $key, array $f): array
    {
        return match ($key) {
            'sales' => $this->sales($f),
            'profit' => $this->profit($f),
            'purchases' => $this->purchases($f),
            'inventory' => $this->inventory($f),
            'expiry' => $this->expiry($f),
            'low-stock' => $this->lowStock(),
            'customer-dues' => $this->customerDues(),
            'supplier-dues' => $this->supplierDues(),
        };
    }

    // ------------------------------------------------------------------ sales & purchases

    private function sales(array $f): array
    {
        [$from, $to] = $this->range($f);

        $rows = Sale::with('customer')->where('status', 'posted')
            ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)
            ->when(! empty($f['customer']), fn ($q) => $q->where('customer_id', $f['customer']))
            ->orderBy('invoice_date')->orderBy('id')->get()
            ->map(fn ($s) => [
                'ref' => $s->invoice_no, 'url' => route('sales.show', $s), 'date' => $s->invoice_date->toDateString(),
                'party' => $s->customer->name, 'total' => (float) $s->total, 'returns' => (float) $s->returned,
                'net' => round((float) $s->total - (float) $s->returned, 2),
                'paid' => round((float) $s->paid - (float) $s->refunded, 2), 'due' => max($s->due, 0.0),
            ]);

        return $this->build('sales', "{$this->d($from)} to {$this->d($to)}. Cancelled invoices are excluded.", ['date', 'customer'], [
            ['key' => 'ref', 'label' => 'Invoice', 'type' => 'text', 'link' => 'url'],
            ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
            ['key' => 'party', 'label' => 'Customer', 'type' => 'text'],
            ['key' => 'total', 'label' => 'Invoice total', 'type' => 'money'],
            ['key' => 'returns', 'label' => 'Returns', 'type' => 'money'],
            ['key' => 'net', 'label' => 'Net sales', 'type' => 'money'],
            ['key' => 'paid', 'label' => 'Paid', 'type' => 'money'],
            ['key' => 'due', 'label' => 'Still due', 'type' => 'money'],
        ], $rows, ['total', 'returns', 'net', 'paid', 'due'], [
            ['label' => 'Invoices', 'value' => $rows->count(), 'type' => 'int'],
            ['label' => 'Net sales', 'value' => $rows->sum('net'), 'type' => 'money'],
            ['label' => 'Collected', 'value' => $rows->sum('paid'), 'type' => 'money'],
            ['label' => 'Still due', 'value' => $rows->sum('due'), 'type' => 'money'],
        ]);
    }

    private function purchases(array $f): array
    {
        [$from, $to] = $this->range($f);

        $rows = Purchase::with('supplier')->where('status', 'posted')
            ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)
            ->when(! empty($f['supplier']), fn ($q) => $q->where('supplier_id', $f['supplier']))
            ->orderBy('invoice_date')->orderBy('id')->get()
            ->map(fn ($p) => [
                'ref' => $p->invoice_no, 'url' => route('purchases.show', $p), 'date' => $p->invoice_date->toDateString(),
                'party' => $p->supplier->name, 'total' => (float) $p->total, 'returns' => (float) $p->returned,
                'net' => round((float) $p->total - (float) $p->returned, 2),
                'paid' => round((float) $p->paid - (float) $p->refunded, 2), 'due' => max($p->due, 0.0),
            ]);

        return $this->build('purchases', "{$this->d($from)} to {$this->d($to)}. Cancelled purchases are excluded.", ['date', 'supplier'], [
            ['key' => 'ref', 'label' => 'Invoice', 'type' => 'text', 'link' => 'url'],
            ['key' => 'date', 'label' => 'Date', 'type' => 'date'],
            ['key' => 'party', 'label' => 'Supplier', 'type' => 'text'],
            ['key' => 'total', 'label' => 'Invoice total', 'type' => 'money'],
            ['key' => 'returns', 'label' => 'Returns', 'type' => 'money'],
            ['key' => 'net', 'label' => 'Net purchases', 'type' => 'money'],
            ['key' => 'paid', 'label' => 'Paid', 'type' => 'money'],
            ['key' => 'due', 'label' => 'Still payable', 'type' => 'money'],
        ], $rows, ['total', 'returns', 'net', 'paid', 'due'], [
            ['label' => 'Invoices', 'value' => $rows->count(), 'type' => 'int'],
            ['label' => 'Net purchases', 'value' => $rows->sum('net'), 'type' => 'money'],
            ['label' => 'Paid', 'value' => $rows->sum('paid'), 'type' => 'money'],
            ['label' => 'Still payable', 'value' => $rows->sum('due'), 'type' => 'money'],
        ]);
    }

    // ------------------------------------------------------------------ profit

    private function profit(array $f): array
    {
        [$from, $to] = $this->range($f);

        // Revenue is net of the invoice discount and of returned quantities; cost is the batch cost at the time of sale.
        $rows = DB::table('sale_items as si')
            ->join('sales as s', 's.id', '=', 'si.sale_id')
            ->join('products as p', 'p.id', '=', 'si.product_id')
            ->where('s.status', 'posted')
            ->whereDate('s.invoice_date', '>=', $from)->whereDate('s.invoice_date', '<=', $to)
            ->when(! empty($f['category']), fn ($q) => $q->where('p.category_id', $f['category']))
            ->groupBy('p.id', 'p.name', 'p.sku')
            ->selectRaw('p.id, p.name, p.sku,
                sum(si.quantity - si.returned_qty) as qty,
                sum((si.quantity - si.returned_qty) * si.unit_price * (s.total / s.subtotal)) as revenue,
                sum((si.quantity - si.returned_qty) * si.unit_cost) as cost')
            ->orderByDesc('revenue')->get()
            ->map(function ($r) {
                $revenue = round((float) $r->revenue, 2);
                $cost = round((float) $r->cost, 2);
                $profit = round($revenue - $cost, 2);

                return [
                    'name' => $r->name . ($r->sku ? " ({$r->sku})" : ''), 'url' => route('products.show', $r->id),
                    'qty' => (int) $r->qty, 'revenue' => $revenue, 'cost' => $cost, 'profit' => $profit,
                    'margin' => $revenue > 0 ? round($profit / $revenue * 100, 1) : null,
                ];
            });

        $revenue = round($rows->sum('revenue'), 2);
        $cost = round($rows->sum('cost'), 2);
        $profit = round($revenue - $cost, 2);

        return $this->build('profit', "{$this->d($from)} to {$this->d($to)}. Returns are deducted, cancelled invoices excluded, business expenses not included.", ['date', 'category'], [
            ['key' => 'name', 'label' => 'Product', 'type' => 'text', 'link' => 'url'],
            ['key' => 'qty', 'label' => 'Net qty sold', 'type' => 'int'],
            ['key' => 'revenue', 'label' => 'Net sales', 'type' => 'money'],
            ['key' => 'cost', 'label' => 'Cost of goods', 'type' => 'money'],
            ['key' => 'profit', 'label' => 'Gross profit', 'type' => 'money'],
            ['key' => 'margin', 'label' => 'Margin', 'type' => 'pct'],
        ], $rows, ['revenue', 'cost', 'profit'], [
            ['label' => 'Net sales', 'value' => $revenue, 'type' => 'money'],
            ['label' => 'Cost of goods', 'value' => $cost, 'type' => 'money'],
            ['label' => 'Gross profit', 'value' => $profit, 'type' => 'money', 'tone' => $profit >= 0 ? 'green' : 'red'],
            ['label' => 'Margin', 'value' => $revenue > 0 ? round($profit / $revenue * 100, 1) : 0, 'type' => 'pct'],
        ]);
    }

    // ------------------------------------------------------------------ stock

    private function inventory(array $f): array
    {
        $rows = DB::table('products as p')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('batches as b', 'b.product_id', '=', 'p.id')
            ->where('p.is_active', true)
            ->when(! empty($f['category']), fn ($q) => $q->where('p.category_id', $f['category']))
            ->groupBy('p.id', 'p.name', 'p.sku', 'p.unit', 'p.wholesale_price', 'c.name')
            ->when(! empty($f['in_stock']), fn ($q) => $q->havingRaw('coalesce(sum(b.quantity), 0) > 0'))
            ->selectRaw('p.id, p.name, p.sku, p.unit, p.wholesale_price, c.name as category,
                coalesce(sum(b.quantity), 0) as stock, coalesce(sum(b.quantity * b.purchase_price), 0) as cost_value')
            ->orderBy('p.name')->get()
            ->map(fn ($r) => [
                'name' => $r->name . ($r->sku ? " ({$r->sku})" : ''), 'url' => route('products.show', $r->id),
                'category' => $r->category, 'unit' => $r->unit, 'stock' => (int) $r->stock,
                'cost_value' => round((float) $r->cost_value, 2),
                'sale_value' => round((int) $r->stock * (float) $r->wholesale_price, 2),
            ]);

        return $this->build('inventory', 'Active products as of today. Value at cost uses each batch\'s own cost.', ['category', 'in_stock'], [
            ['key' => 'name', 'label' => 'Product', 'type' => 'text', 'link' => 'url'],
            ['key' => 'category', 'label' => 'Category', 'type' => 'text'],
            ['key' => 'unit', 'label' => 'Unit', 'type' => 'text'],
            ['key' => 'stock', 'label' => 'In stock', 'type' => 'int'],
            ['key' => 'cost_value', 'label' => 'Value at cost', 'type' => 'money'],
            ['key' => 'sale_value', 'label' => 'Value at wholesale', 'type' => 'money'],
        ], $rows, ['cost_value', 'sale_value'], [
            ['label' => 'Products listed', 'value' => $rows->count(), 'type' => 'int'],
            ['label' => 'Stock value at cost', 'value' => $rows->sum('cost_value'), 'type' => 'money'],
            ['label' => 'Stock value at wholesale', 'value' => $rows->sum('sale_value'), 'type' => 'money'],
        ]);
    }

    private function expiry(array $f): array
    {
        $days = max(1, min((int) ($f['days'] ?? config('kingtrader.near_expiry_days')), 3650));

        $rows = Batch::with('product')->inStock()->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', today()->addDays($days))
            ->orderBy('expiry_date')->orderBy('id')->get()
            ->map(function ($b) {
                $expired = $b->expiry_state === 'expired';

                return [
                    'name' => $b->product->name, 'url' => route('products.show', $b->product_id), 'batch' => $b->batch_no,
                    'expiry' => $b->expiry_date->toDateString(),
                    'status' => $expired ? 'Expired' : ((int) today()->diffInDays($b->expiry_date)) . ' days left',
                    'status_class' => $expired ? 'badge-red' : 'badge-amber',
                    'expired' => $expired, 'qty' => $b->quantity, 'cost' => (float) $b->purchase_price,
                    'value' => round($b->quantity * (float) $b->purchase_price, 2),
                ];
            });

        $expired = $rows->where('expired', true);
        $near = $rows->where('expired', false);

        return $this->build('expiry', "Batches still in stock that have expired or expire within {$days} days.", ['days'], [
            ['key' => 'name', 'label' => 'Product', 'type' => 'text', 'link' => 'url'],
            ['key' => 'batch', 'label' => 'Batch', 'type' => 'text'],
            ['key' => 'expiry', 'label' => 'Expiry date', 'type' => 'date'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
            ['key' => 'qty', 'label' => 'Quantity', 'type' => 'int'],
            ['key' => 'cost', 'label' => 'Unit cost', 'type' => 'money'],
            ['key' => 'value', 'label' => 'Value at cost', 'type' => 'money'],
        ], $rows, ['value'], [
            ['label' => 'Expired batches', 'value' => $expired->count(), 'type' => 'int', 'tone' => 'red'],
            ['label' => 'Expired value at cost', 'value' => $expired->sum('value'), 'type' => 'money', 'tone' => 'red'],
            ['label' => 'Expiring soon', 'value' => $near->count(), 'type' => 'int', 'tone' => 'amber'],
            ['label' => 'Expiring value at cost', 'value' => $near->sum('value'), 'type' => 'money', 'tone' => 'amber'],
        ], ['days' => $days]);
    }

    private function lowStock(): array
    {
        $rows = Product::with('category')->withSum('batches', 'quantity')
            ->where('is_active', true)
            ->where(function ($w) {
                $w->whereRaw(Product::STOCK_SQL . ' = 0')
                    ->orWhere(fn ($x) => $x->where('reorder_level', '>', 0)->whereRaw(Product::STOCK_SQL . ' <= products.reorder_level'));
            })
            ->orderByRaw(Product::STOCK_SQL . ' asc')->orderBy('name')->get()
            ->map(fn ($p) => [
                'name' => $p->name . ($p->sku ? " ({$p->sku})" : ''), 'url' => route('products.show', $p),
                'category' => $p->category->name, 'unit' => $p->unit, 'stock' => $p->stock, 'reorder' => $p->reorder_level,
                'status' => $p->stock <= 0 ? 'Out of stock' : 'Low', 'status_class' => $p->stock <= 0 ? 'badge-red' : 'badge-amber',
            ]);

        return $this->build('low-stock', 'Active products with no stock, or at/below their low-stock alert level.', [], [
            ['key' => 'name', 'label' => 'Product', 'type' => 'text', 'link' => 'url'],
            ['key' => 'category', 'label' => 'Category', 'type' => 'text'],
            ['key' => 'unit', 'label' => 'Unit', 'type' => 'text'],
            ['key' => 'stock', 'label' => 'In stock', 'type' => 'int'],
            ['key' => 'reorder', 'label' => 'Alert level', 'type' => 'int'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
        ], $rows, [], [
            ['label' => 'Out of stock', 'value' => $rows->where('stock', 0)->count(), 'type' => 'int', 'tone' => 'red'],
            ['label' => 'Low stock', 'value' => $rows->where('stock', '>', 0)->count(), 'type' => 'int', 'tone' => 'amber'],
        ]);
    }

    // ------------------------------------------------------------------ balances

    private function customerDues(): array
    {
        $rows = Customer::query()->select('customers.*')
            ->selectSub(DB::table('sales')->selectRaw('max(invoice_date)')->whereColumn('sales.customer_id', 'customers.id')->where('status', 'posted'), 'last_doc')
            ->selectSub(DB::table('payments')->selectRaw('max(payment_date)')->whereColumn('payments.customer_id', 'customers.id')->where('status', 'posted'), 'last_payment')
            ->where('balance', '>', 0)->orderByDesc('balance')->get()
            ->map(fn ($c) => [
                'name' => $c->name, 'url' => route('customers.show', $c), 'phone' => $c->phone,
                'terms' => $c->credit_days > 0 ? "Net {$c->credit_days} days" : 'Cash',
                'limit' => (float) $c->credit_limit > 0 ? (float) $c->credit_limit : null,
                'used' => (float) $c->credit_limit > 0 ? round((float) $c->balance / (float) $c->credit_limit * 100, 1) : null,
                'last_doc' => $c->last_doc ? substr($c->last_doc, 0, 10) : null,
                'last_payment' => $c->last_payment ? substr($c->last_payment, 0, 10) : null,
                'balance' => (float) $c->balance,
            ]);

        return $this->build('customer-dues', 'Customers with an outstanding balance, largest first. Customers holding a credit are not listed.', [], [
            ['key' => 'name', 'label' => 'Customer', 'type' => 'text', 'link' => 'url'],
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'text'],
            ['key' => 'terms', 'label' => 'Terms', 'type' => 'text'],
            ['key' => 'limit', 'label' => 'Credit limit', 'type' => 'money'],
            ['key' => 'used', 'label' => 'Limit used', 'type' => 'pct'],
            ['key' => 'last_doc', 'label' => 'Last invoice', 'type' => 'date'],
            ['key' => 'last_payment', 'label' => 'Last receipt', 'type' => 'date'],
            ['key' => 'balance', 'label' => 'Owes us', 'type' => 'money'],
        ], $rows, ['balance'], [
            ['label' => 'Customers owing', 'value' => $rows->count(), 'type' => 'int'],
            ['label' => 'Total receivable', 'value' => $rows->sum('balance'), 'type' => 'money', 'tone' => 'amber'],
        ]);
    }

    private function supplierDues(): array
    {
        $rows = Supplier::query()->select('suppliers.*')
            ->selectSub(DB::table('purchases')->selectRaw('max(invoice_date)')->whereColumn('purchases.supplier_id', 'suppliers.id')->where('status', 'posted'), 'last_doc')
            ->selectSub(DB::table('payments')->selectRaw('max(payment_date)')->whereColumn('payments.supplier_id', 'suppliers.id')->where('status', 'posted'), 'last_payment')
            ->where('balance', '>', 0)->orderByDesc('balance')->get()
            ->map(fn ($s) => [
                'name' => $s->name, 'url' => route('suppliers.show', $s), 'phone' => $s->phone,
                'terms' => $s->credit_days > 0 ? "Net {$s->credit_days} days" : 'Cash',
                'last_doc' => $s->last_doc ? substr($s->last_doc, 0, 10) : null,
                'last_payment' => $s->last_payment ? substr($s->last_payment, 0, 10) : null,
                'balance' => (float) $s->balance,
            ]);

        return $this->build('supplier-dues', 'Suppliers with an outstanding balance, largest first. Suppliers holding a credit are not listed.', [], [
            ['key' => 'name', 'label' => 'Supplier', 'type' => 'text', 'link' => 'url'],
            ['key' => 'phone', 'label' => 'Phone', 'type' => 'text'],
            ['key' => 'terms', 'label' => 'Terms', 'type' => 'text'],
            ['key' => 'last_doc', 'label' => 'Last purchase', 'type' => 'date'],
            ['key' => 'last_payment', 'label' => 'Last payment', 'type' => 'date'],
            ['key' => 'balance', 'label' => 'We owe', 'type' => 'money'],
        ], $rows, ['balance'], [
            ['label' => 'Suppliers owed', 'value' => $rows->count(), 'type' => 'int'],
            ['label' => 'Total payable', 'value' => $rows->sum('balance'), 'type' => 'money', 'tone' => 'red'],
        ]);
    }

    // ------------------------------------------------------------------ helpers

    /** @return array{0:string,1:string} */
    private function range(array $f): array
    {
        $from = ! empty($f['from']) ? $f['from'] : today()->startOfMonth()->toDateString();
        $to = ! empty($f['to']) ? $f['to'] : today()->toDateString();

        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    private function d(string $date): string
    {
        return \Illuminate\Support\Carbon::parse($date)->format('d M Y');
    }

    private function build(string $key, string $subtitle, array $filters, array $columns, Collection $rows, array $totalKeys, array $summary, array $values = []): array
    {
        $totals = [];
        foreach ($totalKeys as $k) {
            $totals[$k] = round((float) $rows->sum($k), 2);
        }

        return [
            'key' => $key, 'title' => self::REPORTS[$key]['title'], 'subtitle' => $subtitle,
            'filters' => $filters, 'values' => $values, 'columns' => $columns,
            'rows' => $rows->values(), 'totals' => $totals, 'summary' => $summary,
        ];
    }
}
