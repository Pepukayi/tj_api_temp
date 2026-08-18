<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FactSalesHeader extends Model
{
    protected $table = 'tj_api.fact_sales_header';

    protected $fillable = [
        'invoice_code',
        'invoice_number',
        'customer_id',
        'user_id',
        'warehouse_id',
        'area_id',
        'sales_rep_id',
        'invoice_date',
        'gross_amount',
        'discount_amount',
        'tax_amount',
        'net_amount',
        'invoice_status',
        'pay_status',
        'dwh_sales_header_key',
        'source_system',
        'source_invoice_key',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'gross_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
    ];

    /**
     * Sales lines belonging to this sales header.
     */
    public function lines(): HasMany
    {
        return $this->hasMany(
            FactSalesLine::class,
            'sales_header_id'
        );
    }

    /**
     * Customer associated with this sale.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            DimCustomer::class,
            'customer_id'
        );
    }

    /**
     * Warehouse associated with this sale.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(
            DimWarehouse::class,
            'warehouse_id'
        );
    }

    /**
     * Area associated with this sale.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(
            DimArea::class,
            'area_id'
        );
    }

    /**
     * Sales representative associated with this sale.
     */
    public function salesRep(): BelongsTo
    {
        return $this->belongsTo(
            DimSalesRep::class,
            'sales_rep_id'
        );
    }

    /**
     * User who created/owns the transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }
}