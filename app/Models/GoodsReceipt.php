<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceipt extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'received_at',
        'received_by',
        'warehouse_id',
        'delivery_method',
        'courier_charge',
        'supplier_invoice_document_id',
        'status',
        'confirmed_by',
        'confirmed_at',
    ];

    protected $casts = [
        'received_at' => 'date',
        'courier_charge' => 'decimal:2',
        'confirmed_at' => 'datetime',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(DimWarehouse::class, 'warehouse_id');
    }

    public function supplierInvoice(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'supplier_invoice_document_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(GoodsReceiptLine::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'owner_id')
            ->where('owner_type', self::class);
    }
}