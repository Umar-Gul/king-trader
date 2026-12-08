<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    private static ?array $cache = null;

    public static function get(string $key, ?string $default = null): ?string
    {
        self::$cache ??= self::pluck('value', 'key')->all();

        return self::$cache[$key] ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
        self::$cache = null;
    }

    /** Business details printed on every invoice. */
    public static function business(): array
    {
        return [
            'name' => self::get('business_name', config('kingtrader.name')),
            'address' => self::get('business_address', ''),
            'phone' => self::get('business_phone', ''),
            'email' => self::get('business_email', ''),
            'tax_no' => self::get('business_tax_no', ''),
            'terms' => self::get('invoice_terms', 'Goods once sold will not be returned without the invoice. Check batch and expiry on delivery.'),
        ];
    }
}
