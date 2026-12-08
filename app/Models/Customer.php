<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Customer extends Model
{
    protected $fillable = [
        'name', 'contact_person', 'phone', 'email', 'city', 'address',
        'credit_days', 'credit_limit', 'opening_balance', 'balance', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'credit_days' => 'integer',
            'credit_limit' => 'decimal:2',
            'opening_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** True once the customer has a balance or any posted sale/receipt (tables arrive in Phase 2). */
    public function hasTransactions(): bool
    {
        if ((float) $this->balance != 0.0) {
            return true;
        }
        foreach (['sales', 'payments', 'sale_returns'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('customer_id', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
