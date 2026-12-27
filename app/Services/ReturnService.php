<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;

/**
 * Credit factor: if the invoice had a discount, returned goods are credited at the discounted price.
 *
 * Customer balance after a sale return  = balance - credit + cash refunded
 * Supplier balance after a purchase return = balance - credit + cash received back
 */
class ReturnService
{
    public function __construct(private StockService $stock)
    {
    }

    /** @param array<int,int|string> $quantities  sale_item_id => quantity to return */
    public function saleReturn(Sale $sale, array $quantities, float $refund, $date, ?string $notes): SaleReturn
    {
        return DB::transaction(function () use ($sale, $quantities, $refund, $date, $notes) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if ($sale->status !== 'posted') {
                throw new BusinessException('Returns cannot be made against a cancelled invoice.');
            }

            $factor = (float) $sale->subtotal > 0 ? (float) $sale->total / (float) $sale->subtotal : 1.0;
            $items = SaleItem::where('sale_id', $sale->id)->lockForUpdate()->get()->keyBy('id');

            $rows = [];
            $total = 0.0;
            foreach ($quantities as $itemId => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }
                $item = $items->get((int) $itemId) ?? throw new BusinessException('An item does not belong to this invoice.');
                if ($qty > $item->returnable) {
                    throw new BusinessException("Only {$item->returnable} can still be returned for {$item->product->name} (batch {$item->batch->batch_no}).");
                }
                $credit = round($qty * (float) $item->unit_price * $factor, 2);
                $total = round($total + $credit, 2);
                $rows[] = [$item, $qty, $credit];
            }
            if (! $rows) {
                throw new BusinessException('Enter a quantity for at least one item.');
            }

            $refund = round($refund, 2);
            $refundable = round((float) $sale->paid - (float) $sale->refunded, 2);
            if ($refund < 0 || $refund > $total || $refund > $refundable) {
                throw new BusinessException('The cash refund cannot be more than the return value (' . number_format($total, 2) . ') or the amount the customer paid on this invoice (' . number_format(max($refundable, 0), 2) . ').');
            }

            $return = SaleReturn::create([
                'sale_id' => $sale->id, 'customer_id' => $sale->customer_id, 'return_date' => $date,
                'total' => $total, 'refund_amount' => $refund, 'notes' => $notes, 'user_id' => auth()->id(),
            ]);
            $return->update(['return_no' => 'SRN-' . str_pad((string) $return->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($rows as [$item, $qty, $credit]) {
                SaleReturnItem::create([
                    'sale_return_id' => $return->id, 'sale_item_id' => $item->id, 'product_id' => $item->product_id,
                    'batch_id' => $item->batch_id, 'quantity' => $qty, 'unit_price' => $item->unit_price, 'total' => $credit,
                ]);
                $item->increment('returned_qty', $qty);
                $this->stock->returnToBatch($item->batch, $qty, StockMovement::SALE_RETURN, $return, 'Return ' . $return->return_no);
            }

            $sale->increment('returned', $total);
            $sale->increment('refunded', $refund);
            Customer::whereKey($sale->customer_id)->lockForUpdate()->firstOrFail()
                ->increment('balance', round($refund - $total, 2));

            return $return;
        });
    }

    /** Cancels a sale return: takes the returned stock back out, reverses the balance and refund, and hides it from history. */
    public function cancelSaleReturn(SaleReturn $return, string $reason): SaleReturn
    {
        return DB::transaction(function () use ($return, $reason) {
            $locked = SaleReturn::whereKey($return->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'void') {
                throw new BusinessException('This return is already cancelled.');
            }

            $sale = Sale::whereKey($locked->sale_id)->lockForUpdate()->firstOrFail();

            foreach ($locked->items()->get() as $row) {
                $item = SaleItem::whereKey($row->sale_item_id)->lockForUpdate()->firstOrFail();
                $this->stock->withdraw($item->batch, (int) $row->quantity, StockMovement::SALE_VOID, $locked, 'Return ' . $locked->return_no . ' cancelled');
                $item->decrement('returned_qty', (int) $row->quantity);
            }

            $sale->decrement('returned', (float) $locked->total);
            $sale->decrement('refunded', (float) $locked->refund_amount);
            Customer::whereKey($locked->customer_id)->lockForUpdate()->firstOrFail()
                ->decrement('balance', round((float) $locked->refund_amount - (float) $locked->total, 2));

            $locked->update(['status' => 'void', 'void_reason' => $reason, 'voided_at' => now()]);

            return $locked;
        });
    }
    /** @param array<int,int|string> $quantities  purchase_item_id => quantity to return */
    public function purchaseReturn(Purchase $purchase, array $quantities, float $refund, $date, ?string $notes): PurchaseReturn
    {
        return DB::transaction(function () use ($purchase, $quantities, $refund, $date, $notes) {
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->status !== 'posted') {
                throw new BusinessException('Returns cannot be made against a cancelled purchase.');
            }

            $factor = (float) $purchase->subtotal > 0 ? (float) $purchase->total / (float) $purchase->subtotal : 1.0;
            $items = PurchaseItem::where('purchase_id', $purchase->id)->lockForUpdate()->get()->keyBy('id');

            $rows = [];
            $total = 0.0;
            foreach ($quantities as $itemId => $qty) {
                $qty = (int) $qty;
                if ($qty <= 0) {
                    continue;
                }
                $item = $items->get((int) $itemId) ?? throw new BusinessException('An item does not belong to this purchase.');
                if ($qty > $item->returnable) {
                    throw new BusinessException("Only {$item->returnable} can still be returned for {$item->product->name} (batch {$item->batch_no}).");
                }
                $credit = round($qty * (float) $item->unit_cost * $factor, 2);
                $total = round($total + $credit, 2);
                $rows[] = [$item, $qty, $credit];
            }
            if (! $rows) {
                throw new BusinessException('Enter a quantity for at least one item.');
            }

            $refund = round($refund, 2);
            $refundable = round((float) $purchase->paid - (float) $purchase->refunded, 2);
            if ($refund < 0 || $refund > $total || $refund > $refundable) {
                throw new BusinessException('The cash refund cannot be more than the return value (' . number_format($total, 2) . ') or the amount paid on this purchase (' . number_format(max($refundable, 0), 2) . ').');
            }

            $return = PurchaseReturn::create([
                'purchase_id' => $purchase->id, 'supplier_id' => $purchase->supplier_id, 'return_date' => $date,
                'total' => $total, 'refund_amount' => $refund, 'notes' => $notes, 'user_id' => auth()->id(),
            ]);
            $return->update(['return_no' => 'PRN-' . str_pad((string) $return->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($rows as [$item, $qty, $credit]) {
                // Throws if that stock has already been sold, so inventory stays correct.
                $this->stock->withdraw($item->batch, $qty, StockMovement::PURCHASE_RETURN, $return, 'Return ' . $return->return_no);
                PurchaseReturnItem::create([
                    'purchase_return_id' => $return->id, 'purchase_item_id' => $item->id, 'product_id' => $item->product_id,
                    'batch_id' => $item->batch_id, 'quantity' => $qty, 'unit_cost' => $item->unit_cost, 'total' => $credit,
                ]);
                $item->increment('returned_qty', $qty);
            }

            $purchase->increment('returned', $total);
            $purchase->increment('refunded', $refund);
            Supplier::whereKey($purchase->supplier_id)->lockForUpdate()->firstOrFail()
                ->increment('balance', round($refund - $total, 2));

            return $return;
        });
    }
}
