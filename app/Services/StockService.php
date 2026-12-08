<?php

namespace App\Services;

use App\Exceptions\StockException;
use App\Models\Batch;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * All stock changes go through here so every change is atomic, batch-based,
 * never negative, and always leaves a stock_movements row behind.
 */
class StockService
{
    /**
     * Add stock to a batch (creating the batch if it does not exist yet).
     */
    public function receive(
        Product $product,
        string $batchNo,
        ?string $expiry,
        int $qty,
        float $cost,
        string $type = StockMovement::OPENING,
        ?Model $reference = null,
        ?int $supplierId = null,
        ?string $notes = null,
    ): Batch {
        if ($qty < 1) {
            throw new StockException('Quantity must be at least 1.');
        }
        $expiry = $expiry ?: null;
        $batchNo = trim($batchNo);

        return DB::transaction(function () use ($product, $batchNo, $expiry, $qty, $cost, $type, $reference, $supplierId, $notes) {
            $batch = Batch::where('product_id', $product->id)
                ->where('batch_no', $batchNo)
                ->lockForUpdate()
                ->first();

            if ($batch) {
                $existing = $batch->expiry_date?->toDateString();
                if ($existing !== $expiry) {
                    $shown = $existing ?? 'no expiry';
                    throw new StockException("Batch {$batchNo} already exists for this product with a different expiry ({$shown}). Use a different batch number or the same expiry date.");
                }
                // Weighted-average cost when the same batch is topped up.
                $newQty = $batch->quantity + $qty;
                $avg = (($batch->quantity * (float) $batch->purchase_price) + ($qty * $cost)) / $newQty;
                $batch->quantity = $newQty;
                $batch->purchase_price = round($avg, 2);
                $batch->supplier_id = $supplierId ?? $batch->supplier_id;
                $batch->save();
            } else {
                $batch = Batch::create([
                    'product_id' => $product->id,
                    'supplier_id' => $supplierId,
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiry,
                    'quantity' => $qty,
                    'purchase_price' => round($cost, 2),
                ]);
            }

            $this->log($batch, $type, $qty, $cost, $reference, $notes);

            return $batch;
        });
    }

    /**
     * Manually increase (+) or decrease (-) a specific batch. Never goes below zero.
     */
    public function adjust(Batch $batch, int $delta, ?string $notes = null): Batch
    {
        if ($delta === 0) {
            throw new StockException('Adjustment quantity cannot be zero.');
        }

        return DB::transaction(function () use ($batch, $delta, $notes) {
            $locked = Batch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $new = $locked->quantity + $delta;

            if ($new < 0) {
                throw new StockException("Cannot remove " . abs($delta) . " — only {$locked->quantity} in batch {$locked->batch_no}.");
            }

            $locked->quantity = $new;
            $locked->save();

            $this->log(
                $locked,
                $delta > 0 ? StockMovement::ADJUSTMENT_IN : StockMovement::ADJUSTMENT_OUT,
                $delta,
                (float) $locked->purchase_price,
                null,
                $notes
            );

            return $locked;
        });
    }

    /**
     * Take stock for a sale: first-expiry-first-out, expired batches excluded.
     * Products without expiry dates are taken oldest batch first.
     *
     * @return array<int, array{batch: Batch, quantity: int, cost: float}>
     */
    public function deductFefo(Product $product, int $qty, string $type, ?Model $reference = null, ?string $notes = null): array
    {
        if ($qty < 1) {
            throw new StockException('Quantity must be at least 1.');
        }

        return DB::transaction(function () use ($product, $qty, $type, $reference, $notes) {
            $batches = Batch::where('product_id', $product->id)
                ->where('quantity', '>', 0)
                ->where(fn ($w) => $w->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', today()))
                ->orderByRaw('expiry_date is null')
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = (int) $batches->sum('quantity');
            if ($available < $qty) {
                throw new StockException("{$product->name}: only {$available} available to sell (expired stock is excluded), but {$qty} requested.");
            }

            $remaining = $qty;
            $allocations = [];
            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min($batch->quantity, $remaining);
                $batch->quantity -= $take;
                $batch->save();
                $this->log($batch, $type, -$take, (float) $batch->purchase_price, $reference, $notes);
                $allocations[] = ['batch' => $batch, 'quantity' => $take, 'cost' => (float) $batch->purchase_price];
                $remaining -= $take;
            }

            return $allocations;
        });
    }

    /** Take stock out of one specific batch (purchase returns, cancelled purchases). Expiry does not matter here. */
    public function withdraw(Batch $batch, int $qty, string $type, ?Model $reference = null, ?string $notes = null): Batch
    {
        return DB::transaction(function () use ($batch, $qty, $type, $reference, $notes) {
            $locked = Batch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($locked->quantity < $qty) {
                $name = $locked->product->name ?? 'product';
                throw new StockException("Batch {$locked->batch_no} of {$name} has only {$locked->quantity} left, so {$qty} cannot be taken out.");
            }
            $locked->quantity -= $qty;
            $locked->save();
            $this->log($locked, $type, -$qty, (float) $locked->purchase_price, $reference, $notes);

            return $locked;
        });
    }

    /** Put stock back into the batch it came from (sale returns, cancelled sales). */
    public function returnToBatch(Batch $batch, int $qty, string $type, ?Model $reference = null, ?string $notes = null): Batch
    {
        return DB::transaction(function () use ($batch, $qty, $type, $reference, $notes) {
            $locked = Batch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $locked->quantity += $qty;
            $locked->save();
            $this->log($locked, $type, $qty, (float) $locked->purchase_price, $reference, $notes);

            return $locked;
        });
    }

    private function log(Batch $batch, string $type, int $qty, float $cost, ?Model $reference, ?string $notes): StockMovement
    {
        return StockMovement::create([
            'product_id' => $batch->product_id,
            'batch_id' => $batch->id,
            'type' => $type,
            'quantity' => $qty,
            'quantity_after' => $batch->quantity,
            'unit_cost' => round($cost, 2),
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'notes' => $notes,
            'user_id' => auth()->id(),
        ]);
    }
}
