<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Batch extends Model
{
    protected $fillable = ['product_id', 'supplier_id', 'batch_no', 'expiry_date', 'quantity', 'purchase_price'];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'quantity' => 'integer',
            'purchase_price' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** none | expired | near | ok  (a batch is sellable through its expiry date) */
    public function getExpiryStateAttribute(): string
    {
        if (! $this->expiry_date) {
            return 'none';
        }
        if ($this->expiry_date->lt(today())) {
            return 'expired';
        }

        return $this->expiry_date->lte(today()->addDays(config('kingtrader.near_expiry_days'))) ? 'near' : 'ok';
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('batches.quantity', '>', 0);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('batches.expiry_date')->whereDate('batches.expiry_date', '<', today());
    }

    public function scopeNearExpiry(Builder $query): Builder
    {
        return $query->whereNotNull('batches.expiry_date')
            ->whereDate('batches.expiry_date', '>=', today())
            ->whereDate('batches.expiry_date', '<=', today()->addDays(config('kingtrader.near_expiry_days')));
    }
}
