<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'supplier_id',
        'delivery_to',
        'captured_by',
        'comments',
        'total_ex_vat',
        'total_inc_vat',
        'total_vat',
        'approver_id',
        'approved_at',
        'status',
    ];

    protected $casts = [
        'total_ex_vat' => 'decimal:4',
        'total_inc_vat' => 'decimal:4',
        'total_vat' => 'decimal:4',
        'approved_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(DimSupplier::class, 'supplier_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(DimWarehouse::class, 'delivery_to');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captured_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }
}
