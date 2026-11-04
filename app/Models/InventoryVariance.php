<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InventoryVariance extends Model {
    protected $table = 'inventory_variances';
    protected $fillable = ['company_financial_profile_id', 'product_id', 'warehouse_id', 'expected_quantity', 'actual_quantity', 'status', 'resolution', 'resolved_by', 'resolved_at'];
    protected $casts = ['expected_quantity'=>'decimal:4', 'actual_quantity'=>'decimal:4', 'resolved_at'=>'datetime'];

}
