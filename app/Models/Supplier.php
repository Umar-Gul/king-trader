<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Supplier extends Model
{
    protected $fillable = [
        'name', 'contact_person', 'phone', 'email', 'city', 'address',
        'credit_days', 'opening_balance', 'balance', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'credit_days' => 'integer',
            'opening_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** True once the supplier has a balance or any posted purchase/payment (tables arrive in Phase 2). */
    public function hasTransactions(): bool
    {
        if ((float) $this->balance != 0.0) {
            return true;
        }
        foreach (['purchases', 'payments', 'purchase_returns'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('supplier_id', $this->id)->exists()) {
                return true;
            }
        }

        return DB::table('batches')->where('supplier_id', $this->id)->exists();
    }
}
