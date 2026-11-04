<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AccountGroup extends Model {
    protected $table = 'account_groups';
    protected $fillable = ['company_financial_profile_id', 'code', 'name', 'parent_id'];
    protected $casts = [];

}
