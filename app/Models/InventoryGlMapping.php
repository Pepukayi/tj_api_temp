<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InventoryGlMapping extends Model {
    protected $table = 'inventory_gl_mappings';
    protected $fillable = ['company_financial_profile_id', 'movement_type', 'debit_account_id', 'credit_account_id'];
    protected $casts = [];

}
