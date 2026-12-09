<?php

namespace App\Services;

use App\Models\Product;

/**
 * Stand-in for the price history service. It updates a product's prices and
 * reports whether anything changed. It does NOT write price history rows yet.
 */
class PriceHistoryService
{
    /** Updates whichever prices differ. Returns true when a price was changed. */
    public static function applyPrices(Product $product, ?float $purchasePrice, ?float $wholesalePrice, string $source): bool
    {
        $changes = [];
        if ($purchasePrice !== null && round($purchasePrice, 2) !== round((float) $product->purchase_price, 2)) {
            $changes['purchase_price'] = $purchasePrice;
        }
        if ($wholesalePrice !== null && round($wholesalePrice, 2) !== round((float) $product->wholesale_price, 2)) {
            $changes['wholesale_price'] = $wholesalePrice;
        }
        if (! $changes) {
            return false;
        }

        $product->update($changes);

        return true;
    }

    /** Placeholder: price history is not recorded until the history table is restored. */
    public static function recordIfChanged(Product $product, string $source): void
    {
    }
}
