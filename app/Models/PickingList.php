<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PickingList extends Model
{
    protected $fillable = [
        'warehouse_id',
        'order_id',
        'picker',
        'pick_date',
        'order_number',
        'status',
        'created_by',
    ];

    protected $casts = [
        'pick_date' => 'date',
    ];

    protected $appends = [
        'code',
        'picking_number',
        'warehouse_name',
    ];

    public function getPickingNumberAttribute(): string
    {
        return 'PL-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getCodeAttribute(): string
    {
        return $this->picking_number;
    }

    public function getWarehouseNameAttribute(): ?string
    {
        return $this->warehouse?->warehouse_name;
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(DimWarehouse::class, 'warehouse_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PickingListLine::class);
    }
}
