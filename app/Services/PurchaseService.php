<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(private StockService $stock, private PaymentService $payments)
    {
    }

    /**
     * @param array{supplier_id:int, invoice_date:string, supplier_ref?:?string, discount?:mixed, payment_type:string, paid?:mixed, method?:string, notes?:?string, lines:array} $data
     */
    public function create(array $data): Purchase
    {
        return DB::transaction(function () use ($data) {
            $supplier = Supplier::whereKey($data['supplier_id'])->lockForUpdate()->firstOrFail();
            if (! $supplier->is_active) {
                throw new BusinessException('This supplier is inactive.');
            }

            $lines = collect($data['lines'])->map(function ($l) {
                $list = round((float) ($l['list_cost'] ?? $l['unit_cost']), 2);
                $pct = min(max((float) ($l['discount_pct'] ?? 0), 0), 100);

                return [
                    'product_id' => (int) $l['product_id'],
                    'batch_no' => trim((string) $l['batch_no']),
                    'expiry_date' => ! empty($l['expiry_date']) ? $l['expiry_date'] : null,
                    'quantity' => (int) $l['quantity'],
                    'list_cost' => $list,
                    'discount_pct' => round($pct, 2),
                    // Net cost after the line discount. Stock value, batch cost and totals use this value.
                    'unit_cost' => round($list * (1 - $pct / 100), 2),
                ];
            })->values();

            $subtotal = round($lines->sum(fn ($l) => $l['quantity'] * $l['unit_cost']), 2);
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

            $date = Carbon::parse($data['invoice_date']);
            $purchase = Purchase::create([
                'supplier_id' => $supplier->id,
                'invoice_date' => $date,
                'due_date' => ($unpaid > 0 && $supplier->credit_days > 0) ? $date->copy()->addDays($supplier->credit_days) : null,
                'supplier_ref' => $data['supplier_ref'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => $paid,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'user_id' => auth()->id(),
            ]);
            $purchase->update(['invoice_no' => 'PUR-' . str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($lines as $index => $line) {
                $product = Product::findOrFail($line['product_id']);
                if (! $product->is_active) {
                    throw new BusinessException("{$product->name} is inactive and cannot be purchased.");
                }
                if ($line['expiry_date'] && Carbon::parse($line['expiry_date'])->lt(today())) {
                    throw new BusinessException("{$product->name}: expired stock cannot be received.");
                }

                // Batch numbers are optional on supplier invoices. Keep each
                // unlabelled receipt in its own batch for stock and return tracking.
                $batchNo = $line['batch_no'] !== ''
                    ? $line['batch_no']
                    : 'AUTO-PUR-' . $purchase->id . '-' . ($index + 1);

                $batch = $this->stock->receive(
                    $product, $batchNo, $line['expiry_date'], $line['quantity'], $line['unit_cost'],
                    StockMovement::PURCHASE, $purchase, $supplier->id, 'Purchase ' . $purchase->invoice_no
                );

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'batch_id' => $batch->id,
                    'batch_no' => $batchNo,
                    'expiry_date' => $line['expiry_date'],
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'],
                    'list_cost' => $line['list_cost'],
                    'discount_pct' => $line['discount_pct'],
                    'total' => round($line['quantity'] * $line['unit_cost'], 2),
                ]);

                $product->update(['purchase_price' => $line['unit_cost']]); // latest cost becomes the product's default
            }

            $supplier->increment('balance', $total);

            if ($paid > 0) {
                $this->payments->record('payment', $supplier, $paid, $data['method'] ?? 'cash', $date, 'Paid with ' . $purchase->invoice_no, $purchase);
            }

            return $purchase->fresh();
        });
    }

    /** Cancel a purchase: only possible while all of its stock is still on the shelf. */
    public function void(Purchase $purchase, string $reason): Purchase
    {
        return DB::transaction(function () use ($purchase, $reason) {
            $locked = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'posted') {
                throw new BusinessException('This purchase is already cancelled.');
            }
            if ($locked->returns()->exists()) {
                throw new BusinessException('This purchase has returns against it and cannot be cancelled.');
            }

            foreach ($locked->items()->with(['batch.product'])->get() as $item) {
                // Throws if part of the batch was already sold, so stock can never go negative.
                $this->stock->withdraw($item->batch, $item->quantity, StockMovement::PURCHASE_VOID, $locked, 'Cancelled ' . $locked->invoice_no);
            }

            Supplier::whereKey($locked->supplier_id)->lockForUpdate()->firstOrFail()->decrement('balance', (float) $locked->total);

            foreach ($locked->payments()->where('status', 'posted')->get() as $payment) {
                $this->payments->void($payment, 'Invoice cancelled', true);
            }

            $locked->update(['status' => 'void', 'void_reason' => $reason, 'voided_at' => now()]);

            return $locked;
        });
    }
}
