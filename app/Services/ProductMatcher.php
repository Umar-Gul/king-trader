<?php

namespace App\Services;

/**
 * Compares product names during imports. Two names match when they are the same
 * once spaces are collapsed and letter case is ignored.
 */
class ProductMatcher
{
    public static function key(?string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $name)));
    }
}
