<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceiptLine extends Model
{
    protected $fillable = [
        'goods_receipt_id',
        'purchase_order_line_id',
        'product_id',
        'product_code',
        'description',
        'quantity_ordered',
        'quantity_received',
        'quantity_short',
        'quantity_damaged',
        'invoice_unit_price',
        'new_selling_price',
        'selling_price_reviewed',
        'general_ledger_code',
    ];

    protected $casts = [
        'quantity_ordered' => 'decimal:4',
        'quantity_received' => 'decimal:4',
        'quantity_short' => 'decimal:4',
        'quantity_damaged' => 'decimal:4',
        'invoice_unit_price' => 'decimal:4',
        'new_selling_price' => 'decimal:2',
        'selling_price_reviewed' => 'boolean',
    ];

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function purchaseOrderLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'owner_id')
            ->where('owner_type', self::class);
    }
}