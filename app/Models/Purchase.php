<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Purchase extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date', 'due_date' => 'date', 'voided_at' => 'datetime',
            'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2',
            'paid' => 'decimal:2', 'returned' => 'decimal:2', 'refunded' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(PurchaseItem::class); }
    public function returns(): HasMany { return $this->hasMany(PurchaseReturn::class); }
    public function payments(): MorphMany { return $this->morphMany(Payment::class, 'reference'); }

    public function isVoid(): bool { return $this->status === 'void'; }

    /** What is still unpaid on this invoice after returns and refunds. */
    public function getDueAttribute(): float
    {
        return round((float) $this->total - (float) $this->returned - ((float) $this->paid - (float) $this->refunded), 2);
    }
}
