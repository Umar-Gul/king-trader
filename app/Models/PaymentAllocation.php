<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One slice of a standalone receipt or supplier payment applied to an invoice. */
class PaymentAllocation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function sale(): BelongsTo { return $this->belongsTo(Sale::class); }
    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
}
