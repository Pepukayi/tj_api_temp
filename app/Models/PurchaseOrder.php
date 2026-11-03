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

    protected $appends = [
        'po_number',
        'purchase_order_number',
        'total_amount',
        'total',
        'grand_total',
    ];

    public function getPoNumberAttribute(): string
    {
        return 'PO-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getPurchaseOrderNumberAttribute(): string
    {
        return $this->po_number;
    }

    public function getTotalAmountAttribute(): string
    {
        return number_format((float) $this->total_inc_vat, 4, '.', '');
    }

    public function getTotalAttribute(): string
    {
        return $this->total_amount;
    }

    public function getGrandTotalAttribute(): string
    {
        return $this->total_amount;
    }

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
