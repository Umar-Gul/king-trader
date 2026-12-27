<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(private StockService $stock, private PaymentService $payments)
    {
    }

    /**
     * @param array{customer_id:int, invoice_date:string, discount?:mixed, payment_type:string, paid?:mixed, method?:string, notes?:?string, lines:array} $data
     */
    public function create(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $customer = Customer::whereKey($data['customer_id'])->lockForUpdate()->firstOrFail();
            if (! $customer->is_active) {
                throw new BusinessException('This customer is inactive.');
            }

            $lines = collect($data['lines'])->map(function ($l) {
                $list = round((float) ($l['list_price'] ?? $l['unit_price']), 2);
                $pct = min(max((float) ($l['discount_pct'] ?? 0), 0), 100);

                return [
                    'product_id' => (int) $l['product_id'],
                    'quantity' => (int) $l['quantity'],
                    'list_price' => $list,
                    'discount_pct' => round($pct, 2),
                    // Net price after the line discount. Totals, stock and reports use this value.
                    'unit_price' => round($list * (1 - $pct / 100), 2),
                ];
            })->values();

            $subtotal = round($lines->sum(fn ($l) => $l['quantity'] * $l['unit_price']), 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            if ($discount > $subtotal) {
                throw new BusinessException('Discount cannot be more than the invoice subtotal.');
            }
            $total = round($subtotal - $discount, 2);
            if ($total <= 0) {
                throw new BusinessException('The invoice total must be greater than zero.');
            }

            $paid = match ($data['payment_type']) {
                'cash' => $total,
                'credit' => 0.0,
                default => round((float) ($data['paid'] ?? 0), 2),
            };
            if ($data['payment_type'] === 'partial' && ($paid <= 0 || $paid >= $total)) {
                throw new BusinessException('For a partial payment, enter an amount above zero and below the invoice total.');
            }

            $unpaid = round($total - $paid, 2);
            $limit = (float) $customer->credit_limit;
            if ($limit > 0 && $unpaid > 0 && round((float) $customer->balance + $unpaid, 2) > $limit) {
                $cur = config('kingtrader.currency');
                throw new BusinessException("Credit limit exceeded. Limit {$cur} " . number_format($limit, 2) . ', current balance ' . number_format((float) $customer->balance, 2) . ', this invoice adds ' . number_format($unpaid, 2) . '.');
            }

            $date = Carbon::parse($data['invoice_date']);
            $sale = Sale::create([
                'customer_id' => $customer->id,
                'invoice_date' => $date,
                'due_date' => ($unpaid > 0 && $customer->credit_days > 0) ? $date->copy()->addDays($customer->credit_days) : null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => $paid,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'user_id' => auth()->id(),
            ]);
            $sale->update(['invoice_no' => 'INV-' . str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($lines as $line) {
                $product = Product::findOrFail($line['product_id']);
                if (! $product->is_active) {
                    throw new BusinessException("{$product->name} is inactive and cannot be sold.");
                }
                foreach ($this->stock->deductFefo($product, $line['quantity'], StockMovement::SALE, $sale, 'Sale ' . $sale->invoice_no) as $part) {
                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'batch_id' => $part['batch']->id,
                        'quantity' => $part['quantity'],
                        'unit_price' => $line['unit_price'],
                        'list_price' => $line['list_price'],
                        'discount_pct' => $line['discount_pct'],
                        'unit_cost' => $part['cost'],
                        'total' => round($part['quantity'] * $line['unit_price'], 2),
                    ]);
                }
            }

            $customer->increment('balance', $total);

            if ($paid > 0) {
                $this->payments->record('receipt', $customer, $paid, $data['method'] ?? 'cash', $date, 'Paid with ' . $sale->invoice_no, $sale);
            }

            return $sale->fresh();
        });
    }

    /** Cancel an invoice: stock goes back to the same batches and the balance is reversed. */
    public function void(Sale $sale, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $reason) {
            $locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'posted') {
                throw new BusinessException('This invoice is already cancelled.');
            }
            if ($locked->returns()->where('status', '!=', 'void')->exists()) {
                throw new BusinessException('This invoice has returns against it and cannot be cancelled.');
            }

            foreach ($locked->items()->with('batch')->get() as $item) {
                $this->stock->returnToBatch($item->batch, $item->quantity, StockMovement::SALE_VOID, $locked, 'Cancelled ' . $locked->invoice_no);
            }

            Customer::whereKey($locked->customer_id)->lockForUpdate()->firstOrFail()->decrement('balance', (float) $locked->total);

            foreach ($locked->payments()->where('status', 'posted')->get() as $payment) {
                $this->payments->void($payment, 'Invoice cancelled', true);
            }

            $locked->update(['status' => 'void', 'void_reason' => $reason, 'voided_at' => now()]);

            return $locked;
        });
    }
}
