<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    public function lines()
    {
        return $this->hasMany(FactSalesLine::class, 'sales_header_id');
    }

    public function customer()
    {
        return $this->belongsTo(DimCustomer::class, 'customer_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(DimWarehouse::class, 'warehouse_id');
    }

    public function area()
    {
        return $this->belongsTo(DimArea::class, 'area_id');
    }

    public function salesRep()
    {
        return $this->belongsTo(DimSalesRep::class, 'sales_rep_id');
    }
}