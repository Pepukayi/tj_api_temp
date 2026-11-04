<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AccountMapping extends Model {
    protected $table = 'account_mappings';
    protected $fillable = ['company_financial_profile_id', 'mapping_key', 'account_id'];
    protected $casts = [];

}
