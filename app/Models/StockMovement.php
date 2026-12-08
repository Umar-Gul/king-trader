<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    public const OPENING = 'opening';
    public const ADJUSTMENT_IN = 'adjustment_in';
    public const ADJUSTMENT_OUT = 'adjustment_out';
    public const PURCHASE = 'purchase';
    public const SALE = 'sale';
    public const PURCHASE_RETURN = 'purchase_return';
    public const SALE_RETURN = 'sale_return';
    public const SALE_VOID = 'sale_void';
    public const PURCHASE_VOID = 'purchase_void';

    public const LABELS = [
        self::OPENING => 'Opening stock',
        self::ADJUSTMENT_IN => 'Stock added',
        self::ADJUSTMENT_OUT => 'Stock removed',
        self::PURCHASE => 'Purchase',
        self::SALE => 'Sale',
        self::PURCHASE_RETURN => 'Purchase return',
        self::SALE_RETURN => 'Sale return',
        self::SALE_VOID => 'Sale cancelled',
        self::PURCHASE_VOID => 'Purchase cancelled',
    ];

    protected $fillable = [
        'product_id', 'batch_id', 'type', 'quantity', 'quantity_after',
        'unit_cost', 'reference_type', 'reference_id', 'notes', 'user_id',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'quantity_after' => 'integer', 'unit_cost' => 'decimal:2'];
    }

    public function getLabelAttribute(): string
    {
        return self::LABELS[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
