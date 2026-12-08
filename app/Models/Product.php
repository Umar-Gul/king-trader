<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** Total quantity across all batches, as a SQL expression. */
    public const STOCK_SQL = '(select coalesce(sum(batches.quantity), 0) from batches where batches.product_id = products.id)';

    protected $fillable = [
        'category_id', 'name', 'sku', 'manufacturer', 'unit',
        'purchase_price', 'wholesale_price', 'reorder_level',
        'has_expiry', 'is_active', 'description',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'reorder_level' => 'integer',
            'has_expiry' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Total stock. Uses withSum('batches','quantity') when it has been loaded. */
    public function getStockAttribute(): int
    {
        return (int) ($this->batches_sum_quantity ?? $this->batches()->sum('quantity'));
    }

    /** out | low | ok */
    public function getStockStatusAttribute(): string
    {
        $stock = $this->stock;
        if ($stock <= 0) {
            return 'out';
        }

        return ($this->reorder_level > 0 && $stock <= $this->reorder_level) ? 'low' : 'ok';
    }

    /** Active products at or below their reorder level (reorder level must be set). */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('products.is_active', true)
            ->where('products.reorder_level', '>', 0)
            ->whereRaw(self::STOCK_SQL . ' <= products.reorder_level');
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->whereRaw(self::STOCK_SQL . ' = 0');
    }
}
