<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickingListLine extends Model
{
    protected $fillable = [
        'picking_list_id',
        'product_id',
        'quantity',
        'location',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
    ];

    public function pickingList(): BelongsTo
    {
        return $this->belongsTo(PickingList::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
