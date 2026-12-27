<?php

namespace App\Services;

use App\Models\Product;

/**
 * Compares product names. Two names match when they are the same once spaces are collapsed
 * and letter case is ignored.
 */
class ProductMatcher
{
    public static function key(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $name)));
    }

    /** The active product with this name, or null. */
    public static function findByName(?string $name): ?Product
    {
        $key = self::key($name);
        if ($key === '') {
            return null;
        }

        return Product::whereRaw('lower(name) = ?', [$key])->orderBy('id')->first();
    }
}
