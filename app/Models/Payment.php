<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    public const METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'cheque' => 'Cheque'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['payment_date' => 'date', 'voided_at' => 'datetime', 'amount' => 'decimal:2'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reference(): MorphTo { return $this->morphTo(); }
    public function allocations(): HasMany { return $this->hasMany(PaymentAllocation::class); }

    public function isVoid(): bool { return $this->status === 'void'; }
    public function isReceipt(): bool { return $this->type === 'receipt'; }

    public function getPartyAttribute(): ?Model
    {
        return $this->isReceipt() ? $this->customer : $this->supplier;
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->method] ?? ucfirst($this->method);
    }
}
