<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A hospital or customer demand list: products and quantities to be supplied. */
class DemandList extends Model
{
    protected $guarded = [];

    public function items(): HasMany
    {
        return $this->hasMany(DemandListItem::class);
    }
}
