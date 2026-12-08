<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['expiry_date' => 'date', 'unit_cost' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }

    public function getReturnableAttribute(): int { return $this->quantity - $this->returned_qty; }
}
