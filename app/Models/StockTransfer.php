<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends Model
{
    protected $fillable = [
        'from_warehouse_id',
        'to_warehouse_id',
        'transfer_date',
        'reference',
        'status',
        'created_by',
    ];

    protected $casts = [
        'transfer_date' => 'date',
    ];

    protected $appends = [
        'transfer_number',
    ];

    public function getTransferNumberAttribute(): string
    {
        return 'TR-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(DimWarehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(DimWarehouse::class, 'to_warehouse_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockTransferLine::class);
    }
}
