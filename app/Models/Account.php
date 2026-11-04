<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Account extends Model {
    protected $table = 'accounts';
    protected $fillable = ['company_financial_profile_id', 'account_type_id', 'account_group_id', 'parent_id', 'number', 'name', 'is_active', 'allow_posting'];
    protected $casts = ['is_active'=>'boolean', 'allow_posting'=>'boolean'];

}
