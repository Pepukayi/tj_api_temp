<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactPayment extends Model
{
    protected $table = 'tj_api.fact_payment';

    protected $fillable = [
        'payment_code',
        'invoice_code',
        'customer_id',
        'user_id',
        'warehouse_id',
        'payment_method_id',
        'payment_date',
        'payment_amount',
        'reference_number',
        'payment_type',
        'dwh_payment_key',
        'source_system',
        'source_payment_key',
    ];

    public function customer()
    {
        return $this->belongsTo(DimCustomer::class, 'customer_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(DimWarehouse::class, 'warehouse_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(DimPaymentMethod::class, 'payment_method_id');
    }
}